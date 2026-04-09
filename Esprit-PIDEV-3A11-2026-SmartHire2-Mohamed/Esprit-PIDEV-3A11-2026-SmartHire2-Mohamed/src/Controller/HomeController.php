<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/dashboard', name: 'app_dashboard', methods: ['GET'])]
    public function dashboard(Connection $connection): Response
    {
        $counts = [
            'candidats' => (int) $connection->fetchOne('SELECT COUNT(*) FROM candidat'),
            'offres' => (int) $connection->fetchOne('SELECT COUNT(*) FROM offre'),
            'recrutements' => (int) $connection->fetchOne('SELECT COUNT(*) FROM recrutement'),
            'reunions' => (int) $connection->fetchOne('SELECT COUNT(*) FROM reunion'),
        ];

        $offreTypeRows = $connection->fetchAllAssociative('SELECT type, COUNT(*) AS total FROM offre GROUP BY type');
        $statusRows = $connection->fetchAllAssociative('SELECT statut, COUNT(*) AS total FROM candidat GROUP BY statut');
        $appsPerOffreRows = $connection->fetchAllAssociative('SELECT o.nomOffre, COUNT(r.idRec) AS total FROM offre o LEFT JOIN recrutement r ON r.idOffre = o.idOffre GROUP BY o.idOffre, o.nomOffre ORDER BY total DESC LIMIT 8');

        return $this->render('dashboard/index.html.twig', [
            'counts' => $counts,
            'offreTypeLabels' => array_column($offreTypeRows, 'type'),
            'offreTypeValues' => array_map('intval', array_column($offreTypeRows, 'total')),
            'statusLabels' => array_column($statusRows, 'statut'),
            'statusValues' => array_map('intval', array_column($statusRows, 'total')),
            'appsLabels' => array_column($appsPerOffreRows, 'nomOffre'),
            'appsValues' => array_map('intval', array_column($appsPerOffreRows, 'total')),
        ]);
    }
}
