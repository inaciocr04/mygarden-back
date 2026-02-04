<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\PlantsRepository;
use App\Repository\GardenPlantsRepository;
use App\Repository\StatusesRepository;
use App\Entity\GardenPlants;
use App\Service\SecurityService;
use App\Service\PlantService;
use App\Service\GardenPlantService;

final class GardenPlantsController extends AbstractController
{
    public function __construct(
        private PlantService $plantService,
        private GardenPlantService $gardenPlantService
    ) {}
    #[Route('/api/garden/{gardenId}/plants', name: 'api_get_garden_plants', methods: ['GET'])]
    public function getGardenPlants(
        int $gardenId,
        SecurityService $securityService,
        GardenPlantsRepository $gardenPlantsRepository
    ): JsonResponse {
        $access = $securityService->requireGardenAccess($gardenId);
        if ($access instanceof JsonResponse) {
            return $access;
        }
        $garden = $access['garden'];

        $gardenPlants = $gardenPlantsRepository->findBy(['garden_id' => $garden]);
        return $this->json(['garden_plants' => $gardenPlants], Response::HTTP_OK, [], ['groups' => ['garden_plant', 'plant', 'garden']]);
    }

    #[Route('/api/garden/{gardenId}/plants', name: 'api_add_plant_to_garden', methods: ['POST'])]
    public function addPlantToGarden(
        int $gardenId,
        Request $request,
        SecurityService $securityService,
        EntityManagerInterface $entityManager,
        PlantsRepository $plantsRepository,
        StatusesRepository $statusesRepository,
    ): JsonResponse {

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $required = ['pos_x', 'pos_y', 'planted_on', 'status_id', 'garden_id', 'length', 'width', 'spacing', 'height'];
        foreach ($required as $field) {
            if (empty($data[$field] ?? null)) {
                return $this->json(['error' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
            }
        }

        if (empty($data['trefle_plant_id'] ?? null) && empty($data['plant_id'] ?? null)) {
            return $this->json(['error' => 'plant_id ou trefle_plant_id requis'], Response::HTTP_BAD_REQUEST);
        }

        $access = $securityService->requireGardenAccess($gardenId);
        if ($access instanceof JsonResponse) {
            return $access;
        }
        $garden = $access['garden'];

        if (!empty($data['trefle_plant_id'])) {
            try {
                $plant = $this->plantService->getOrCreatePlantFromTrefleId((int) $data['trefle_plant_id']);
                if (!$plant) {
                    return $this->json([
                        'error' => 'Erreur lors de la récupération/création de la plante depuis Trefle',
                        'details' => 'Impossible de récupérer ou créer la plante. Vérifiez les logs du serveur pour plus d\'informations.',
                        'trefle_plant_id' => $data['trefle_plant_id']
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            } catch (\Exception $e) {
                error_log("Exception dans addPlantToGarden: " . $e->getMessage());
                return $this->json([
                    'error' => 'Erreur lors de la récupération/création de la plante depuis Trefle',
                    'details' => $e->getMessage()
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        } else {
            $plant = $plantsRepository->find($data['plant_id']);
            if (!$plant) {
                return $this->json(['error' => 'Plante introuvable'], Response::HTTP_NOT_FOUND);
            }
        }

        $status = $statusesRepository->find($data['status_id']);
        if (!$status) {
            return $this->json(['error' => 'Statut introuvable'], Response::HTTP_NOT_FOUND);
        }

        $plantedOn = \DateTime::createFromFormat('Y-m-d', $data['planted_on']);
        if (!$plantedOn) {
            return $this->json(['error' => 'Format planted_on invalide, attendu Y-m-d'], Response::HTTP_BAD_REQUEST);
        }

        $expectedHarvest = $this->gardenPlantService->calculateExpectedHarvest($plantedOn, $plant->getGetTimePlant());
        if (!$expectedHarvest) {
            return $this->json(['error' => 'Erreur lors du calcul de la date de récolte'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $dimensions = $this->gardenPlantService->calculateFinalDimensions(
            $plant,
            $data['length'] ?? null,
            $data['width'] ?? null,
            $data['spacing'] ?? null,
            $data['height'] ?? null
        );
        $finalLength = $dimensions['length'];
        $finalWidth = $dimensions['width'];
        $finalSpacing = $dimensions['spacing'];

        $collisions = $this->gardenPlantService->checkCollision(
            $garden,
            (float) $data['pos_x'],
            (float) $data['pos_y'],
            $finalLength,
            $finalWidth,
            $finalSpacing,
            null
        );

        if ($collisions !== null && !empty($collisions)) {
            $collisionResponse = $this->gardenPlantService->formatCollisionResponse($collisions);
            return $this->json($collisionResponse, Response::HTTP_CONFLICT);
        }

        $totalLength = $finalLength + $finalSpacing * 2;
        $totalWidth = $finalWidth + $finalSpacing * 2;

        $positionValidation = $this->gardenPlantService->validatePositionInGarden(
            $garden,
            (float) $data['pos_x'],
            (float) $data['pos_y'],
            $totalLength,
            $totalWidth
        );

        if ($positionValidation !== null) {
            return $this->json($positionValidation, Response::HTTP_BAD_REQUEST);
        }

        $gardenPlant = (new GardenPlants())
            ->setPosX(round((float) $data['pos_x']))
            ->setPosY(round((float) $data['pos_y']))
            ->setPlantedOn($plantedOn)
            ->setExpectedHarvest($expectedHarvest)
            ->setNotes($data['notes'] ?? null)
            ->setLength($data['length'] ?? null)
            ->setWidth($data['width'] ?? null)
            ->setSpacing($data['spacing'] ?? null)
            ->setHeight($data['height'] ?? null)
            ->setPlantId($plant)
            ->setStatusId($status)
            ->setGardenId($garden)
            ->setCreatedAt(new \DateTime());

        $entityManager->persist($gardenPlant);
        $entityManager->flush();
        return $this->json(['garden_plant' => $gardenPlant], Response::HTTP_CREATED, [], ['groups' => ['garden_plant', 'plant', 'garden']]);
    }

    #[Route('/api/garden/{gardenId}/plants/{plantId}', name: 'api_update_garden_plant', methods: ['PUT'])]
    public function updateGardenPlant(
        int $gardenId,
        int $plantId,
        Request $request,
        SecurityService $securityService,
        EntityManagerInterface $entityManager,
        GardenPlantsRepository $gardenPlantsRepository,
        StatusesRepository $statusesRepository
    ): JsonResponse {
        $access = $securityService->requireGardenAccess($gardenId);
        if ($access instanceof JsonResponse) {
            return $access;
        }
        $garden = $access['garden'];

        $gardenPlant = $gardenPlantsRepository->find($plantId);
        if (!$gardenPlant) {
            return $this->json(['error' => 'Plante du jardin introuvable'], Response::HTTP_NOT_FOUND);
        }

        // Vérifier que la plante appartient au jardin
        if ($gardenPlant->getGardenId() && $gardenPlant->getGardenId()->getId() !== $gardenId) {
            return $this->json(['error' => 'La plante n\'appartient pas à ce jardin'], Response::HTTP_BAD_REQUEST);
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        if (isset($data['pos_x']) || isset($data['pos_y'])) {
            $newX = isset($data['pos_x']) ? round((float) $data['pos_x']) : $gardenPlant->getPosX();
            $newY = isset($data['pos_y']) ? round((float) $data['pos_y']) : $gardenPlant->getPosY();

            $plant = $gardenPlant->getPlantId();
            $dimensions = $this->gardenPlantService->calculateFinalDimensions(
                $plant,
                $gardenPlant->getLength(),
                $gardenPlant->getWidth(),
                $gardenPlant->getSpacing(),
                $gardenPlant->getHeight()
            );

            $totalLength = $dimensions['length'] + $dimensions['spacing'] * 2;
            $totalWidth = $dimensions['width'] + $dimensions['spacing'] * 2;

            $positionValidation = $this->gardenPlantService->validatePositionInGarden(
                $garden,
                $newX,
                $newY,
                $totalLength,
                $totalWidth
            );

            if ($positionValidation !== null) {
                return $this->json($positionValidation, Response::HTTP_BAD_REQUEST);
            }

            if (isset($data['pos_x'])) {
                $gardenPlant->setPosX($newX);
            }
            if (isset($data['pos_y'])) {
                $gardenPlant->setPosY($newY);
            }
        }

        if (isset($data['notes'])) {
            $gardenPlant->setNotes($data['notes']);
        }
        if (isset($data['status_id'])) {
            $status = $statusesRepository->find($data['status_id']);
            if ($status) {
                $gardenPlant->setStatusId($status);
            }
        }

        if (isset($data['planted_on'])) {
            $plantedOn = \DateTime::createFromFormat('Y-m-d', $data['planted_on']);
            if (!$plantedOn) {
                return $this->json(['error' => 'Format planted_on invalide, attendu Y-m-d'], Response::HTTP_BAD_REQUEST);
            }
            $gardenPlant->setPlantedOn($plantedOn);

            // Recalculer expected_harvest avec GardenPlantService
            $plant = $gardenPlant->getPlantId();
            if ($plant) {
                $expectedHarvest = $this->gardenPlantService->calculateExpectedHarvest($plantedOn, $plant->getGetTimePlant());
                if ($expectedHarvest) {
                    $gardenPlant->setExpectedHarvest($expectedHarvest);
                }
            }
        }

        // Mettre à jour length, width, spacing et height
        if (isset($data['length'])) {
            $gardenPlant->setLength($data['length'] !== null && $data['length'] !== '' ? (float) $data['length'] : null);
        }
        if (isset($data['width'])) {
            $gardenPlant->setWidth($data['width'] !== null && $data['width'] !== '' ? (float) $data['width'] : null);
        }
        if (isset($data['spacing'])) {
            $gardenPlant->setSpacing($data['spacing'] !== null && $data['spacing'] !== '' ? (float) $data['spacing'] : null);
        }
        if (isset($data['height'])) {
            $gardenPlant->setHeight($data['height'] !== null && $data['height'] !== '' ? (float) $data['height'] : null);
        }

        $gardenPlant->setUpdatedAt(new \DateTime());
        $entityManager->flush();

        return $this->json(['garden_plant' => $gardenPlant], Response::HTTP_OK, [], ['groups' => ['garden_plant', 'plant', 'garden']]);
    }


    #[Route('/api/garden/{gardenId}/plants/{plantId}', name: 'api_delete_garden_plant', methods: ['DELETE'])]
    public function deleteGardenPlant(
        int $gardenId,
        int $plantId,
        SecurityService $securityService,
        EntityManagerInterface $entityManager,
        GardenPlantsRepository $gardenPlantsRepository
    ): JsonResponse {
        $access = $securityService->requireGardenAccess($gardenId);
        if ($access instanceof JsonResponse) {
            return $access;
        }
        $garden = $access['garden'];

        $gardenPlant = $gardenPlantsRepository->find($plantId);
        if (!$gardenPlant) {
            return $this->json(['error' => 'Plante du jardin introuvable'], Response::HTTP_NOT_FOUND);
        }

        // Vérifier que la plante appartient au jardin
        if ($gardenPlant->getGardenId() && $gardenPlant->getGardenId()->getId() !== $gardenId) {
            return $this->json(['error' => 'La plante n\'appartient pas à ce jardin'], Response::HTTP_BAD_REQUEST);
        }

        $entityManager->remove($gardenPlant);
        $entityManager->flush();

        return $this->json(['message' => 'Plante retirée du jardin avec succès'], Response::HTTP_OK);
    }
}
