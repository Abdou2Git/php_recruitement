<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        // Redirect based on user role if logged in
        if ($this->getUser()) {
            if ($this->isGranted('ROLE_RECRUITER')) {
                return $this->redirectToRoute('recruiter_offers');
            }

            if ($this->isGranted('ROLE_CANDIDATE')) {
                return $this->redirectToRoute('candidate_offers');
            }
        }

        return $this->render('home/index.html.twig');
    }
}
