<?php

namespace App\Controller;

use App\Entity\Apprenant;
use App\Form\ApprenantType;
use App\Repository\ApprenantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/apprenants')]
class ApprenantController extends AbstractController
{
    #[Route('', name: 'app_apprenant_index', methods: ['GET'])]
    public function index(Request $request, ApprenantRepository $apprenantRepository): Response
    {
        $search = trim((string) $request->query->get('q', ''));
        $sort = (string) $request->query->get('sort', 'nom');
        $direction = (string) $request->query->get('direction', 'ASC');

        $apprenants = $apprenantRepository->searchAndSort($search, $sort, $direction);

        if ($request->isXmlHttpRequest()) {
            return $this->render('apprenant/_rows.html.twig', [
                'apprenants' => $apprenants,
            ]);
        }

        return $this->render('apprenant/index.html.twig', [
            'apprenants' => $apprenants,
            'q' => $search,
            'sort' => $sort,
            'direction' => strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC',
        ]);
    }

    #[Route('/new', name: 'app_apprenant_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $apprenant = new Apprenant();
        $form = $this->createForm(ApprenantType::class, $apprenant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($apprenant);
            $entityManager->flush();

            return $this->redirectToRoute('app_apprenant_index');
        }

        return $this->render('apprenant/form.html.twig', [
            'form' => $form,
            'title' => 'Ajouter un apprenant',
        ]);
    }

    #[Route('/{id}/edit', name: 'app_apprenant_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Apprenant $apprenant, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ApprenantType::class, $apprenant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_apprenant_index');
        }

        return $this->render('apprenant/form.html.twig', [
            'form' => $form,
            'title' => 'Modifier un apprenant',
        ]);
    }

    #[Route('/{id}', name: 'app_apprenant_delete', methods: ['POST'])]
    public function delete(Request $request, Apprenant $apprenant, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete_apprenant_'.$apprenant->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($apprenant);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_apprenant_index');
    }
}
