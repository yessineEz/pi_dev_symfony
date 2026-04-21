<?php

namespace App\EventSubscriber;

use App\Entity\Utilisateur;
use App\Service\EmailService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class TwoFactorSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator,
        private EmailService $emailService,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
            KernelEvents::REQUEST => ['onKernelRequest', 10],
        ];
    }

    /**
     * After a successful login, generate a 2FA code, send it by email, store in session.
     */
    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof Utilisateur) {
            return;
        }

        // Block unverified users
        if (!$user->isVerified()) {
            $request = $event->getRequest();
            $session = $request->getSession();
            $this->tokenStorage->setToken(null);
            $session->remove('2fa_code');
            $session->remove('2fa_code_expiry');
            $session->remove('2fa_verified');
            $session->getFlashBag()->add('error', 'Votre email n\'est pas encore vérifié. Vérifiez votre boîte de réception ou demandez un nouveau lien.');
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
            return;
        }

        if (!$user->isTwoFactorEnabled()) {
            $request = $event->getRequest();
            $session = $request->getSession();
            $session->remove('2fa_code');
            $session->remove('2fa_code_expiry');
            $session->set('2fa_verified', true);
            return;
        }

        $request = $event->getRequest();
        $session = $request->getSession();

        // Generate a 6-digit code
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $session->set('2fa_code', $code);
        $session->set('2fa_code_expiry', time() + 300); // 5 minutes
        $session->set('2fa_verified', false);

        // Send the code by email
        try {
            $this->emailService->sendTwoFactorCode($user, $code);
        } catch (\Exception $e) {
            // Log error but continue — the code is in session
        }

        // Redirect to the 2FA verify page
        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_2fa_verify')));
    }

    /**
     * On every request, if the user is logged in but hasn't completed 2FA,
     * redirect them to the 2FA verification page.
     */
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $route = $request->attributes->get('_route');

        // Allow these routes without 2FA
        $allowedRoutes = [
            'app_2fa_verify',
            'app_2fa_resend',
            'app_login',
            'app_logout',
            'app_register',
            'app_verify_email',
            'app_resend_verification',
            '_wdt',
            '_profiler',
            '_profiler_home',
            '_profiler_search',
            '_profiler_search_bar',
            '_profiler_search_results',
            '_profiler_open_file',
            '_profiler_router',
            '_profiler_exception',
            '_profiler_exception_css',
            '_wdt_stylesheet',
        ];

        if (in_array($route, $allowedRoutes, true)) {
            return;
        }

        // Allow profiler and assets paths
        $path = $request->getPathInfo();
        if (str_starts_with($path, '/_profiler') || str_starts_with($path, '/_wdt') || str_starts_with($path, '/assets')) {
            return;
        }

        $token = $this->tokenStorage->getToken();
        if ($token === null) {
            return;
        }

        $user = $token->getUser();
        if (!$user instanceof Utilisateur) {
            return;
        }

        if (!$user->isVerified()) {
            $this->tokenStorage->setToken(null);
            $request->getSession()->getFlashBag()->add('error', 'Veuillez vérifier votre email avant de continuer.');
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_login')));
            return;
        }

        $session = $request->getSession();

        if (!$user->isTwoFactorEnabled()) {
            $session->remove('2fa_code');
            $session->remove('2fa_code_expiry');
            $session->set('2fa_verified', true);
            return;
        }

        // If user is authenticated but 2FA is not verified, redirect
        if ($session->has('2fa_code') && $session->get('2fa_verified') !== true) {
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_2fa_verify')));
        }
    }
}
