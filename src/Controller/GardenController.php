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
use App\Repository\GardenPlantsRepository;
use App\Entity\Gardens;
use App\Service\SecurityService;


final class GardenController extends AbstractController
{
    #[Route('/api/garden', name: 'api_get_gardens', methods: ['GET'])]
    public function getGardens(SecurityService $securityService, GardensRepository $gardensRepository, UserRepository $usersRepository, GardenPlantsRepository $gardenPlantsRepository): JsonResponse
    {
        $user = $securityService->getAuthenticatedUser();
        if (!$user) {
            return $securityService->createUnauthorizedResponse();
        }
        $gardens = $gardensRepository->findBy(['user_id' => $usersRepository->find($user->getId())]);

        $gardensData = [];
        foreach ($gardens as $garden) {
            $plantCount = $gardenPlantsRepository->count(['garden_id' => $garden]);
            $gardenArray = json_decode($this->json($garden, Response::HTTP_OK, [], ['groups' => 'garden'])->getContent(), true);
            $gardenArray['plant_count'] = $plantCount;
            $gardensData[] = $gardenArray;
        }

        return $this->json(['gardens' => $gardensData], Response::HTTP_OK);
    }

    #[Route('/api/garden/{id}', name: 'api_get_garden', methods: ['GET'])]
    public function getGarden(int $id, SecurityService $securityService, GardenPlantsRepository $gardenPlantsRepository): JsonResponse
    {
        $access = $securityService->requireGardenAccess($id);
        if ($access instanceof JsonResponse) {
            return $access;
        }
        $garden = $access['garden'];
        return $this->json(['garden' => $garden], Response::HTTP_OK, [], ['groups' => ['garden']]);
    }

    #[Route('/api/garden', name: 'api_create_garden', methods: ['POST'])]
    public function createGarden(Request $request, SecurityService $securityService, EntityManagerInterface $entityManager, UserRepository $usersRepository): JsonResponse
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

        $user = $securityService->getAuthenticatedUser();
        if (!$user) {
            return $securityService->createUnauthorizedResponse();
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

    #[Route('/api/garden/{id}', name: 'api_update_garden', methods: ['PUT', 'PATCH'])]
    public function updateGarden(int $id, Request $request, SecurityService $securityService, EntityManagerInterface $entityManager): JsonResponse
    {
        $access = $securityService->requireGardenAccess($id);
        if ($access instanceof JsonResponse) {
            return $access;
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $required = ['name', 'width', 'height'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
                return $this->json(['error' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
            }
        }

        $garden = $access['garden'];
        $garden->setName($data['name'])
            ->setWidth((float) $data['width'])
            ->setHeight((float) $data['height'])
            ->setStatus($data['status'] ?? $garden->isStatus())
            ->setIsDefault($data['is_default'] ?? $garden->isDefault())
            ->setUpdatedAt(new \DateTime());

        $entityManager->flush();
        return $this->json(['garden' => $garden], Response::HTTP_OK, [], ['groups' => 'garden']);
    }

    #[Route('/api/garden/{id}', name: 'api_delete_garden', methods: ['DELETE'])]
    public function deleteGarden(int $id, SecurityService $securityService, EntityManagerInterface $entityManager, GardenPlantsRepository $gardenPlantsRepository)
    {
        $access = $securityService->requireGardenAccess($id);
        if ($access instanceof JsonResponse) {
            return $access;
        }
        $garden = $access['garden'];
        $gardenPlants = $gardenPlantsRepository->findBy(['garden_id' => $garden]);
        foreach ($gardenPlants as $gardenPlant) {
            $entityManager->remove($gardenPlant);
        }
        $entityManager->remove($garden);
        $entityManager->flush();
        return $this->json(['message' => 'Jardin supprimé avec succès'], Response::HTTP_OK);
    }
}
