<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\PlantTypesRepository;
use App\Entity\PlantTypes;
use Doctrine\ORM\EntityManagerInterface;

final class PlantTypeController extends AbstractController
{
    #[Route('/api/plant-types', name: 'api_get_plant_type', methods: ['GET'])]
    public function getPlantTypes(PlantTypesRepository $plantTypesRepository): JsonResponse
    {
        $plantTypes = $plantTypesRepository->findAll();
        return $this->json(['plant_types' => $plantTypes], Response::HTTP_OK, [], ['groups' => 'plant_type']);
    }

    #[Route('/api/plant-types', name: 'api_plant_type_create', methods: ['POST'])]
    public function createPlantType(
        Request $request,
        PlantTypesRepository $plantTypesRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $name = $data['name'] ?? null;
        if (empty($name)) {
            return $this->json(['error' => 'Le nom est requis'], Response::HTTP_BAD_REQUEST);
        }

        // Vérifier si le type existe déjà par nom
        $existingType = $plantTypesRepository->findOneBy(['name' => $name]);
        if ($existingType) {
            return $this->json(['plant_type' => $existingType], Response::HTTP_OK, [], ['groups' => 'plant_type']);
        }

        // Vérifier si le type existe déjà par api_id si fourni
        $apiId = $data['api_id'] ?? null;
        if ($apiId) {
            $existingType = $plantTypesRepository->findOneBy(['api_id' => $apiId]);
            if ($existingType) {
                return $this->json(['plant_type' => $existingType], Response::HTTP_OK, [], ['groups' => 'plant_type']);
            }
        }

        // Créer le nouveau type
        $plantType = (new PlantTypes())
            ->setName($name);

        if ($apiId) {
            $plantType->setApiId($apiId);
        }

        $entityManager->persist($plantType);
        $entityManager->flush();

        return $this->json(['plant_type' => $plantType], Response::HTTP_CREATED, [], ['groups' => 'plant_type']);
    }
}
