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
    #[Route('/api/production-logs/{id}', name: 'api_update_production_log', methods: ['PUT'])]
    public function updateProductionLog(
        int $id,
        Request $request,
        SecurityService $securityService,
        ProductionLogsRepository $productionLogsRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $productionLog = $productionLogsRepository->find($id);
        if (!$productionLog) {
            return $this->json(['error' => 'Production log introuvable'], Response::HTTP_NOT_FOUND);
        }

        // Vérifier que l'utilisateur est propriétaire du jardin
        $gardenId = $productionLog->getGardenPlantId()?->getGardenId()?->getId();
        if (!$gardenId) {
            return $this->json(['error' => 'Jardin introuvable'], Response::HTTP_NOT_FOUND);
        }

        $result = $securityService->requireAuthenticatedUserAndGardenOwnership($gardenId);
        if (!$result) {
            $user = $securityService->getAuthenticatedUser();
            if (!$user) {
                return $securityService->createUnauthorizedResponse();
            }
            return $securityService->createForbiddenResponse();
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
        }

        // Mettre à jour les champs si fournis
        if (isset($data['harvested_quantity'])) {
            $productionLog->setHarvestedQuantity((float) $data['harvested_quantity']);
        }
        if (isset($data['date'])) {
            $date = new \DateTime($data['date']);
            $productionLog->setDate($date);
        }
        if (isset($data['unit'])) {
            $productionLog->setUnit($data['unit']);
        }
        if (isset($data['notes'])) {
            $productionLog->setNotes($data['notes']);
        }

        $productionLog->setUpdatedAt(new \DateTime());
        $entityManager->flush();

        return $this->json(
            ['production_log' => $productionLog], 
            Response::HTTP_OK, 
            [], 
            ['groups' => ['production_log', 'garden_plant', 'plant']]
        );
    }

    #[Route('/api/production-logs/{id}', name: 'api_delete_production_log', methods: ['DELETE'])]
    public function deleteProductionLog(
        int $id,
        SecurityService $securityService,
        ProductionLogsRepository $productionLogsRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $productionLog = $productionLogsRepository->find($id);
        if (!$productionLog) {
            return $this->json(['error' => 'Production log introuvable'], Response::HTTP_NOT_FOUND);
        }

        // Vérifier que l'utilisateur est propriétaire du jardin
        $gardenId = $productionLog->getGardenPlantId()?->getGardenId()?->getId();
        if (!$gardenId) {
            return $this->json(['error' => 'Jardin introuvable'], Response::HTTP_NOT_FOUND);
        }

        $result = $securityService->requireAuthenticatedUserAndGardenOwnership($gardenId);
        if (!$result) {
            $user = $securityService->getAuthenticatedUser();
            if (!$user) {
                return $securityService->createUnauthorizedResponse();
            }
            return $securityService->createForbiddenResponse();
        }

        $entityManager->remove($productionLog);
        $entityManager->flush();

        return $this->json(['message' => 'Récolte supprimée avec succès'], Response::HTTP_OK);
    }

}
