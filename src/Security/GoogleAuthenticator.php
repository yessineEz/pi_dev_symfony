<?php

namespace App\Security;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Security\Authenticator\OAuth2Authenticator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use App\Entity\Utilisateur;

class GoogleAuthenticator extends OAuth2Authenticator implements AuthenticationEntryPointInterface
{
    private ClientRegistry $clientRegistry;
    private EntityManagerInterface $em;
    private RouterInterface $router;

    public function __construct(ClientRegistry $clientRegistry, EntityManagerInterface $em, RouterInterface $router)
    {
        $this->clientRegistry = $clientRegistry;
        $this->em = $em;
        $this->router = $router;
    }

    public function supports(Request $request): ?bool
    {
        return $request->attributes->get('_route') === 'connect_google_check';
    }

    public function authenticate(Request $request): Passport
    {
        $client = $this->clientRegistry->getClient('google');
        $accessToken = $this->fetchAccessToken($client);

        return new SelfValidatingPassport(
            new UserBadge($accessToken->getToken(), function() use ($accessToken, $client) {
                try {
                    /** @var \League\OAuth2\Client\Provider\GoogleUser $googleUser */
                    $googleUser = $client->fetchUserFromToken($accessToken);
                } catch (\Exception $e) {
                    throw new AuthenticationException('Could not fetch user info from Google.');
                }

                $email = $googleUser->getEmail();
                if (!$email) {
                    throw new AuthenticationException('Could not get email from Google.');
                }

                $repo = $this->em->getRepository(Utilisateur::class);
                $user = $repo->findOneBy(['email' => $email]);

                if ($user) {
                    if (null === $user->getGoogleId()) {
                        $user->setGoogleId($googleUser->getId());
                        $user->setIsVerified(true);
                        $user->setEmailVerificationToken(null);
                        $this->em->persist($user);
                        $this->em->flush();
                    }
                    return $user;
                }

                $user = new Utilisateur();
                $user->setEmail($email);
                $user->setGoogleId($googleUser->getId());

                $first = $googleUser->getFirstName() ?? $googleUser->getGivenName() ?? $googleUser->getName() ?? '';
                $last = $googleUser->getLastName() ?? $googleUser->getFamilyName() ?? '';

                $user->setPrenom($first ?: '');
                $user->setNom($last ?: '');
                $user->setPassword('');
                $user->setImg($googleUser->getAvatar() ?? '');
                $user->setIsVerified(true);
                $user->setEmailVerificationToken(null);
                $user->setTwoFactorEnabled(true);

                $this->em->persist($user);
                $this->em->flush();

                return $user;
            })
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return new RedirectResponse($this->router->generate('app_home'));
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new RedirectResponse($this->router->generate('app_login'));
    }

    public function start(Request $request, AuthenticationException $authException = null): Response
    {
        return new RedirectResponse($this->router->generate('connect_google_start'));
    }
}
