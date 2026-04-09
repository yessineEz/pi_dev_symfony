<?php

namespace App\Controller;

use App\Service\DatabaseCrudService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/offres')]
final class OffreController extends AbstractController
{
    #[Route('', name: 'app_offres_index', methods: ['GET'])]
    public function index(DatabaseCrudService $crud): Response
    {
        return $this->render('admin/table_rows.html.twig', [
            'table' => 'offre',
            'routeBase' => 'app_offres',
            'columns' => $crud->getColumnsMeta('offre'),
            'primaryKey' => $crud->getPrimaryKeyColumn('offre'),
            'rows' => $crud->getRows('offre'),
            'topFitRoute' => null,
        ]);
    }

    #[Route('/new', name: 'app_offres_new', methods: ['GET', 'POST'])]
    public function new(Request $request, DatabaseCrudService $crud): Response
    {
        if ($request->isMethod('POST')) {
            try {
                $crud->insert('offre', $request->request->all());
                $this->addFlash('success', 'Offre ajoutée avec succès.');

                return $this->redirectToRoute('app_offres_index');
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur ajout: '.$e->getMessage());
            }
        }

        return $this->render('admin/table_form.html.twig', [
            'mode' => 'new',
            'table' => 'offre',
            'routeBase' => 'app_offres',
            'columns' => $crud->getColumnsMeta('offre'),
            'primaryKey' => $crud->getPrimaryKeyColumn('offre'),
            'row' => [],
            'offerOptions' => [],
            'candidateOptions' => [],
        ]);
    }

    #[Route('/{id}/edit', name: 'app_offres_edit', methods: ['GET', 'POST'])]
    public function edit(string $id, Request $request, DatabaseCrudService $crud): Response
    {
        $row = $crud->findRowById('offre', $id);
        if (!$row) {
            throw $this->createNotFoundException('Offre introuvable.');
        }

        if ($request->isMethod('POST')) {
            try {
                $crud->update('offre', $id, $request->request->all());
                $this->addFlash('success', 'Offre modifiée avec succès.');

                return $this->redirectToRoute('app_offres_index');
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur modification: '.$e->getMessage());
            }
        }

        return $this->render('admin/table_form.html.twig', [
            'mode' => 'edit',
            'table' => 'offre',
            'routeBase' => 'app_offres',
            'columns' => $crud->getColumnsMeta('offre'),
            'primaryKey' => $crud->getPrimaryKeyColumn('offre'),
            'row' => $row,
            'offerOptions' => [],
            'candidateOptions' => [],
        ]);
    }

    #[Route('/{id}/delete', name: 'app_offres_delete', methods: ['POST'])]
    public function delete(string $id, Request $request, DatabaseCrudService $crud): Response
    {
        if ($this->isCsrfTokenValid('delete_offre_'.$id, (string) $request->request->get('_token'))) {
            try {
                $crud->delete('offre', $id);
                $this->addFlash('success', 'Offre supprimée avec succès.');
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur suppression: '.$e->getMessage());
            }
        }

        return $this->redirectToRoute('app_offres_index');
    }
}
