<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_RH')]
class RHController extends AbstractController
{
    #[Route('/rh', name: 'app_rh_dashboard')]
    public function index(): Response
    {
        return $this->render('rh/index.html.twig');
    }
}
