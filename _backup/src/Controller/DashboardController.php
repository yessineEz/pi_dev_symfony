<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'app_admin_dashboard')]
    #[IsGranted('ROLE_ADMIN')]
    public function adminDashboard(): Response
    {
        return $this->render('dashboard/admin.html.twig', [
            'controller_name' => 'Admin Dashboard',
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/rh', name: 'app_rh_dashboard')]
    #[IsGranted('ROLE_RH')]
    public function rhDashboard(): Response
    {
        return $this->render('dashboard/rh.html.twig', [
            'controller_name' => 'RH Dashboard',
            'user' => $this->getUser(),
        ]);
    }
}
