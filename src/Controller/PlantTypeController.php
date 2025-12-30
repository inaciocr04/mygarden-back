<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\PlantTypesRepository;

final class PlantTypeController extends AbstractController
{
    #[Route('/api/plant-types', name: 'api_get_plant_type', methods: ['GET'])]
    public function getPlantTypes(PlantTypesRepository $plantTypesRepository): JsonResponse
    {
        $plantTypes = $plantTypesRepository->findAll();
        return $this->json(['plant_types' => $plantTypes], Response::HTTP_OK, [], ['groups' => 'plant_type']);
    }
}
