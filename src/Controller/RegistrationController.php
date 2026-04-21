<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\RegistrationFormType;
use App\Service\EmailService;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Form\FormError;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    private const REGISTRATION_PENDING_KEY = 'registration_pending';

    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        UtilisateurRepository $userRepository,
        EmailService $emailService,
    ): Response {
        $user = new Utilisateur();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = (string) $form->get('plainPassword')->getData();
            $existingUser = $userRepository->findOneBy(['email' => $user->getEmail()]);
            $avatarFile = $form->get('avatar')->getData();

            if ($existingUser instanceof Utilisateur && $existingUser->isVerified()) {
                $form->get('email')->addError(new FormError('Cette adresse email est déjà utilisée.'));

                return $this->render('registration/register.html.twig', [
                    'registrationForm' => $form->createView(),
                ]);
            }

            if (!$avatarFile instanceof UploadedFile) {
                $form->get('avatar')->addError(new FormError('Veuillez ajouter une image d\'avatar.'));

                return $this->render('registration/register.html.twig', [
                    'registrationForm' => $form->createView(),
                ]);
            }

            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            try {
                $avatarFilename = $this->uploadProfileImage($avatarFile);

                $request->getSession()->set(self::REGISTRATION_PENDING_KEY, [
                    'nom' => (string) $user->getNom(),
                    'prenom' => (string) $user->getPrenom(),
                    'email' => (string) $user->getEmail(),
                    'password_hash' => $userPasswordHasher->hashPassword($user, $plainPassword),
                    'avatar' => $avatarFilename,
                    'code' => $code,
                    'expires_at' => time() + 600,
                    'attempts' => 0,
                ]);

                $emailService->sendRegistrationCode((string) $user->getEmail(), (string) $user->getPrenom(), $code);
                $this->addFlash('success', 'Un code de vérification a été envoyé à votre email.');
                return $this->redirectToRoute('app_register_verify_code');
            } catch (\Exception $e) {
                if ((bool) $this->getParameter('kernel.debug')) {
                    $this->addFlash('error', 'Le service mail est indisponible. Mode développement actif.');
                    $this->addFlash('success', 'Code de vérification (dev): ' . $code);
                    return $this->redirectToRoute('app_register_verify_code');
                }
                $this->addFlash('error', 'Impossible d\'envoyer le code de vérification pour le moment. Vérifiez la configuration mail et réessayez.');
            }
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }

    #[Route('/register/verify-code', name: 'app_register_verify_code')]
    public function verifyRegistrationCode(
        Request $request,
        UtilisateurRepository $userRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $session = $request->getSession();
        $pending = $session->get(self::REGISTRATION_PENDING_KEY);

        if (!is_array($pending)) {
            $this->addFlash('error', 'Session d\'inscription expirée. Veuillez recommencer.');
            return $this->redirectToRoute('app_register');
        }

        $error = null;
        if ($request->isMethod('POST')) {
            $submittedCode = trim((string) $request->request->get('code'));

            if (time() > (int) ($pending['expires_at'] ?? 0)) {
                $error = 'Le code a expiré. Demandez un nouveau code.';
            } elseif (!preg_match('/^\d{6}$/', $submittedCode)) {
                $error = 'Le code doit contenir 6 chiffres.';
            } elseif (!hash_equals((string) $pending['code'], $submittedCode)) {
                $pending['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;
                $session->set(self::REGISTRATION_PENDING_KEY, $pending);
                $error = 'Code incorrect. Veuillez réessayer.';
            } else {
                $existingUser = $userRepository->findOneBy(['email' => (string) $pending['email']]);

                if ($existingUser instanceof Utilisateur && $existingUser->isVerified()) {
                    $session->remove(self::REGISTRATION_PENDING_KEY);
                    $this->addFlash('error', 'Cette adresse email est déjà utilisée.');
                    return $this->redirectToRoute('app_register');
                }

                if ($existingUser instanceof Utilisateur) {
                    $targetUser = $existingUser;
                    $isNewUser = false;
                } else {
                    $targetUser = new Utilisateur();
                    $targetUser->setEmail((string) $pending['email']);
                    $entityManager->persist($targetUser);
                    $isNewUser = true;
                }

                $targetUser->setNom((string) $pending['nom']);
                $targetUser->setPrenom((string) $pending['prenom']);
                $targetUser->setPassword((string) $pending['password_hash']);
                $targetUser->setRole('utilisateur');
                $targetUser->setImg((string) ($pending['avatar'] ?? ''));
                $targetUser->setIsVerified(true);
                $targetUser->setEmailVerificationToken(null);
                if ($isNewUser) {
                    $targetUser->setTwoFactorEnabled(true);
                }

                $entityManager->flush();
                $session->remove(self::REGISTRATION_PENDING_KEY);

                $this->addFlash('success', 'Compte créé avec succès. Vous pouvez maintenant vous connecter.');
                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('registration/verify_code.html.twig', [
            'email' => $this->maskEmail((string) $pending['email']),
            'expires_in_seconds' => max(0, (int) ($pending['expires_at'] ?? 0) - time()),
            'error' => $error,
        ]);
    }

    #[Route('/register/verify-code/resend', name: 'app_register_verify_code_resend', methods: ['POST'])]
    public function resendRegistrationCode(
        Request $request,
        EmailService $emailService,
    ): Response {
        if (!$this->isCsrfTokenValid('register_verify_resend', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Requête invalide. Veuillez réessayer.');
            return $this->redirectToRoute('app_register_verify_code');
        }

        $session = $request->getSession();
        $pending = $session->get(self::REGISTRATION_PENDING_KEY);
        if (!is_array($pending)) {
            $this->addFlash('error', 'Session d\'inscription expirée. Veuillez recommencer.');
            return $this->redirectToRoute('app_register');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $pending['code'] = $code;
        $pending['expires_at'] = time() + 600;
        $pending['attempts'] = 0;
        $session->set(self::REGISTRATION_PENDING_KEY, $pending);

        try {
            $emailService->sendRegistrationCode((string) $pending['email'], (string) $pending['prenom'], $code);
            $this->addFlash('success', 'Un nouveau code vous a été envoyé.');
        } catch (\Exception $e) {
            if ((bool) $this->getParameter('kernel.debug')) {
                $this->addFlash('error', 'Le service mail est indisponible. Mode développement actif.');
                $this->addFlash('success', 'Nouveau code (dev): ' . $code);
                return $this->redirectToRoute('app_register_verify_code');
            }
            $this->addFlash('error', 'Impossible d\'envoyer le code pour le moment. Réessayez.');
        }

        return $this->redirectToRoute('app_register_verify_code');
    }

    #[Route('/verify/email/{token}', name: 'app_verify_email')]
    public function verifyEmail(
        string $token,
        UtilisateurRepository $userRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $user = $userRepository->findOneBy(['emailVerificationToken' => $token]);

        if (!$user) {
            $this->addFlash('error', 'Lien de vérification invalide ou expiré.');
            return $this->redirectToRoute('app_login');
        }

        $user->setIsVerified(true);
        $user->setEmailVerificationToken(null);
        $entityManager->flush();

        $this->addFlash('success', 'Votre email a été vérifié avec succès ! Vous pouvez maintenant vous connecter.');
        return $this->redirectToRoute('app_login');
    }

    #[Route('/verify/resend', name: 'app_resend_verification', methods: ['POST'])]
    public function resendVerification(
        Request $request,
        UtilisateurRepository $userRepository,
        EntityManagerInterface $entityManager,
        EmailService $emailService,
    ): Response {
        if (!$this->isCsrfTokenValid('resend_verification', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Requête invalide. Veuillez réessayer.');
            return $this->redirectToRoute('app_login');
        }

        $email = trim((string) $request->request->get('email'));
        $user = $userRepository->findOneBy(['email' => $email]);

        if ($user instanceof Utilisateur && !$user->isVerified()) {
            try {
                $user->setEmailVerificationToken(bin2hex(random_bytes(32)));
                $entityManager->flush();
                $emailService->sendVerificationEmail($user);
            } catch (\Exception $e) {
                // Generic message below on purpose.
            }
        }

        $this->addFlash('success', 'Si un compte non vérifié existe avec cet email, un lien de vérification a été envoyé.');
        return $this->redirectToRoute('app_login');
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
            $masked = substr($name, 0, 1) . '***';
        } else {
            $masked = $name[0] . str_repeat('*', strlen($name) - 2) . $name[strlen($name) - 1];
        }

        return $masked . '@' . $domain;
    }

    private function uploadProfileImage(UploadedFile $avatarFile): string
    {
        $destination = $this->getParameter('kernel.project_dir') . '/public/uploads/profile';
        if (!is_dir($destination) && !mkdir($destination, 0775, true) && !is_dir($destination)) {
            throw new \RuntimeException('Impossible de créer le dossier des avatars.');
        }

        $extension = $avatarFile->guessExtension() ?: 'bin';
        $newFilename = bin2hex(random_bytes(16)) . '.' . $extension;
        $avatarFile->move($destination, $newFilename);

        return $newFilename;
    }
}
