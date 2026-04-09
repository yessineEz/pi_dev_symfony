<?php

namespace App\Controller;

use App\Entity\MessengerMessage;
use App\Form\MessengerMessageType;
use App\Repository\MessengerMessageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/messages')]
final class MessengerMessageController extends AbstractController
{
    #[Route(name: 'app_messages_index', methods: ['GET'])]
    public function index(MessengerMessageRepository $repository): Response
    {
        return $this->render('messages/index.html.twig', [
            'messages' => $repository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_messages_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $message = new MessengerMessage();
        $message->setCreatedAt(new \DateTime());
        $message->setAvailableAt(new \DateTime());

        $form = $this->createForm(MessengerMessageType::class, $message);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($message);
            $entityManager->flush();

            return $this->redirectToRoute('app_messages_index');
        }

        return $this->render('messages/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_messages_show', methods: ['GET'])]
    public function show(MessengerMessage $message): Response
    {
        return $this->render('messages/show.html.twig', [
            'message' => $message,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_messages_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, MessengerMessage $message, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(MessengerMessageType::class, $message);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_messages_index');
        }

        return $this->render('messages/edit.html.twig', [
            'form' => $form,
            'message' => $message,
        ]);
    }

    #[Route('/{id}', name: 'app_messages_delete', methods: ['POST'])]
    public function delete(Request $request, MessengerMessage $message, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$message->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($message);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_messages_index');
    }
}
