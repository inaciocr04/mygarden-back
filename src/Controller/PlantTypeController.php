<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\PlantTypesRepository;

final class PlantTypeController extends AbstractController
{
    #[Route('/plant/type', name: 'app_get_plant_type')]
    public function getPlantTypes(PlantTypesRepository $plantTypesRepository): JsonResponse
    {
        $plantTypes = $plantTypesRepository->findAll();
        return $this->json(['plant_types' => $plantTypes], Response::HTTP_OK, [], ['groups' => 'plant_type']);
    }
}
