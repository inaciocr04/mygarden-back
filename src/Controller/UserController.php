<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;

final class UserController extends AbstractController
{
    #[Route('/api/user', name: 'api_user', methods: ['GET'])]
    public function getUsers(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json(
                ['error' => 'Utilisateur non authentifié'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        return $this->json(
            ['user' => $user],
            Response::HTTP_OK,
            [],
            ['groups' => 'user']
        );
    }

    #[Route('/api/register', name: 'api_register', methods: ['POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return $this->json(
                ['error' => 'Données JSON invalides'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $pseudo = $data['pseudo'] ?? null;
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;


        if (!$pseudo || !$email || !$password) {
            return $this->json(
                ['error' => 'Les champs pseudo, email et password sont requis'],
                Response::HTTP_BAD_REQUEST
            );
        }

        // Validation du mot de passe
        $passwordLength = strlen($password);
        if ($passwordLength < 8) {
            return $this->json(
                ['error' => 'Le mot de passe doit contenir au moins 8 caractères'],
                Response::HTTP_BAD_REQUEST
            );
        }
        if ($passwordLength > 128) {
            return $this->json(
                ['error' => 'Le mot de passe ne doit pas dépasser 128 caractères'],
                Response::HTTP_BAD_REQUEST
            );
        }
        if (!preg_match('/[A-Z]/', $password)) {
            return $this->json(
                ['error' => 'Le mot de passe doit contenir au moins une majuscule'],
                Response::HTTP_BAD_REQUEST
            );
        }
        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $password)) {
            return $this->json(
                ['error' => 'Le mot de passe doit contenir au moins un caractère spécial (!@#$%^&*...)'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $email, 'pseudo' => $pseudo]);
        if ($existingUser) {
            return $this->json(
                ['error' => 'Cet email ou pseudo est déjà utilisé'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $user = new User();
        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setPassword($passwordHasher->hashPassword($user, $password));
        $user->setRoles(['ROLE_USER']);

        $entityManager->persist($user);
        $entityManager->flush();

        return $this->json(
            [
                'user' => $user,
            ],
            Response::HTTP_CREATED,
            [],
            ['groups' => 'user']
        );
    }
}
