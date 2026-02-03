<?php

namespace App\Service;

use App\Entity\Plants;
use App\Entity\PlantTypes;
use App\Repository\PlantsRepository;
use App\Repository\PlantTypesRepository;
use Doctrine\ORM\EntityManagerInterface;

class PlantService
{
    public function __construct(
        private PlantsRepository $plantsRepository,
        private PlantTypesRepository $plantTypesRepository,
        private EntityManagerInterface $entityManager
    ) {}

    /**
     * Récupère ou crée une plante depuis l'ID Trefle
     * 
     * @param int $treflePlantId
     * @return Plants|null
     */
    public function getOrCreatePlantFromTrefleId(int $treflePlantId): ?Plants
    {
        try {
            $existingPlant = $this->plantsRepository->findOneBy(['api_id' => $treflePlantId]);
            if ($existingPlant) {
                return $existingPlant;
            }

            $trefleData = $this->fetchPlantFromTrefle($treflePlantId);
            if (!$trefleData) {
                return null;
            }

            return $this->createPlantFromTrefleData($trefleData, $treflePlantId);
        } catch (\Exception $e) {
            error_log("Exception dans PlantService::getOrCreatePlantFromTrefleId: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère les données d'une plante depuis l'API Trefle
     * 
     * @param int $treflePlantId
     * @return array|null
     */
    private function fetchPlantFromTrefle(int $treflePlantId): ?array
    {
        $trefleToken = $_ENV['TREFL_TOKEN_API'] ?? getenv('TREFL_TOKEN_API');
        if (!$trefleToken) {
            error_log("Token Trefle non configuré");
            return null;
        }

        $trefleUrl = "https://trefle.io/api/v1/plants/{$treflePlantId}?token={$trefleToken}";

        $ch = curl_init($trefleUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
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

        $trefleData = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Erreur de décodage JSON: " . json_last_error_msg());
            return null;
        }

        if (!isset($trefleData['data'])) {
            error_log("Données manquantes dans la réponse Trefle");
            return null;
        }

        return $trefleData['data'];
    }

    /**
     * Crée une plante depuis les données Trefle
     * 
     * @param array $trefleData
     * @param int $treflePlantId
     * @return Plants|null
     */
    private function createPlantFromTrefleData(array $trefleData, int $treflePlantId): ?Plants
    {
        $plantName = $trefleData['common_name'] ?? $trefleData['scientific_name'] ?? 'Plante inconnue';

        if (empty($plantName) || $plantName === 'Plante inconnue') {
            error_log("Nom de plante invalide depuis Trefle");
            return null;
        }

        $familyRaw = $trefleData['family'] ?? null;
        $familyName = $this->extractFamilyName($familyRaw);
        $familyId = $this->extractFamilyId($familyRaw);

        $plantType = $this->getOrCreatePlantType($familyName, $familyId);
        if (!$plantType) {
            error_log("Impossible de créer ou récupérer le type de plante");
            return null;
        }

        return $this->createPlant(
            $plantName,
            $treflePlantId,
            $plantType->getId(),
            90.0, // getTimePlant par défaut
            1.0,  // width par défaut
            1.0,  // height par défaut
            2.0   // spacing par défaut
        );
    }

    /**
     * Extrait le nom de la famille depuis les données Trefle
     * 
     * @param mixed $familyRaw
     * @return string
     */
    private function extractFamilyName($familyRaw): string
    {
        if (is_array($familyRaw)) {
            return $familyRaw['name'] ?? $familyRaw[0] ?? 'Autre';
        }
        return $familyRaw ?? 'Autre';
    }

    /**
     * Extrait l'ID de la famille depuis les données Trefle
     * 
     * @param mixed $familyRaw
     * @return int|null
     */
    private function extractFamilyId($familyRaw): ?int
    {
        if (is_array($familyRaw)) {
            $id = $familyRaw['id'] ?? null;
            if ($id !== null) {
                return is_array($id) ? ($id['id'] ?? null) : (int) $id;
            }
        }
        return null;
    }

    /**
     * Récupère ou crée un type de plante
     * 
     * @param string $name
     * @param int|null $apiId
     * @return PlantTypes|null
     */
    public function getOrCreatePlantType(string $name, ?int $apiId = null): ?PlantTypes
    {
        if ($apiId) {
            $existingType = $this->plantTypesRepository->findOneBy(['api_id' => $apiId]);
            if ($existingType) {
                return $existingType;
            }
        }

        $existingType = $this->plantTypesRepository->findOneBy(['name' => $name]);
        if ($existingType) {
            return $existingType;
        }

        try {
            $plantType = (new PlantTypes())
                ->setName($name);

            if ($apiId) {
                $plantType->setApiId($apiId);
            }

            $this->entityManager->persist($plantType);
            $this->entityManager->flush();

            return $plantType;
        } catch (\Exception $e) {
            error_log("Erreur lors de la création du type de plante: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Crée une plante en base de données
     * 
     * @param string $name
     * @param int|null $apiId
     * @param int $typeId
     * @param float $getTimePlant
     * @param float $width
     * @param float $height
     * @param float $spacing
     * @return Plants|null
     */
    public function createPlant(
        string $name,
        ?int $apiId,
        int $typeId,
        float $getTimePlant,
        float $width,
        float $height,
        float $spacing
    ): ?Plants {
        if ($apiId) {
            $existingPlant = $this->plantsRepository->findOneBy(['api_id' => $apiId]);
            if ($existingPlant) {
                return $existingPlant;
            }
        }

        $plantType = $this->plantTypesRepository->find($typeId);
        if (!$plantType) {
            error_log("Type de plante introuvable avec l'ID: {$typeId}");
            return null;
        }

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
            $this->entityManager->persist($plant);
            $this->entityManager->flush();
            return $plant;
        } catch (\Exception $e) {
            error_log("Erreur lors de la création de la plante: " . $e->getMessage());
            return null;
        }
    }
}
