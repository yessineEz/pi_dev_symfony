<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Service\EmailService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TwoFactorController extends AbstractController
{
    #[Route('/2fa/verify', name: 'app_2fa_verify')]
    public function verify(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $session = $request->getSession();

        // If 2FA is already completed, redirect to home
        if ($session->get('2fa_verified') === true) {
            return $this->redirectToRoute('app_home');
        }

        // Check if a code exists in session
        $storedCode = $session->get('2fa_code');
        if (!$storedCode) {
            return $this->redirectToRoute('app_login');
        }

        $error = null;

        if ($request->isMethod('POST')) {
            $submittedCode = trim((string) $request->request->get('code'));
            $expiry = $session->get('2fa_code_expiry', 0);

            if (time() > $expiry) {
                $error = 'Le code a expiré. Cliquez sur "Renvoyer le code" pour en recevoir un nouveau.';
            } elseif ($submittedCode === $storedCode) {
                // Code is correct — mark 2FA as verified
                $session->set('2fa_verified', true);
                $session->remove('2fa_code');
                $session->remove('2fa_code_expiry');

                $this->addFlash('success', 'Authentification à deux facteurs réussie.');
                return $this->redirectToRoute('app_home');
            } else {
                $error = 'Code incorrect. Veuillez réessayer.';
            }
        }

        // Mask the user email for display
        $email = $user instanceof Utilisateur ? $user->getEmail() : '';
        $maskedEmail = $this->maskEmail($email);

        return $this->render('two_factor/verify.html.twig', [
            'error' => $error,
            'masked_email' => $maskedEmail,
        ]);
    }

    #[Route('/2fa/resend', name: 'app_2fa_resend', methods: ['POST'])]
    public function resend(Request $request, EmailService $emailService): Response
    {
        $user = $this->getUser();
        if (!$user instanceof Utilisateur) {
            return $this->redirectToRoute('app_login');
        }

        $session = $request->getSession();

        $newCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $session->set('2fa_code', $newCode);
        $session->set('2fa_code_expiry', time() + 300);

        try {
            $emailService->sendTwoFactorCode($user, $newCode);
            $this->addFlash('success', 'Un nouveau code a été envoyé à votre adresse email.');
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de l\'envoi de l\'email. Réessayez.');
        }

        return $this->redirectToRoute('app_2fa_verify');
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return $email;
        }

        $name = $parts[0];
        $domain = $parts[1];

        if (strlen($name) <= 2) {
            $masked = $name[0] . '***';
        } else {
            $masked = $name[0] . str_repeat('*', strlen($name) - 2) . $name[strlen($name) - 1];
        }

        return $masked . '@' . $domain;
    }
}
