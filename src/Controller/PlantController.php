<?php

namespace App\Controller;

use App\Repository\PlantsRepository;
use App\Repository\PlantTypesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use App\Entity\Plants;
use Symfony\Component\HttpFoundation\Request;

final class PlantController extends AbstractController
{
    #[Route('/api/plant', name: 'api_plant', methods: ['GET'])]
    public function getPlants(PlantsRepository $plantsRepository): JsonResponse
    {
        $plants = $plantsRepository->findAll();
        return $this->json(['plants' => $plants], Response::HTTP_OK, [], ['groups' => 'plant']);
    }

    #[Route('/api/plant/{id}', name: 'api_plant_show', methods: ['GET'])]
    public function showPlant(int $id, PlantsRepository $plantsRepository): JsonResponse
    {
        $plant = $plantsRepository->find($id);
        if (!$plant) {
            return $this->json(['error' => 'Plant not found'], Response::HTTP_NOT_FOUND);
        }
        return $this->json(['plant' => $plant], Response::HTTP_OK, [], ['groups' => 'plant']);
    }

    #[Route('/api/plant', name: 'api_plant_create', methods: ['POST'])]
    public function createPlant(
        Request $request,
        PlantsRepository $plantsRepository,
        PlantTypesRepository $plantTypesRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $required = ['name', 'getTimePlant', 'width', 'height', 'spacing', 'typeId'];
        foreach ($required as $field) {
            if (empty($data[$field] ?? null)) {
                return $this->json(['error' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
            }
        }

        $plantType = $plantTypesRepository->find($data['typeId']);
        if (!$plantType) {
            return $this->json(['error' => 'Type de plante introuvable'], Response::HTTP_NOT_FOUND);
        }

        // Vérifier si la plante existe déjà par api_id si fourni
        $apiId = $data['api_id'] ?? null;
        if ($apiId) {
            $existingPlant = $plantsRepository->findOneBy(['api_id' => $apiId]);
            if ($existingPlant) {
                return $this->json(['plant' => $existingPlant], Response::HTTP_OK, [], ['groups' => 'plant']);
            }
        }

        $plant = (new Plants())
            ->setName($data['name'])
            ->setGetTimePlant($data['getTimePlant'])
            ->setWidth($data['width'])
            ->setHeight($data['height'])
            ->setSpacing($data['spacing'])
            ->setTypeId($plantType)
            ->setCreatedAt(new \DateTime());

        if ($apiId) {
            $plant->setApiId($apiId);
        }

        $entityManager->persist($plant);
        $entityManager->flush();
        return $this->json(['plant' => $plant], Response::HTTP_CREATED, [], ['groups' => 'plant']);
    }
}
