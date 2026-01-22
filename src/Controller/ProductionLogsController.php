<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\ProductionLogsRepository;
use App\Repository\GardenPlantsRepository;
use App\Entity\ProductionLogs;
use App\Service\SecurityService;

final class ProductionLogsController extends AbstractController
{
    #[Route('/api/garden/{gardenId}/production-logs', name: 'api_get_garden_production_logs', methods: ['GET'])]
    public function getGardenProductionLogs(
        int $gardenId,
        SecurityService $securityService,
        GardenPlantsRepository $gardenPlantsRepository,
        ProductionLogsRepository $productionLogsRepository
    ): JsonResponse {
        $result = $securityService->requireAuthenticatedUserAndGardenOwnership($gardenId);
        if (!$result) {
            $user = $securityService->getAuthenticatedUser();
            if (!$user) {
                return $securityService->createUnauthorizedResponse();
            }
            $garden = $securityService->getGarden($gardenId);
            if (!$garden) {
                return $securityService->createGardenNotFoundResponse();
            }
            return $securityService->createForbiddenResponse();
        }

        $garden = $result['garden'];

        // Récupérer toutes les plantes du jardin
        $gardenPlants = $gardenPlantsRepository->findBy(['garden_id' => $garden]);
        
        // Récupérer tous les productionLogs pour ces plantes
        $allProductionLogs = [];
        foreach ($gardenPlants as $gardenPlant) {
            $productionLogs = $productionLogsRepository->findBy(['garden_plant_id' => $gardenPlant]);
            $allProductionLogs = array_merge($allProductionLogs, $productionLogs);
        }

        return $this->json(
            ['production_logs' => $allProductionLogs], 
            Response::HTTP_OK, 
            [], 
            ['groups' => ['production_log', 'garden_plant', 'plant']]
        );
    }

    #[Route('/api/garden/{gardenId}/production-logs', name: 'api_create_garden_production_log', methods: ['POST'])]
    public function createGardenProductionLog(
        int $gardenId,
        Request $request,
        SecurityService $securityService,
        GardenPlantsRepository $gardenPlantsRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $result = $securityService->requireAuthenticatedUserAndGardenOwnership($gardenId);
        if (!$result) {
            $user = $securityService->getAuthenticatedUser();
            if (!$user) {
                return $securityService->createUnauthorizedResponse();
            }
            $garden = $securityService->getGarden($gardenId);
            if (!$garden) {
                return $securityService->createGardenNotFoundResponse();
            }
            return $securityService->createForbiddenResponse();
        }

        $garden = $result['garden'];

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
        }

        // Vérifier les champs requis
        $required = ['garden_plant_id', 'harvested_quantity', 'date'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                return $this->json(['error' => "Le champ '{$field}' est requis"], Response::HTTP_BAD_REQUEST);
            }
        }

        // Vérifier que la plante appartient au jardin
        $gardenPlant = $gardenPlantsRepository->find($data['garden_plant_id']);
        if (!$gardenPlant) {
            return $this->json(['error' => 'Plante introuvable'], Response::HTTP_NOT_FOUND);
        }

        if ($gardenPlant->getGardenId() && $gardenPlant->getGardenId()->getId() !== $gardenId) {
            return $this->json(['error' => 'La plante n\'appartient pas à ce jardin'], Response::HTTP_BAD_REQUEST);
        }

        // Créer le productionLog
        $productionLog = (new ProductionLogs())
            ->setGardenPlantId($gardenPlant)
            ->setHarvestedQuantity((float) $data['harvested_quantity'])
            ->setDate(new \DateTime($data['date']))
            ->setUnit($data['unit'] ?? 'g')
            ->setNotes($data['notes'] ?? '')
            ->setCreatedAt(new \DateTime())
            ->setUpdatedAt(new \DateTime());

        $entityManager->persist($productionLog);
        $entityManager->flush();

        return $this->json(
            ['production_log' => $productionLog], 
            Response::HTTP_CREATED, 
            [], 
            ['groups' => ['production_log', 'garden_plant', 'plant']]
        );
    }   
}
