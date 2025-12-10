<?php

namespace App\Controller;

use App\Repository\PlantsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;

use App\Entity\Plants;

final class PlantController extends AbstractController
{
    #[Route('/api/plant', name: 'api_plant', methods: ['GET'])]
    public function getPlants(PlantsRepository $plantsRepository): JsonResponse
    {
        $plants = $plantsRepository->findAll();
        return $this->json(['plants' => $plants], Response::HTTP_OK, [], ['groups' => 'plant']);
    }
}
