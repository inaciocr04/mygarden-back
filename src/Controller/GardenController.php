<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\GardensRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\UserRepository;
use App\Entity\Gardens;
use App\Entity\User;


final class GardenController extends AbstractController
{
    #[Route('/api/garden', name: 'api_get_gardens', methods: ['GET'])]
    public function getGardens(GardensRepository $gardensRepository, UserRepository $usersRepository): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['error' => 'Utilisateur non authentifié'], Response::HTTP_UNAUTHORIZED);
        }
        $gardens = $gardensRepository->findBy(['user_id' => $usersRepository->find($user->getId())]);
        return $this->json(['gardens' => $gardens], Response::HTTP_OK, [], ['groups' => 'garden']);
    }

    #[Route('/api/garden/{id}', name: 'api_get_garden', methods: ['GET'])]
    public function getGarden(int $id, GardensRepository $gardensRepository): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['error' => 'Utilisateur non authentifié'], Response::HTTP_UNAUTHORIZED);
        }
        $garden = $gardensRepository->find($id);
        if (!$garden) {
            return $this->json(['error' => 'Jardin introuvable'], Response::HTTP_NOT_FOUND);
        }
        // Vérifier que le jardin appartient à l'utilisateur
        if ($garden->getUserId() && $garden->getUserId()->getId() !== $user->getId()) {
            return $this->json(['error' => 'Accès non autorisé'], Response::HTTP_FORBIDDEN);
        }
        return $this->json(['garden' => $garden], Response::HTTP_OK, [], ['groups' => 'garden']);
    }

    #[Route('/api/garden', name: 'api_create_garden', methods: ['POST'])]
    public function createGarden(Request $request, EntityManagerInterface $entityManager, UserRepository $usersRepository): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $required = ['name', 'width', 'height'];
        foreach ($required as $field) {
            if (empty($data[$field] ?? null)) {
                return $this->json(['error' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
            }
        }

        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_NOT_FOUND);
        }

        $garden = (new Gardens())
            ->setName($data['name'])
            ->setWidth($data['width'])
            ->setHeight($data['height'])
            ->setStatus(true)
            ->setIsDefault(false)
            ->setCreatedAt(new \DateTime())
            ->setUserId($user);

        $entityManager->persist($garden);
        $entityManager->flush();
        return $this->json(['garden' => $garden], Response::HTTP_CREATED, [], ['groups' => 'garden']);
    }
}
