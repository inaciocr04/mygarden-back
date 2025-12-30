<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\GardensRepository;
use App\Repository\PlantsRepository;
use App\Repository\GardenPlantsRepository;
use App\Repository\StatusesRepository;
use App\Entity\GardenPlants;
use App\Entity\User;

final class GardenPlantsController extends AbstractController
{
    #[Route('/api/garden/{gardenId}/plants', name: 'api_get_garden_plants', methods: ['GET'])]
    public function getGardenPlants(
        int $gardenId,
        GardensRepository $gardensRepository,
        GardenPlantsRepository $gardenPlantsRepository
    ): JsonResponse {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['error' => 'Utilisateur non authentifié'], Response::HTTP_UNAUTHORIZED);
        }

        $garden = $gardensRepository->find($gardenId);
        if (!$garden) {
            return $this->json(['error' => 'Jardin introuvable'], Response::HTTP_NOT_FOUND);
        }

        // Vérifier que le jardin appartient à l'utilisateur
        if ($garden->getUserId() && $garden->getUserId()->getId() !== $user->getId()) {
            return $this->json(['error' => 'Accès non autorisé'], Response::HTTP_FORBIDDEN);
        }

        $gardenPlants = $gardenPlantsRepository->findBy(['garden_id' => $garden]);
        return $this->json(['garden_plants' => $gardenPlants], Response::HTTP_OK, [], ['groups' => ['garden_plant', 'plant', 'garden']]);
    }

    #[Route('/api/garden/{gardenId}/plants', name: 'api_add_plant_to_garden', methods: ['POST'])]
    public function addPlantToGarden(
        int $gardenId,
        Request $request,
        EntityManagerInterface $entityManager,
        GardensRepository $gardensRepository,
        PlantsRepository $plantsRepository,
        StatusesRepository $statusesRepository,
    ): JsonResponse {

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $required = ['pos_x', 'pos_y', 'planted_on', 'notes', 'plant_id', 'status_id', 'garden_id'];
        foreach ($required as $field) {
            if (empty($data[$field] ?? null)) {
                return $this->json(['error' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
            }
        }

        $garden = $gardensRepository->find($gardenId);
        if (!$garden) {
            return $this->json(['error' => 'Jardin introuvable'], Response::HTTP_NOT_FOUND);
        }
        $plant = $plantsRepository->find($data['plant_id']);
        if (!$plant) {
            return $this->json(['error' => 'Plante introuvable'], Response::HTTP_NOT_FOUND);
        }
        $status = $statusesRepository->find($data['status_id']);
        if (!$status) {
            return $this->json(['error' => 'Statut introuvable'], Response::HTTP_NOT_FOUND);
        }

        $plantedOn = \DateTime::createFromFormat('Y-m-d', $data['planted_on']);
        if (!$plantedOn) {
            return $this->json(['error' => 'Format planted_on invalide, attendu Y-m-d'], 400);
        }
        
        $expectedHarvest = (clone $plantedOn)->modify('+' . (int) $plant->getGetTimePlant() . ' days');
        
        if (!$expectedHarvest) {
            return $this->json(['error' => 'Erreur lors du calcul de la date de récolte'], 500);
        }

        $gardenPlant = (new GardenPlants())
            ->setPosX($data['pos_x'])
            ->setPosY($data['pos_y'])
            ->setPlantedOn($plantedOn)
            ->setExpectedHarvest($expectedHarvest)
            ->setNotes($data['notes'])
            ->setPlantId($plant)
            ->setStatusId($status)
            ->setGardenId($garden)
            ->setCreatedAt(new \DateTime());

        $entityManager->persist($gardenPlant);
        $entityManager->flush();
        return $this->json(['garden_plant' => $gardenPlant], Response::HTTP_CREATED, [], ['groups' => ['garden_plant', 'plant', 'garden']]);
    }
}
