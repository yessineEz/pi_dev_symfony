<?php

namespace App\Controller;

use App\Service\DatabaseCrudService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/reunions')]
final class ReunionController extends AbstractController
{
    #[Route('', name: 'app_reunions_index', methods: ['GET'])]
    public function index(DatabaseCrudService $crud): Response
    {
        return $this->render('admin/table_rows.html.twig', [
            'table' => 'reunion',
            'routeBase' => 'app_reunions',
            'columns' => $crud->getReunionDisplayColumns(),
            'primaryKey' => $crud->getPrimaryKeyColumn('reunion'),
            'rows' => $crud->getRows('reunion'),
            'topFitRoute' => null,
        ]);
    }

    #[Route('/new', name: 'app_reunions_new', methods: ['GET', 'POST'])]
    public function new(Request $request, DatabaseCrudService $crud): Response
    {
        if ($request->isMethod('POST')) {
            try {
                $crud->insert('reunion', $request->request->all());
                $this->addFlash('success', 'Réunion ajoutée avec succès.');

                return $this->redirectToRoute('app_reunions_index');
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur ajout: '.$e->getMessage());
            }
        }

        return $this->render('admin/table_form.html.twig', [
            'mode' => 'new',
            'table' => 'reunion',
            'routeBase' => 'app_reunions',
            'columns' => $crud->getColumnsMeta('reunion'),
            'primaryKey' => $crud->getPrimaryKeyColumn('reunion'),
            'row' => [],
            'offerOptions' => [],
            'candidateOptions' => $crud->getCandidateOptions(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reunions_edit', methods: ['GET', 'POST'])]
    public function edit(string $id, Request $request, DatabaseCrudService $crud): Response
    {
        $row = $crud->findRowById('reunion', $id);
        if (!$row) {
            throw $this->createNotFoundException('Réunion introuvable.');
        }

        if ($request->isMethod('POST')) {
            try {
                $crud->update('reunion', $id, $request->request->all());
                $this->addFlash('success', 'Réunion modifiée avec succès.');

                return $this->redirectToRoute('app_reunions_index');
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur modification: '.$e->getMessage());
            }
        }

        return $this->render('admin/table_form.html.twig', [
            'mode' => 'edit',
            'table' => 'reunion',
            'routeBase' => 'app_reunions',
            'columns' => $crud->getColumnsMeta('reunion'),
            'primaryKey' => $crud->getPrimaryKeyColumn('reunion'),
            'row' => $row,
            'offerOptions' => [],
            'candidateOptions' => $crud->getCandidateOptions(),
        ]);
    }

    #[Route('/{id}/delete', name: 'app_reunions_delete', methods: ['POST'])]
    public function delete(string $id, Request $request, DatabaseCrudService $crud): Response
    {
        if ($this->isCsrfTokenValid('delete_reunion_'.$id, (string) $request->request->get('_token'))) {
            try {
                $crud->delete('reunion', $id);
                $this->addFlash('success', 'Réunion supprimée avec succès.');
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur suppression: '.$e->getMessage());
            }
        }

        return $this->redirectToRoute('app_reunions_index');
    }
}
