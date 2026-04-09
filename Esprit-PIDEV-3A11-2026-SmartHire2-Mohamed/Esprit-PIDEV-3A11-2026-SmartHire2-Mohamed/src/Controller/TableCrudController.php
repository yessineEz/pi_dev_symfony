<?php

namespace App\Controller;

use App\Service\DatabaseCrudService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/tables')]
final class TableCrudController extends AbstractController
{
    #[Route(name: 'app_tables_index', methods: ['GET'])]
    public function index(DatabaseCrudService $crud): Response
    {
        return $this->render('admin/tables.html.twig', [
            'tables' => $crud->getTables(),
        ]);
    }

    #[Route('/{table}', name: 'app_tables_show', methods: ['GET'], requirements: ['table' => '[A-Za-z0-9_]+'])]
    public function show(string $table, DatabaseCrudService $crud): Response
    {
        $rows = $crud->getRows($table);
        $columns = strtolower($table) === 'recrutement'
            ? $crud->getRecruitmentApplicationsColumns()
            : $crud->getColumnsMeta($table);

        return $this->render('admin/table_rows.html.twig', [
            'table' => $table,
            'columns' => $columns,
            'primaryKey' => $crud->getPrimaryKeyColumn($table),
            'rows' => $rows,
        ]);
    }

    #[Route('/recrutement/top-fit-ia', name: 'app_tables_recrutement_top_fit_ia', methods: ['POST'])]
    public function topFitIA(Request $request, DatabaseCrudService $crud): JsonResponse
    {
        if (!$this->isCsrfTokenValid('top_fit_ia', (string) $request->request->get('_token'))) {
            return $this->json(['ok' => false, 'message' => 'CSRF invalide.'], Response::HTTP_FORBIDDEN);
        }

        try {
            $bestMatches = $crud->calculateTopFitForRecruitment();

            return $this->json([
                'ok' => true,
                'message' => 'Analyse IA terminée. Colonne AI score mise à jour.',
                'bestMatches' => $bestMatches,
            ]);
        } catch (\Throwable $e) {
            return $this->json([
                'ok' => false,
                'message' => 'Erreur IA: '.$e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{table}/new', name: 'app_tables_new', methods: ['GET', 'POST'], requirements: ['table' => '[A-Za-z0-9_]+'])]
    public function new(string $table, Request $request, DatabaseCrudService $crud): Response
    {
        $isRecruitment = strtolower($table) === 'recrutement';
        $columns = $isRecruitment ? $crud->getRecruitmentApplicationFormColumns() : $crud->getColumnsMeta($table);

        if ($request->isMethod('POST')) {
            try {
                if ($isRecruitment) {
                    $payload = $request->request->all();
                    $payload['cv'] = $this->handleCvUpload($request);
                    $crud->createRecruitmentApplication($payload);
                } else {
                    $crud->insert($table, $request->request->all());
                }
                $this->addFlash('success', 'Ligne ajoutée avec succès.');

                return $this->redirectToRoute('app_tables_show', ['table' => $table]);
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur ajout: '.$e->getMessage());
            }
        }

        return $this->render('admin/table_form.html.twig', [
            'mode' => 'new',
            'table' => $table,
            'columns' => $columns,
            'primaryKey' => $crud->getPrimaryKeyColumn($table),
            'row' => [],
            'offerOptions' => $isRecruitment ? $crud->getOffreOptions() : [],
        ]);
    }

    #[Route('/{table}/{id}/edit', name: 'app_tables_edit', methods: ['GET', 'POST'], requirements: ['table' => '[A-Za-z0-9_]+'])]
    public function edit(string $table, string $id, Request $request, DatabaseCrudService $crud): Response
    {
        $isRecruitment = strtolower($table) === 'recrutement';
        $columns = $isRecruitment ? $crud->getRecruitmentApplicationFormColumns() : $crud->getColumnsMeta($table);
        $row = $isRecruitment ? $crud->getRecruitmentApplicationById($id) : $crud->findRowById($table, $id);

        if (!$row) {
            throw $this->createNotFoundException('Row not found.');
        }

        if ($request->isMethod('POST')) {
            try {
                if ($isRecruitment) {
                    $payload = $request->request->all();
                    $payload['cv'] = $this->handleCvUpload($request, (string) ($row['cv'] ?? ''));
                    $crud->updateRecruitmentApplication($id, $payload);
                } else {
                    $crud->update($table, $id, $request->request->all());
                }
                $this->addFlash('success', 'Ligne modifiée avec succès.');

                return $this->redirectToRoute('app_tables_show', ['table' => $table]);
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur modification: '.$e->getMessage());
            }
        }

        return $this->render('admin/table_form.html.twig', [
            'mode' => 'edit',
            'table' => $table,
            'columns' => $columns,
            'primaryKey' => $crud->getPrimaryKeyColumn($table),
            'row' => $row,
            'offerOptions' => $isRecruitment ? $crud->getOffreOptions() : [],
        ]);
    }

    #[Route('/{table}/{id}/delete', name: 'app_tables_delete', methods: ['POST'], requirements: ['table' => '[A-Za-z0-9_]+'])]
    public function delete(string $table, string $id, Request $request, DatabaseCrudService $crud): Response
    {
        if ($this->isCsrfTokenValid('delete_'.$table.'_'.$id, $request->request->get('_token'))) {
            try {
                if (strtolower($table) === 'recrutement') {
                    $crud->deleteRecruitmentApplication($id);
                } else {
                    $crud->delete($table, $id);
                }
                $this->addFlash('success', 'Ligne supprimée avec succès.');
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur suppression: '.$e->getMessage());
            }
        }

        return $this->redirectToRoute('app_tables_show', ['table' => $table]);
    }

    private function handleCvUpload(Request $request, ?string $currentCv = null): string
    {
        /** @var UploadedFile|null $file */
        $file = $request->files->get('cv');
        if (!$file) {
            if ($currentCv !== null && $currentCv !== '') {
                return $currentCv;
            }

            throw new \InvalidArgumentException('Le fichier CV est obligatoire.');
        }

        $allowed = ['pdf', 'doc', 'docx', 'txt'];
        $ext = strtolower((string) $file->guessExtension());
        if (!in_array($ext, $allowed, true)) {
            throw new \InvalidArgumentException('Format CV non supporté. Utilisez: pdf, doc, docx, txt.');
        }

        $targetDir = dirname(__DIR__, 2).'/public/uploads/cv';
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new \RuntimeException('Impossible de créer le dossier d\'upload CV.');
        }

        $fileName = uniqid('cv_', true).'.'.$ext;
        $file->move($targetDir, $fileName);

        return 'uploads/cv/'.$fileName;
    }
}
