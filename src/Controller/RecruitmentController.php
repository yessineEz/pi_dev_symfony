<?php

namespace App\Controller;

use App\Service\DatabaseCrudService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/applications')]
final class RecruitmentController extends AbstractController
{
    #[Route('', name: 'app_recruitments_index', methods: ['GET'])]
    public function index(DatabaseCrudService $crud): Response
    {
        return $this->render('admin/table_rows.html.twig', [
            'table' => 'recrutement',
            'routeBase' => 'app_recruitments',
            'columns' => $crud->getRecruitmentApplicationsColumns(),
            'primaryKey' => $crud->getPrimaryKeyColumn('recrutement'),
            'rows' => $crud->getRows('recrutement'),
            'topFitRoute' => 'app_recruitments_top_fit_ia',
        ]);
    }

    #[Route('/top-fit-ia', name: 'app_recruitments_top_fit_ia', methods: ['POST'])]
    public function topFitIA(Request $request, DatabaseCrudService $crud): JsonResponse
    {
        if (!$this->isCsrfTokenValid('top_fit_ia', (string) $request->request->get('_token'))) {
            return $this->json(['ok' => false, 'message' => 'CSRF invalide.'], Response::HTTP_FORBIDDEN);
        }

        try {
            return $this->json([
                'ok' => true,
                'message' => 'Analyse IA terminée. Colonne AI score mise à jour.',
                'bestMatches' => $crud->calculateTopFitForRecruitment(),
            ]);
        } catch (\Throwable $e) {
            return $this->json([
                'ok' => false,
                'message' => 'Erreur IA: '.$e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/new', name: 'app_recruitments_new', methods: ['GET', 'POST'])]
    public function new(Request $request, DatabaseCrudService $crud): Response
    {
        if ($request->isMethod('POST')) {
            try {
                $payload = $request->request->all();
                $payload['cv'] = $this->handleCvUpload($request);
                $crud->createRecruitmentApplication($payload);
                $this->addFlash('success', 'Application ajoutée avec succès.');

                return $this->redirectToRoute('app_recruitments_index');
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur ajout: '.$e->getMessage());
            }
        }

        return $this->render('admin/table_form.html.twig', [
            'mode' => 'new',
            'table' => 'recrutement',
            'routeBase' => 'app_recruitments',
            'columns' => $crud->getRecruitmentApplicationFormColumns(),
            'primaryKey' => $crud->getPrimaryKeyColumn('recrutement'),
            'row' => [],
            'offerOptions' => $crud->getOffreOptions(),
            'candidateOptions' => [],
        ]);
    }

    #[Route('/{id}/edit', name: 'app_recruitments_edit', methods: ['GET', 'POST'])]
    public function edit(string $id, Request $request, DatabaseCrudService $crud): Response
    {
        $row = $crud->getRecruitmentApplicationById($id);
        if (!$row) {
            throw $this->createNotFoundException('Application introuvable.');
        }

        if ($request->isMethod('POST')) {
            try {
                $payload = $request->request->all();
                $payload['cv'] = $this->handleCvUpload($request, (string) ($row['cv'] ?? ''));
                $crud->updateRecruitmentApplication($id, $payload);
                $this->addFlash('success', 'Application modifiée avec succès.');

                return $this->redirectToRoute('app_recruitments_index');
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur modification: '.$e->getMessage());
            }
        }

        return $this->render('admin/table_form.html.twig', [
            'mode' => 'edit',
            'table' => 'recrutement',
            'routeBase' => 'app_recruitments',
            'columns' => $crud->getRecruitmentApplicationFormColumns(),
            'primaryKey' => $crud->getPrimaryKeyColumn('recrutement'),
            'row' => $row,
            'offerOptions' => $crud->getOffreOptions(),
            'candidateOptions' => [],
        ]);
    }

    #[Route('/{id}/delete', name: 'app_recruitments_delete', methods: ['POST'])]
    public function delete(string $id, Request $request, DatabaseCrudService $crud): Response
    {
        if ($this->isCsrfTokenValid('delete_recrutement_'.$id, (string) $request->request->get('_token'))) {
            try {
                $crud->deleteRecruitmentApplication($id);
                $this->addFlash('success', 'Application supprimée avec succès.');
            } catch (\Throwable $e) {
                $this->addFlash('error', 'Erreur suppression: '.$e->getMessage());
            }
        }

        return $this->redirectToRoute('app_recruitments_index');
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
