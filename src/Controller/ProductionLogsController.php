<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use App\Repository\ProductionLogsRepository;
use App\Entity\ProductionLogs;

final class ProductionLogsController extends AbstractController
{
    #[Route('/production/logs', name: 'app_production_logs')]
    public function index(int $gardenPlantId, ProductionLogsRepository $productionLogsRepository): JsonResponse
    {
        $productionLogsByGardenPlantId = $productionLogsRepository->findBy(['garden_plant_id' => $gardenPlantId]);

        return $this->json(['production_logs' => $productionLogsByGardenPlantId], Response::HTTP_OK, [], ['groups' => 'production_log']);
    }
        
}
