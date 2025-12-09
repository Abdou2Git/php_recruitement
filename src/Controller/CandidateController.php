<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\Favorite;
use App\Entity\Offer;
use App\Form\ApplicationType;
use App\Repository\ApplicationRepository;
use App\Repository\FavoriteRepository;
use App\Repository\OfferRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/candidate')]
#[IsGranted('ROLE_CANDIDATE')]
class CandidateController extends AbstractController
{
    #[Route('/offers', name: 'candidate_offers')]
    public function index(
        OfferRepository $offerRepository,
        FavoriteRepository $favoriteRepository,
        ApplicationRepository $applicationRepository
    ): Response {
        $offers = $offerRepository->findActiveOffers();

        // Get user's favorite offer IDs for marking them in the list
        $favoriteOfferIds = [];
        $appliedOfferIds = [];

        if ($this->getUser()) {
            $favorites = $favoriteRepository->findBy(['candidate' => $this->getUser()]);
            foreach ($favorites as $favorite) {
                $favoriteOfferIds[] = $favorite->getOffer()->getId();
            }

            $applications = $applicationRepository->findBy(['candidate' => $this->getUser()]);
            foreach ($applications as $application) {
                $appliedOfferIds[] = $application->getOffer()->getId();
            }
        }

        return $this->render('candidate/index.html.twig', [
            'offers' => $offers,
            'favoriteOfferIds' => $favoriteOfferIds,
            'appliedOfferIds' => $appliedOfferIds,
        ]);
    }

    #[Route('/offers/{id}', name: 'candidate_offer_show')]
    public function show(
        Offer $offer,
        FavoriteRepository $favoriteRepository,
        ApplicationRepository $applicationRepository
    ): Response {
        // Check if this offer is in user's favorites
        $isFavorited = false;
        $hasApplied = false;

        if ($this->getUser()) {
            $isFavorited = $favoriteRepository->isFavorited($this->getUser(), $offer);
            $hasApplied = $applicationRepository->hasApplied($this->getUser(), $offer);
        }

        return $this->render('candidate/show.html.twig', [
            'offer' => $offer,
            'isFavorited' => $isFavorited,
            'hasApplied' => $hasApplied,
        ]);
    }

    #[Route('/offers/{id}/favorite', name: 'candidate_offer_favorite', methods: ['POST'])]
    public function addFavorite(
        Request $request,
        Offer $offer,
        FavoriteRepository $favoriteRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Verify CSRF token
        if (!$this->isCsrfTokenValid('favorite'.$offer->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('candidate_offers');
        }

        // Check if already favorited
        if ($favoriteRepository->isFavorited($this->getUser(), $offer)) {
            $this->addFlash('warning', 'This offer is already in your favorites.');
            return $this->redirectToRoute('candidate_offers');
        }

        // Create new favorite
        $favorite = new Favorite();
        $favorite->setCandidate($this->getUser());
        $favorite->setOffer($offer);
        $favorite->setCreatedAt(new \DateTimeImmutable());

        $entityManager->persist($favorite);
        $entityManager->flush();

        $this->addFlash('success', 'Offer added to your favorites!');

        return $this->redirectToRoute('candidate_offers');
    }

    #[Route('/offers/{id}/unfavorite', name: 'candidate_offer_unfavorite', methods: ['POST'])]
    public function removeFavorite(
        Request $request,
        Offer $offer,
        FavoriteRepository $favoriteRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Verify CSRF token
        if (!$this->isCsrfTokenValid('unfavorite'.$offer->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('candidate_offers');
        }

        // Find and remove the favorite
        $favorite = $favoriteRepository->findFavorite($this->getUser(), $offer);

        if ($favorite) {
            $entityManager->remove($favorite);
            $entityManager->flush();
            $this->addFlash('success', 'Offer removed from your favorites.');
        } else {
            $this->addFlash('warning', 'This offer is not in your favorites.');
        }

        return $this->redirectToRoute('candidate_offers');
    }

    #[Route('/favorites', name: 'candidate_favorites')]
    public function favorites(FavoriteRepository $favoriteRepository): Response
    {
        $favorites = $favoriteRepository->findBy(
            ['candidate' => $this->getUser()],
            ['createdAt' => 'DESC']
        );

        return $this->render('candidate/favorites.html.twig', [
            'favorites' => $favorites,
        ]);
    }

    #[Route('/offers/{id}/apply', name: 'candidate_offer_apply')]
    public function apply(
        Request $request,
        Offer $offer,
        ApplicationRepository $applicationRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Check if already applied
        if ($applicationRepository->hasApplied($this->getUser(), $offer)) {
            $this->addFlash('warning', 'You have already applied to this offer.');
            return $this->redirectToRoute('candidate_offer_show', ['id' => $offer->getId()]);
        }

        $application = new Application();
        $application->setCandidate($this->getUser());
        $application->setOffer($offer);

        $form = $this->createForm(ApplicationType::class, $application);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Handle CV file upload
            $cvFile = $form->get('cvFile')->getData();

            if ($cvFile) {
                $originalFilename = pathinfo($cvFile->getClientOriginalName(), PATHINFO_FILENAME);
                // Sanitize filename: remove special characters and spaces
                $safeFilename = preg_replace('/[^A-Za-z0-9\-\_]/', '', str_replace(' ', '_', $originalFilename));
                $safeFilename = strtolower(substr($safeFilename, 0, 50)); // Limit length
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $cvFile->guessExtension();

                try {
                    $cvFile->move(
                        $this->getParameter('kernel.project_dir') . '/public/uploads/cvs',
                        $newFilename
                    );
                    $application->setCvFilename($newFilename);
                } catch (\Exception $e) {
                    $this->addFlash('error', 'Failed to upload CV. Please try again.');
                    return $this->redirectToRoute('candidate_offer_apply', ['id' => $offer->getId()]);
                }
            }

            $entityManager->persist($application);
            $entityManager->flush();

            $this->addFlash('success', 'Your application has been submitted successfully!');

            return $this->redirectToRoute('candidate_applications');
        }

        return $this->render('candidate/apply.html.twig', [
            'offer' => $offer,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/applications', name: 'candidate_applications')]
    public function myApplications(ApplicationRepository $applicationRepository): Response
    {
        $applications = $applicationRepository->findBy(
            ['candidate' => $this->getUser()],
            ['createdAt' => 'DESC']
        );

        return $this->render('candidate/applications.html.twig', [
            'applications' => $applications,
        ]);
    }
}
