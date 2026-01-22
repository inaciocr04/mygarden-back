<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Gardens;
use App\Repository\GardensRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class SecurityService
{
    public function __construct(
        private Security $security,
        private GardensRepository $gardensRepository
    ) {
    }

    /**
     * Vérifie que l'utilisateur est authentifié
     * 
     * @return User|null Retourne l'utilisateur si authentifié, null sinon
     */
    public function getAuthenticatedUser(): ?User
    {
        $user = $this->security->getUser();
        return $user instanceof User ? $user : null;
    }

    /**
     * Vérifie que l'utilisateur est authentifié et retourne une erreur si ce n'est pas le cas
     * 
     * @return array|null Retourne ['user' => User] si authentifié, null sinon (pour retourner une erreur)
     */
    public function requireAuthenticatedUser(): ?array
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            return null;
        }
        return ['user' => $user];
    }

    /**
     * Vérifie que le jardin existe
     * 
     * @param int $gardenId
     * @return Gardens|null Retourne le jardin s'il existe, null sinon
     */
    public function getGarden(int $gardenId): ?Gardens
    {
        return $this->gardensRepository->find($gardenId);
    }

    /**
     * Vérifie que le jardin existe et appartient à l'utilisateur
     * 
     * @param int $gardenId
     * @param User $user
     * @return array|null Retourne ['garden' => Gardens, 'user' => User] si valide, null sinon
     */
    public function requireGardenOwnership(int $gardenId, User $user): ?array
    {
        $garden = $this->getGarden($gardenId);
        if (!$garden) {
            return null;
        }

        // Vérifier que le jardin appartient à l'utilisateur
        if ($garden->getUserId() && $garden->getUserId()->getId() !== $user->getId()) {
            return null;
        }

        return ['garden' => $garden, 'user' => $user];
    }

    /**
     * Vérifie l'authentification et la propriété du jardin en une seule méthode
     * 
     * @param int $gardenId
     * @return array|null Retourne ['garden' => Gardens, 'user' => User] si valide, null sinon
     */
    public function requireAuthenticatedUserAndGardenOwnership(int $gardenId): ?array
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            return null;
        }

        return $this->requireGardenOwnership($gardenId, $user);
    }

    /**
     * Crée une réponse JSON d'erreur pour un utilisateur non authentifié
     */
    public function createUnauthorizedResponse(): JsonResponse
    {
        return new JsonResponse(
            ['error' => 'Utilisateur non authentifié'],
            Response::HTTP_UNAUTHORIZED
        );
    }

    /**
     * Crée une réponse JSON d'erreur pour un jardin introuvable
     */
    public function createGardenNotFoundResponse(): JsonResponse
    {
        return new JsonResponse(
            ['error' => 'Jardin introuvable'],
            Response::HTTP_NOT_FOUND
        );
    }

    /**
     * Crée une réponse JSON d'erreur pour un accès non autorisé
     */
    public function createForbiddenResponse(): JsonResponse
    {
        return new JsonResponse(
            ['error' => 'Accès non autorisé'],
            Response::HTTP_FORBIDDEN
        );
    }
}
