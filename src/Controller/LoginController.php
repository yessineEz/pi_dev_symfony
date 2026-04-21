<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

class LoginController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        if ($user instanceof Utilisateur) {
            $session = $request->getSession();

            // If 2FA is pending, redirect there
            if ($session->has('2fa_code') && $session->get('2fa_verified') !== true) {
                return $this->redirectToRoute('app_2fa_verify');
            }
            return $this->redirectToRoute('app_home');
        }

        $session = $request->getSession();
        // Clear any leftover 2FA state
        $session->remove('2fa_code');
        $session->remove('2fa_code_expiry');
        $session->remove('2fa_verified');

        $error = $session->get(SecurityRequestAttributes::AUTHENTICATION_ERROR);
        $lastUsername = $session->get(SecurityRequestAttributes::LAST_USERNAME);

        return $this->render('login/index.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/login/face-id/avatar', name: 'app_faceid_avatar', methods: ['POST'])]
    public function faceIdAvatar(Request $request, UtilisateurRepository $userRepository): JsonResponse
    {
        if (!$this->isCsrfTokenValid('faceid_lookup', (string) $request->request->get('_token'))) {
            return $this->json([
                'ok' => false,
                'message' => 'Requête invalide.',
            ], 400);
        }

        $email = trim((string) $request->request->get('email'));
        if ($email === '') {
            return $this->json([
                'ok' => false,
                'message' => 'Email requis.',
            ], 400);
        }

        /** @var Utilisateur|null $user */
        $user = $userRepository->findOneBy(['email' => $email]);
        if (!$user instanceof Utilisateur || !$user->isVerified() || (string) $user->getImg() === '') {
            return $this->json([
                'ok' => false,
                'message' => 'Face ID indisponible pour ce compte.',
            ], 404);
        }

        $avatarPath = $this->getParameter('kernel.project_dir') . '/public/uploads/profile/' . $user->getImg();
        if (!is_file($avatarPath)) {
            return $this->json([
                'ok' => false,
                'message' => 'Avatar introuvable pour ce compte.',
            ], 404);
        }

        $avatarBinary = @file_get_contents($avatarPath);
        if ($avatarBinary === false) {
            return $this->json([
                'ok' => false,
                'message' => 'Impossible de lire l\'avatar.',
            ], 500);
        }

        $mimeType = @mime_content_type($avatarPath);
        if (!is_string($mimeType) || !str_starts_with($mimeType, 'image/')) {
            $mimeType = 'image/jpeg';
        }

        return $this->json([
            'ok' => true,
            'avatarDataUrl' => 'data:' . $mimeType . ';base64,' . base64_encode($avatarBinary),
            'displayName' => trim(($user->getPrenom() ?? '') . ' ' . ($user->getNom() ?? '')),
        ]);
    }

    #[Route('/login/face-id', name: 'app_faceid_login', methods: ['POST'])]
    public function faceIdLogin(): void
    {
        throw new \LogicException('This route is handled by FaceIdAuthenticator.');
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
