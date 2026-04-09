<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        if ($this->getUser()) {
            if ($this->isGranted('ROLE_ADMIN')) {
                return $this->redirectToRoute('app_admin_dashboard');
            } elseif ($this->isGranted('ROLE_RH')) {
                return $this->redirectToRoute('app_rh_dashboard');
            }
            return $this->redirectToRoute('app_profile');
        }

        return $this->redirectToRoute('app_login');
    }

    #[Route('/hash-passwords', name: 'app_hash_passwords')]
    public function hashPasswords(\Doctrine\ORM\EntityManagerInterface $em, \Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface $hasher): Response
    {
        $users = $em->getRepository(\App\Entity\Utilisateur::class)->findAll();
        $count = 0;
        foreach ($users as $user) {
            $pass = $user->getMotDePasse();
            // If password is less than 50 chars, it's probably plain text (bcrypt hashes are 60 chars)
            if ($pass && strlen($pass) < 50) {
                $user->setPassword($hasher->hashPassword($user, $pass));
                $count++;
            }
        }
        $em->flush();
        
        return new Response("Mots de passe hachés avec succès ($count utilisateurs mis à jour). Vous pouvez maintenant vous connecter correctement !");
    }
}
