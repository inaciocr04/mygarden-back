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
use App\Repository\PlantTypesRepository;
use App\Entity\GardenPlants;
use App\Entity\Plants;
use App\Entity\PlantTypes;
use App\Service\SecurityService;

final class GardenPlantsController extends AbstractController
{
    #[Route('/api/garden/{gardenId}/plants', name: 'api_get_garden_plants', methods: ['GET'])]
    public function getGardenPlants(
        int $gardenId,
        SecurityService $securityService,
        GardenPlantsRepository $gardenPlantsRepository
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
        PlantTypesRepository $plantTypesRepository,
    ): JsonResponse {

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        // Accepter soit plant_id (ancien format) soit trefle_plant_id (nouveau format)
        $required = ['pos_x', 'pos_y', 'planted_on', 'status_id', 'garden_id'];
        foreach ($required as $field) {
            if (empty($data[$field] ?? null)) {
                return $this->json(['error' => 'Données invalides'], Response::HTTP_BAD_REQUEST);
            }
        }

        if (empty($data['trefle_plant_id'] ?? null) && empty($data['plant_id'] ?? null)) {
            return $this->json(['error' => 'plant_id ou trefle_plant_id requis'], Response::HTTP_BAD_REQUEST);
        }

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

        // Si trefle_plant_id est fourni, vérifier/créer la plante via api_id
        if (!empty($data['trefle_plant_id'])) {
            try {
                $plant = $this->getOrCreatePlantFromTrefleId(
                    (int) $data['trefle_plant_id'],
                    $entityManager,
                    $plantsRepository,
                    $plantTypesRepository
                );
                if (!$plant) {
                    error_log("getOrCreatePlantFromTrefleId a retourné null pour trefle_plant_id: " . $data['trefle_plant_id']);
                    return $this->json([
                        'error' => 'Erreur lors de la récupération/création de la plante depuis Trefle',
                        'details' => 'Impossible de récupérer ou créer la plante. Vérifiez les logs du serveur pour plus d\'informations.',
                        'trefle_plant_id' => $data['trefle_plant_id']
                    ], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            } catch (\Exception $e) {
                error_log("Exception dans addPlantToGarden: " . $e->getMessage());
                error_log("Stack trace: " . $e->getTraceAsString());
                return $this->json([
                    'error' => 'Erreur lors de la récupération/création de la plante depuis Trefle',
                    'details' => $e->getMessage()
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        } else {
            // Ancien format : utiliser plant_id directement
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
            return $this->json(['error' => 'Format planted_on invalide, attendu Y-m-d'], 400);
        }

        $expectedHarvest = (clone $plantedOn)->modify('+' . (int) $plant->getGetTimePlant() . ' days');

        if (!$expectedHarvest) {
            return $this->json(['error' => 'Erreur lors du calcul de la date de récolte'], 500);
        }

        // Utiliser les dimensions personnalisées si fournies, sinon utiliser les valeurs par défaut de la plante
        $plantLength = $data['length'] ?? null;
        $plantWidth = $data['width'] ?? null;
        $plantSpacing = $data['spacing'] ?? null;
        $plantHeight = $data['height'] ?? null;

        // Si length ou width ne sont pas fournis, utiliser les valeurs par défaut de la plante
        // length correspond à la dimension horizontale (X), width à la dimension verticale (Y)
        // Pour l'instant, on utilise width pour les deux si length n'est pas fourni
        $finalLength = $plantLength ?? ($plantWidth ?? ($plant->getWidth() ?? 1.0));
        $finalWidth = $plantWidth ?? ($plant->getWidth() ?? 1.0);
        $finalSpacing = $plantSpacing ?? ($plant->getSpacing() ?? 2.0);

        // Vérifier les collisions avant d'ajouter la plante
        $gardenPlantsRepository = $entityManager->getRepository(GardenPlants::class);
        $collisions = $this->checkCollision(
            $garden,
            $gardenPlantsRepository,
            (float) $data['pos_x'],
            (float) $data['pos_y'],
            $finalLength,
            $finalWidth,
            $finalSpacing,
            null // Pas de plante à exclure pour un nouvel ajout
        );

        if ($collisions !== null && !empty($collisions)) {
            // Construire le message avec toutes les plantes en collision
            $collisionMessages = [];
            $conflictingPlantsInfo = [];

            foreach ($collisions as $collision) {
                $collisionPlantName = $collision->getPlantId() ? $collision->getPlantId()->getName() : 'une plante';
                $collisionPlant = $collision->getPlantId();

                // Récupérer les dimensions de la plante en collision
                $collisionLength = $collision->getLength() ?? ($collisionPlant ? $collisionPlant->getWidth() : 1.0);
                $collisionWidth = $collision->getWidth() ?? ($collisionPlant ? $collisionPlant->getWidth() : 1.0);
                $collisionPosX = $collision->getPosX();
                $collisionPosY = $collision->getPosY();

                $collisionMessages[] = sprintf(
                    "'%s' à (%.1fm, %.1fm) - dimensions: %.1fm × %.1fm",
                    $collisionPlantName,
                    $collisionPosX,
                    $collisionPosY,
                    $collisionLength,
                    $collisionWidth
                );

                $conflictingPlantsInfo[] = [
                    'id' => $collision->getId(),
                    'name' => $collisionPlantName,
                    'position' => ['x' => $collisionPosX, 'y' => $collisionPosY],
                    'dimensions' => ['length' => $collisionLength, 'width' => $collisionWidth]
                ];
            }

            $message = "Cette position entre en conflit avec " . (count($collisions) > 1 ? "les plantes suivantes" : "la plante suivante") . " : " . implode(" ; ", $collisionMessages) . ". Veuillez déplacer cette plante ou choisir une autre position.";

            return $this->json([
                'error' => 'Collision détectée',
                'message' => $message,
                'conflicting_plants' => $conflictingPlantsInfo
            ], Response::HTTP_CONFLICT);
        }

        // Vérifier que la plante est dans les limites du jardin
        $totalLength = $finalLength + $finalSpacing * 2;
        $totalWidth = $finalWidth + $finalSpacing * 2;

        $gardenWidth = $garden->getWidth();
        $gardenHeight = $garden->getHeight();

        // Calculer les limites de la plante
        $leftBound = $data['pos_x'] - $totalLength / 2;
        $rightBound = $data['pos_x'] + $totalLength / 2;
        $topBound = $data['pos_y'] - $totalWidth / 2;
        $bottomBound = $data['pos_y'] + $totalWidth / 2;

        if (
            $leftBound < 0 ||
            $rightBound > $gardenWidth ||
            $topBound < 0 ||
            $bottomBound > $gardenHeight
        ) {
            return $this->json([
                'error' => 'Position invalide',
                'message' => sprintf(
                    'La plante dépasse les limites du jardin (%.2fm × %.2fm). Position: (%.2f, %.2f), Taille totale: %.2fm × %.2fm',
                    $gardenWidth,
                    $gardenHeight,
                    $data['pos_x'],
                    $data['pos_y'],
                    $totalLength,
                    $totalWidth
                )
            ], Response::HTTP_BAD_REQUEST);
        }

        $gardenPlant = (new GardenPlants())
            ->setPosX(round((float) $data['pos_x']))
            ->setPosY(round((float) $data['pos_y']))
            ->setPlantedOn($plantedOn)
            ->setExpectedHarvest($expectedHarvest)
            ->setNotes($data['notes'] ?? null)
            ->setLength($plantLength)
            ->setWidth($plantWidth)
            ->setSpacing($plantSpacing)
            ->setHeight($plantHeight)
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

        // Mettre à jour la position si fournie
        if (isset($data['pos_x']) || isset($data['pos_y'])) {
            $newX = isset($data['pos_x']) ? round((float) $data['pos_x']) : $gardenPlant->getPosX();
            $newY = isset($data['pos_y']) ? round((float) $data['pos_y']) : $gardenPlant->getPosY();

            // Vérifier uniquement que la plante est dans les limites du jardin
            // On ne vérifie plus les collisions pour permettre le déplacement libre
            $plant = $gardenPlant->getPlantId();
            $plantWidth = $plant->getWidth() ?? 0.2;
            $plantHeight = $plant->getHeight() ?? 0.2;
            $plantSpacing = $plant->getSpacing() ?? 0.1;
            $totalWidth = $plantWidth + $plantSpacing * 2;
            $totalHeight = $plantHeight + $plantSpacing * 2;

            $gardenWidth = $garden->getWidth();
            $gardenHeight = $garden->getHeight();

            // Calculer les limites de la plante
            $leftBound = $newX - $totalWidth / 2;
            $rightBound = $newX + $totalWidth / 2;
            $topBound = $newY - $totalHeight / 2;
            $bottomBound = $newY + $totalHeight / 2;

            if (
                $leftBound < 0 ||
                $rightBound > $gardenWidth ||
                $topBound < 0 ||
                $bottomBound > $gardenHeight
            ) {
                return $this->json([
                    'error' => 'Position invalide',
                    'message' => sprintf(
                        'La plante dépasse les limites du jardin (%.2fm × %.2fm). Position: (%.2f, %.2f), Taille totale: %.2fm × %.2fm',
                        $gardenWidth,
                        $gardenHeight,
                        $newX,
                        $newY,
                        $totalWidth,
                        $totalHeight
                    )
                ], Response::HTTP_BAD_REQUEST);
            }

            if (isset($data['pos_x'])) {
                $gardenPlant->setPosX($newX);
            }
            if (isset($data['pos_y'])) {
                $gardenPlant->setPosY($newY);
            }
        }

        // Mettre à jour les autres champs si fournis
        if (isset($data['notes'])) {
            $gardenPlant->setNotes($data['notes']);
        }
        if (isset($data['status_id'])) {
            $status = $statusesRepository->find($data['status_id']);
            if ($status) {
                $gardenPlant->setStatusId($status);
            }
        }

        // Mettre à jour planted_on et recalculer expected_harvest
        if (isset($data['planted_on'])) {
            $plantedOn = \DateTime::createFromFormat('Y-m-d', $data['planted_on']);
            if (!$plantedOn) {
                return $this->json(['error' => 'Format planted_on invalide, attendu Y-m-d'], Response::HTTP_BAD_REQUEST);
            }
            $gardenPlant->setPlantedOn($plantedOn);

            // Recalculer expected_harvest
            $plant = $gardenPlant->getPlantId();
            if ($plant) {
                $expectedHarvest = (clone $plantedOn)->modify('+' . (int) $plant->getGetTimePlant() . ' days');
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

    /**
     * Vérifie si une position entre en collision avec d'autres plantes
     * @return array|null Tableau des plantes en collision, ou null si pas de collision
     */
    private function checkCollision(
        $garden,
        GardenPlantsRepository $gardenPlantsRepository,
        float $posX,
        float $posY,
        float $plantLength,
        float $plantWidth,
        float $plantSpacing,
        ?int $excludePlantId = null,
        ?float $originalX = null,
        ?float $originalY = null
    ): ?array {
        // Si la position n'a pas changé (tolérance de 1cm), permettre le déplacement
        if ($originalX !== null && $originalY !== null) {
            $tolerance = 0.01;
            if (abs($posX - $originalX) < $tolerance && abs($posY - $originalY) < $tolerance) {
                return null;
            }
        }

        // Calculer les limites de la nouvelle plante
        $totalLength = $plantLength + $plantSpacing * 2;
        $totalWidth = $plantWidth + $plantSpacing * 2;
        $bounds = [
            'left' => $posX - $totalLength / 2,
            'right' => $posX + $totalLength / 2,
            'top' => $posY - $totalWidth / 2,
            'bottom' => $posY + $totalWidth / 2,
        ];

        // Récupérer toutes les plantes du jardin
        $existingPlants = $gardenPlantsRepository->findBy(['garden_id' => $garden->getId()]);
        $collisions = [];

        foreach ($existingPlants as $existingPlant) {
            // Exclure la plante en cours de déplacement
            if ($excludePlantId !== null && $existingPlant->getId() === $excludePlantId) {
                continue;
            }

            $existingPlantEntity = $existingPlant->getPlantId();
            // Utiliser les dimensions personnalisées si disponibles, sinon les valeurs par défaut
            $existingLength = $existingPlant->getLength() ?? ($existingPlant->getWidth() ?? ($existingPlantEntity->getWidth() ?? 1.0));
            $existingWidth = $existingPlant->getWidth() ?? ($existingPlantEntity->getWidth() ?? 1.0);
            $existingSpacing = $existingPlantEntity->getSpacing() ?? 2.0;
            $existingTotalLength = $existingLength + $existingSpacing * 2;
            $existingTotalWidth = $existingWidth + $existingSpacing * 2;

            $existingBounds = [
                'left' => $existingPlant->getPosX() - $existingTotalLength / 2,
                'right' => $existingPlant->getPosX() + $existingTotalLength / 2,
                'top' => $existingPlant->getPosY() - $existingTotalWidth / 2,
                'bottom' => $existingPlant->getPosY() + $existingTotalWidth / 2,
            ];

            // Vérifier si les rectangles se chevauchent
            if (
                !($bounds['right'] < $existingBounds['left'] ||
                    $bounds['left'] > $existingBounds['right'] ||
                    $bounds['bottom'] < $existingBounds['top'] ||
                    $bounds['top'] > $existingBounds['bottom'])
            ) {
                $collisions[] = $existingPlant;
            }
        }

        return !empty($collisions) ? $collisions : null;
    }

    #[Route('/api/garden/{gardenId}/plants/{plantId}', name: 'api_delete_garden_plant', methods: ['DELETE'])]
    public function deleteGardenPlant(
        int $gardenId,
        int $plantId,
        SecurityService $securityService,
        EntityManagerInterface $entityManager,
        GardenPlantsRepository $gardenPlantsRepository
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

    /**
     * Récupère ou crée une plante depuis l'ID Trefle en vérifiant api_id
     */
    private function getOrCreatePlantFromTrefleId(
        int $treflePlantId,
        EntityManagerInterface $entityManager,
        PlantsRepository $plantsRepository,
        PlantTypesRepository $plantTypesRepository
    ): ?Plants {
        try {
            error_log("=== DÉBUT getOrCreatePlantFromTrefleId pour ID: {$treflePlantId} ===");

            // Vérifier si la plante existe déjà avec cet api_id
            error_log("Étape 1: Vérification si la plante existe déjà avec api_id: {$treflePlantId}");
            $existingPlant = $plantsRepository->findOneBy(['api_id' => $treflePlantId]);
            if ($existingPlant) {
                error_log("✓ Plante trouvée en base, ID: {$existingPlant->getId()}");
                return $existingPlant;
            }
            error_log("✗ Plante non trouvée en base, récupération depuis Trefle...");

            // Si elle n'existe pas, récupérer les détails depuis Trefle et créer la plante
            $trefleToken = $_ENV['TREFL_TOKEN_API'] ?? getenv('TREFL_TOKEN_API') ?: 'usr-lr_9HLUbpqRGPrNP6yzhYzUtQyyevkMq8e6YuSyFCVA';
            $trefleUrl = "https://trefle.io/api/v1/plants/{$treflePlantId}?token={$trefleToken}";

            $ch = curl_init($trefleUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            // Désactiver la vérification SSL pour éviter les problèmes de certificat (développement local)
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                error_log("Erreur cURL lors de l'appel à Trefle: " . $curlError);
                return null;
            }

            if ($httpCode !== 200) {
                error_log("Erreur HTTP {$httpCode} lors de l'appel à Trefle pour l'ID {$treflePlantId}");
                return null;
            }

            if (!$response) {
                error_log("Réponse vide de l'API Trefle pour l'ID {$treflePlantId}");
                return null;
            }

            error_log("Étape 4: Décodage de la réponse JSON");
            $trefleData = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log("✗ ERREUR de décodage JSON: " . json_last_error_msg());
                error_log("  Réponse brute (premiers 500 caractères): " . substr($response, 0, 500));
                return null;
            }
            error_log("✓ JSON décodé avec succès");

            if (!isset($trefleData['data'])) {
                error_log("✗ ERREUR: Données manquantes dans la réponse Trefle");
                error_log("  Structure de la réponse: " . json_encode(array_keys($trefleData)));
                if (isset($trefleData['error'])) {
                    error_log("  Erreur Trefle: " . json_encode($trefleData['error']));
                }
                return null;
            }

            $treflePlant = $trefleData['data'];
            $plantNameFromTrefle = $treflePlant['common_name'] ?? $treflePlant['scientific_name'] ?? 'Inconnu';
            error_log("✓ Plante Trefle récupérée: {$plantNameFromTrefle}");

            // Déterminer le nom de la plante (priorité au nom commun, sinon nom scientifique)
            error_log("Étape 5: Extraction des données de la plante");
            $plantName = $treflePlant['common_name'] ?? $treflePlant['scientific_name'] ?? 'Plante inconnue';
            error_log("  - Nom: {$plantName}");
            error_log("  - Nom commun: " . ($treflePlant['common_name'] ?? 'null'));
            error_log("  - Nom scientifique: " . ($treflePlant['scientific_name'] ?? 'null'));

            if (empty($plantName) || $plantName === 'Plante inconnue') {
                error_log("✗ ERREUR: Nom de plante invalide");
                return null;
            }

            // Créer ou récupérer le type de plante (basé sur la famille/family) en utilisant la logique du PlantTypeController
            error_log("Étape 6: Création/récupération du type de plante");

            // Récupérer la famille (peut être un objet avec id et name, ou une chaîne)
            $familyRaw = $treflePlant['family'] ?? null;
            if (is_array($familyRaw)) {
                // Si c'est un tableau/objet, prendre le nom
                $familyName = $familyRaw['name'] ?? $familyRaw[0] ?? 'Autre';
                $familyId = $familyRaw['id'] ?? null;
            } else {
                $familyName = $familyRaw ?? 'Autre';
                $familyId = null;
            }

            // S'assurer que c'est une chaîne
            $familyName = (string) $familyName;

            // S'assurer que familyId est un entier ou null
            if ($familyId !== null) {
                $familyId = is_array($familyId) ? ($familyId['id'] ?? null) : (int) $familyId;
            }

            error_log("  - Famille (raw): " . json_encode($treflePlant['family'] ?? 'null'));
            error_log("  - Famille (traité): {$familyName}");
            error_log("  - Famille ID (api_id): " . ($familyId ?? 'null'));

            if (empty($familyName) || $familyName === 'Autre' || $familyName === 'null') {
                error_log("  ⚠ Famille invalide, utilisation de 'Autre'");
                $familyName = 'Autre';
            }

            $plantType = $this->getOrCreatePlantType($familyName, $familyId, $plantTypesRepository, $entityManager);

            if (!$plantType) {
                error_log("✗ ERREUR: Impossible de créer ou récupérer le type de plante");
                return null;
            }
            error_log("✓ Type de plante récupéré/créé, ID: {$plantType->getId()}, Nom: {$plantType->getName()}");

            // Créer la plante en utilisant la logique du PlantController
            error_log("Étape 7: Création de la plante en base de données");
            error_log("  - Nom: {$plantName}");
            error_log("  - api_id: {$treflePlantId}");
            error_log("  - type_id: {$plantType->getId()}");
            error_log("  - Valeurs par défaut: getTimePlant=90, width=0.3, height=0.3, spacing=0.3");

            $plant = $this->createPlantFromData(
                $plantName,
                $treflePlantId,
                $plantType->getId(),
                90.0, // getTimePlant par défaut
                1,  // width par défaut
                1,  // height par défaut
                2,  // spacing par défaut
                $plantsRepository,
                $plantTypesRepository,
                $entityManager
            );

            if (!$plant) {
                error_log("✗ ERREUR: Échec de la création de la plante");
                return null;
            }

            error_log("✓ Plante créée avec succès, ID: {$plant->getId()}");
            error_log("=== FIN getOrCreatePlantFromTrefleId - SUCCÈS ===");
            return $plant;
        } catch (\Exception $e) {
            error_log("✗✗✗ EXCEPTION dans getOrCreatePlantFromTrefleId ✗✗✗");
            error_log("Message: " . $e->getMessage());
            error_log("Fichier: " . $e->getFile() . " ligne " . $e->getLine());
            error_log("Stack trace: " . $e->getTraceAsString());
            error_log("=== FIN getOrCreatePlantFromTrefleId - ÉCHEC ===");
            return null;
        }
    }

    /**
     * Récupère ou crée un type de plante (logique réutilisée du PlantTypeController)
     */
    private function getOrCreatePlantType(
        string $name,
        ?int $apiId,
        PlantTypesRepository $plantTypesRepository,
        EntityManagerInterface $entityManager
    ): ?PlantTypes {
        error_log("  → getOrCreatePlantType: name={$name}, apiId=" . ($apiId ?? 'null'));

        // Vérifier si le type existe déjà par api_id si fourni
        if ($apiId) {
            error_log("    - Recherche par api_id: {$apiId}");
            $existingType = $plantTypesRepository->findOneBy(['api_id' => $apiId]);
            if ($existingType) {
                error_log("    ✓ Type trouvé par api_id, ID: {$existingType->getId()}");
                return $existingType;
            }
            error_log("    ✗ Type non trouvé par api_id");
        }

        // Vérifier si le type existe déjà par nom
        error_log("    - Recherche par nom: {$name}");
        $existingType = $plantTypesRepository->findOneBy(['name' => $name]);
        if ($existingType) {
            error_log("    ✓ Type trouvé par nom, ID: {$existingType->getId()}");
            return $existingType;
        }
        error_log("    ✗ Type non trouvé par nom");

        // Créer le nouveau type (même logique que PlantTypeController::createPlantType)
        error_log("    - Création d'un nouveau type");
        try {
            $plantType = (new PlantTypes())
                ->setName($name);

            if ($apiId) {
                $plantType->setApiId($apiId);
            }

            $entityManager->persist($plantType);
            $entityManager->flush();
            error_log("    ✓ Type créé avec succès, ID: {$plantType->getId()}");
            return $plantType;
        } catch (\Exception $e) {
            error_log("    ✗ ERREUR lors de la création du type: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Crée une plante (logique réutilisée du PlantController)
     */
    private function createPlantFromData(
        string $name,
        ?int $apiId,
        int $typeId,
        float $getTimePlant,
        float $width,
        float $height,
        float $spacing,
        PlantsRepository $plantsRepository,
        PlantTypesRepository $plantTypesRepository,
        EntityManagerInterface $entityManager
    ): ?Plants {
        error_log("  → createPlantFromData: name={$name}, apiId=" . ($apiId ?? 'null') . ", typeId={$typeId}");

        // Vérifier si la plante existe déjà par api_id si fourni
        if ($apiId) {
            error_log("    - Vérification si plante existe avec api_id: {$apiId}");
            $existingPlant = $plantsRepository->findOneBy(['api_id' => $apiId]);
            if ($existingPlant) {
                error_log("    ✓ Plante trouvée, ID: {$existingPlant->getId()}");
                return $existingPlant;
            }
            error_log("    ✗ Plante non trouvée");
        }

        error_log("    - Récupération du type de plante, ID: {$typeId}");
        $plantType = $plantTypesRepository->find($typeId);
        if (!$plantType) {
            error_log("    ✗ ERREUR: Type de plante introuvable avec l'ID: {$typeId}");
            return null;
        }
        error_log("    ✓ Type de plante trouvé: {$plantType->getName()}");

        // Créer la plante (même logique que PlantController::createPlant)
        error_log("    - Création de l'objet Plants");
        $plant = (new Plants())
            ->setName($name)
            ->setGetTimePlant($getTimePlant)
            ->setWidth($width)
            ->setHeight($height)
            ->setSpacing($spacing)
            ->setTypeId($plantType)
            ->setCreatedAt(new \DateTime());

        if ($apiId) {
            $plant->setApiId($apiId);
        }

        try {
            error_log("    - Persist de la plante");
            $entityManager->persist($plant);
            error_log("    - Flush vers la base de données");
            $entityManager->flush();
            error_log("    ✓ Plante persistée avec succès");
            return $plant;
        } catch (\Exception $e) {
            error_log("    ✗✗✗ ERREUR lors de la création de la plante en base ✗✗✗");
            error_log("    Message: " . $e->getMessage());
            error_log("    Fichier: " . $e->getFile() . " ligne " . $e->getLine());
            error_log("    Stack trace: " . $e->getTraceAsString());
            throw $e;
        }
    }
}
