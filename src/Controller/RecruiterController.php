<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\Notification;
use App\Entity\Offer;
use App\Form\OfferType;
use App\Repository\ApplicationRepository;
use App\Repository\OfferRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/recruiter')]
#[IsGranted('ROLE_RECRUITER')]
class RecruiterController extends AbstractController
{
    #[Route('/offers', name: 'recruiter_offers')]
    public function index(OfferRepository $offerRepository): Response
    {
        $offers = $offerRepository->findBy(
            ['recruiter' => $this->getUser()],
            ['createdAt' => 'DESC']
        );

        return $this->render('recruiter/index.html.twig', [
            'offers' => $offers,
        ]);
    }

    #[Route('/offers/new', name: 'recruiter_offer_new')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $offer = new Offer();
        $form = $this->createForm(OfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $offer->setRecruiter($this->getUser());
            $entityManager->persist($offer);
            $entityManager->flush();

            $this->addFlash('success', 'Offer created successfully!');

            return $this->redirectToRoute('recruiter_offers');
        }

        return $this->render('recruiter/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/offers/{id}/edit', name: 'recruiter_offer_edit')]
    public function edit(Request $request, Offer $offer, EntityManagerInterface $entityManager): Response
    {
        // Ensure the recruiter can only edit their own offers
        if ($offer->getRecruiter() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot edit this offer.');
        }

        $form = $this->createForm(OfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $offer->setUpdatedAt(new \DateTimeImmutable());
            $entityManager->flush();

            $this->addFlash('success', 'Offer updated successfully!');

            return $this->redirectToRoute('recruiter_offers');
        }

        return $this->render('recruiter/edit.html.twig', [
            'offer' => $offer,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/offers/{id}/delete', name: 'recruiter_offer_delete', methods: ['POST'])]
    public function delete(Request $request, Offer $offer, EntityManagerInterface $entityManager): Response
    {
        // Ensure the recruiter can only delete their own offers
        if ($offer->getRecruiter() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot delete this offer.');
        }

        if ($this->isCsrfTokenValid('delete'.$offer->getId(), $request->request->get('_token'))) {
            $entityManager->remove($offer);
            $entityManager->flush();

            $this->addFlash('success', 'Offer deleted successfully!');
        }

        return $this->redirectToRoute('recruiter_offers');
    }

    #[Route('/offers/{id}', name: 'recruiter_offer_show')]
    public function show(Offer $offer): Response
    {
        // Ensure the recruiter can only view their own offers
        if ($offer->getRecruiter() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot view this offer.');
        }

        return $this->render('recruiter/show.html.twig', [
            'offer' => $offer,
        ]);
    }

    #[Route('/applications', name: 'recruiter_applications')]
    public function applications(ApplicationRepository $applicationRepository): Response
    {
        $applications = $applicationRepository->findByRecruiter($this->getUser());

        return $this->render('recruiter/applications.html.twig', [
            'applications' => $applications,
        ]);
    }

    #[Route('/offers/{offerId}/applications', name: 'recruiter_offer_applications')]
    public function offerApplications(int $offerId, OfferRepository $offerRepository, ApplicationRepository $applicationRepository): Response
    {
        $offer = $offerRepository->find($offerId);

        if (!$offer || $offer->getRecruiter() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot view applications for this offer.');
        }

        $applications = $applicationRepository->findByOffer($offer);

        return $this->render('recruiter/offer_applications.html.twig', [
            'offer' => $offer,
            'applications' => $applications,
        ]);
    }

    #[Route('/applications/{id}', name: 'recruiter_application_show')]
    public function viewApplication(Application $application): Response
    {
        // Ensure the recruiter can only view applications for their own offers
        if ($application->getOffer()->getRecruiter() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot view this application.');
        }

        return $this->render('recruiter/application_detail.html.twig', [
            'application' => $application,
        ]);
    }

    #[Route('/applications/{id}/status/{status}', name: 'recruiter_application_status', methods: ['POST'])]
    public function changeApplicationStatus(
        Request $request,
        Application $application,
        string $status,
        EntityManagerInterface $entityManager
    ): Response {
        // Ensure the recruiter can only update applications for their own offers
        if ($application->getOffer()->getRecruiter() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot update this application.');
        }

        if (!$this->isCsrfTokenValid('status'.$application->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('recruiter_applications');
        }

        if (in_array($status, ['pending', 'accepted', 'rejected'])) {
            $application->setStatus($status);

            // Create notification for the candidate
            if ($status === 'accepted' || $status === 'rejected') {
                $notification = new Notification();
                $notification->setUser($application->getCandidate());
                $notification->setApplication($application);

                if ($status === 'accepted') {
                    $notification->setTitle('Application Accepted!');
                    $notification->setMessage(
                        sprintf(
                            'Good news! Your application for "%s" at %s has been accepted.',
                            $application->getOffer()->getTitle(),
                            $application->getOffer()->getCompany()
                        )
                    );
                    $notification->setType('success');
                } else {
                    $notification->setTitle('Application Status Update');
                    $notification->setMessage(
                        sprintf(
                            'Your application for "%s" at %s has been reviewed.',
                            $application->getOffer()->getTitle(),
                            $application->getOffer()->getCompany()
                        )
                    );
                    $notification->setType('info');
                }

                $notification->setLink('/candidate/offers/' . $application->getOffer()->getId());

                $entityManager->persist($notification);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Application status updated successfully!');
        } else {
            $this->addFlash('error', 'Invalid status.');
        }

        return $this->redirectToRoute('recruiter_application_show', ['id' => $application->getId()]);
    }
}
