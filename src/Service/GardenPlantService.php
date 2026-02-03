<?php

namespace App\Service;

use App\Entity\GardenPlants;
use App\Entity\Gardens;
use App\Entity\Plants;
use App\Repository\GardenPlantsRepository;

class GardenPlantService
{
    public function __construct(
        private GardenPlantsRepository $gardenPlantsRepository
    ) {}

    /**
     * Calcule la date de récolte attendue à partir de la date de plantation
     * 
     * @param \DateTime $plantedOn
     * @param float $getTimePlant Nombre de jours jusqu'à la récolte
     * @return \DateTime|null
     */
    public function calculateExpectedHarvest(\DateTime $plantedOn, float $getTimePlant): ?\DateTime
    {
        try {
            return (clone $plantedOn)->modify('+' . (int) $getTimePlant . ' days');
        } catch (\Exception $e) {
            error_log("Erreur lors du calcul de la date de récolte: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Calcule les dimensions finales d'une plante (avec valeurs par défaut si non fournies)
     * 
     * @param Plants $plant
     * @param float|null $customLength
     * @param float|null $customWidth
     * @param float|null $customSpacing
     * @param float|null $customHeight
     * @return array{length: float, width: float, spacing: float, height: float}
     */
    public function calculateFinalDimensions(
        Plants $plant,
        ?float $customLength = null,
        ?float $customWidth = null,
        ?float $customSpacing = null,
        ?float $customHeight = null
    ): array {
        $finalLength = $customLength ?? ($customWidth ?? ($plant->getWidth() ?? 1.0));
        $finalWidth = $customWidth ?? ($plant->getWidth() ?? 1.0);
        $finalSpacing = $customSpacing ?? ($plant->getSpacing() ?? 2.0);
        $finalHeight = $customHeight ?? ($plant->getHeight() ?? 1.0);

        return [
            'length' => $finalLength,
            'width' => $finalWidth,
            'spacing' => $finalSpacing,
            'height' => $finalHeight
        ];
    }

    /**
     * Vérifie si une position entre en collision avec d'autres plantes
     * 
     * @param Gardens $garden
     * @param float $posX
     * @param float $posY
     * @param float $plantLength
     * @param float $plantWidth
     * @param float $plantSpacing
     * @param int|null $excludePlantId ID de la plante à exclure (pour les mises à jour)
     * @param float|null $originalX Position X originale (pour détecter si la position n'a pas changé)
     * @param float|null $originalY Position Y originale
     * @return array|null Tableau des plantes en collision, ou null si pas de collision
     */
    public function checkCollision(
        Gardens $garden,
        float $posX,
        float $posY,
        float $plantLength,
        float $plantWidth,
        float $plantSpacing,
        ?int $excludePlantId = null,
        ?float $originalX = null,
        ?float $originalY = null
    ): ?array {
        if ($originalX !== null && $originalY !== null) {
            $tolerance = 0.01;
            if (abs($posX - $originalX) < $tolerance && abs($posY - $originalY) < $tolerance) {
                return null;
            }
        }

        $totalLength = $plantLength + $plantSpacing * 2;
        $totalWidth = $plantWidth + $plantSpacing * 2;
        $bounds = [
            'left' => $posX - $totalLength / 2,
            'right' => $posX + $totalLength / 2,
            'top' => $posY - $totalWidth / 2,
            'bottom' => $posY + $totalWidth / 2,
        ];

        $existingPlants = $this->gardenPlantsRepository->findBy(['garden_id' => $garden->getId()]);
        $collisions = [];

        foreach ($existingPlants as $existingPlant) {
            if ($excludePlantId !== null && $existingPlant->getId() === $excludePlantId) {
                continue;
            }

            $existingPlantEntity = $existingPlant->getPlantId();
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

    /**
     * Vérifie si une position est dans les limites du jardin
     * 
     * @param Gardens $garden
     * @param float $posX
     * @param float $posY
     * @param float $totalLength Longueur totale (plante + espacement)
     * @param float $totalWidth Largeur totale (plante + espacement)
     * @return array|null Retourne ['error' => string, 'message' => string] si hors limites, null si valide
     */
    public function validatePositionInGarden(
        Gardens $garden,
        float $posX,
        float $posY,
        float $totalLength,
        float $totalWidth
    ): ?array {
        $gardenWidth = $garden->getWidth();
        $gardenHeight = $garden->getHeight();

        $leftBound = $posX - $totalLength / 2;
        $rightBound = $posX + $totalLength / 2;
        $topBound = $posY - $totalWidth / 2;
        $bottomBound = $posY + $totalWidth / 2;

        if (
            $leftBound < 0 ||
            $rightBound > $gardenWidth ||
            $topBound < 0 ||
            $bottomBound > $gardenHeight
        ) {
            return [
                'error' => 'Position invalide',
                'message' => sprintf(
                    'La plante dépasse les limites du jardin (%.2fm × %.2fm). Position: (%.2f, %.2f), Taille totale: %.2fm × %.2fm',
                    $gardenWidth,
                    $gardenHeight,
                    $posX,
                    $posY,
                    $totalLength,
                    $totalWidth
                )
            ];
        }

        return null;
    }

    /**
     * Formate les informations de collision pour la réponse API
     * 
     * @param array $collisions
     * @return array
     */
    public function formatCollisionResponse(array $collisions): array
    {
        $collisionMessages = [];
        $conflictingPlantsInfo = [];

        foreach ($collisions as $collision) {
            $collisionPlantName = $collision->getPlantId() ? $collision->getPlantId()->getName() : 'une plante';
            $collisionPlant = $collision->getPlantId();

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

        return [
            'error' => 'Collision détectée',
            'message' => $message,
            'conflicting_plants' => $conflictingPlantsInfo
        ];
    }
}
