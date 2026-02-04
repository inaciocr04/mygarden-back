<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use App\Service\UserService;

final class UserController extends AbstractController
{
    public function __construct(
        private UserService $userService
    ) {}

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
    public function register(Request $request): JsonResponse
    {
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

        $result = $this->userService->registerUser($email, $pseudo, $password);

        if (isset($result['error'])) {
            return $this->json(
                $result,
                Response::HTTP_BAD_REQUEST
            );
        }

        return $this->json(
            [
                'user' => $result['user'],
            ],
            Response::HTTP_CREATED,
            [],
            ['groups' => 'user']
        );
    }

    #[Route('/api/user', name: 'api_user_update', methods: ['PUT'])]
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->json(
                ['error' => 'Utilisateur non authentifié'],
                Response::HTTP_UNAUTHORIZED
            );
        }

        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return $this->json(
                ['error' => 'Données JSON invalides'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $email = $data['email'] ?? null;
        $pseudo = $data['pseudo'] ?? null;
        $password = $data['password'] ?? null;

        if ($email === null && $pseudo === null && $password === null) {
            return $this->json(
                ['error' => 'Au moins un champ (email, pseudo ou password) doit être fourni'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $result = $this->userService->updateProfile($user, $email, $pseudo, $password);

        if (isset($result['error'])) {
            return $this->json(
                $result,
                Response::HTTP_BAD_REQUEST
            );
        }

        return $this->json(
            ['user' => $result['user']],
            Response::HTTP_OK,
            [],
            ['groups' => 'user']
        );
    }
}
