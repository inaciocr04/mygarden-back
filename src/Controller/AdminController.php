<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Gardens;
use App\Entity\Plants;
use App\Entity\PlantTypes;
use App\Entity\Statuses;
use App\Repository\UserRepository;
use App\Repository\GardensRepository;
use App\Repository\GardenPlantsRepository;
use App\Repository\PlantsRepository;
use App\Repository\PlantTypesRepository;
use App\Repository\StatusesRepository;
use App\Service\SecurityService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin')]
final class AdminController extends AbstractController
{
    public function __construct(
        private SecurityService $securityService,
        private EntityManagerInterface $entityManager
    ) {
    }

    // ==================== DASHBOARD ====================

    #[Route('/dashboard', name: 'admin_dashboard', methods: ['GET'])]
    public function dashboard(
        UserRepository $userRepository,
        GardensRepository $gardensRepository,
        PlantsRepository $plantsRepository,
        PlantTypesRepository $plantTypesRepository
    ): JsonResponse {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        return $this->json([
            'stats' => [
                'users' => $userRepository->count([]),
                'gardens' => $gardensRepository->count([]),
                'plants' => $plantsRepository->count([]),
                'plant_types' => $plantTypesRepository->count([]),
            ]
        ], Response::HTTP_OK);
    }

    // ==================== USERS ====================

    #[Route('/users', name: 'admin_users_list', methods: ['GET'])]
    public function listUsers(UserRepository $userRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $users = $userRepository->findAll();
        return $this->json(
            ['users' => $users],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/users/{id}', name: 'admin_users_show', methods: ['GET'])]
    public function showUser(int $id, UserRepository $userRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $user = $userRepository->find($id);
        if (!$user) {
            return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(
            ['user' => $user],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/users', name: 'admin_users_create', methods: ['POST'])]
    public function createUser(
        Request $request,
        UserPasswordHasherInterface $passwordHasher
    ): JsonResponse {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $email = $data['email'] ?? null;
        $pseudo = $data['pseudo'] ?? null;
        $password = $data['password'] ?? null;
        $roles = $data['roles'] ?? ['ROLE_USER'];

        if (!$email || !$pseudo || !$password) {
            return $this->json(
                ['error' => 'Les champs email, pseudo et password sont requis'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        if ($existingUser) {
            return $this->json(['error' => 'Cet email est déjà utilisé'], Response::HTTP_BAD_REQUEST);
        }

        $user = new User();
        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setPassword($passwordHasher->hashPassword($user, $password));
        $user->setRoles($roles);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $this->json(
            ['user' => $user, 'message' => 'Utilisateur créé avec succès'],
            Response::HTTP_CREATED,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/users/{id}', name: 'admin_users_update', methods: ['PUT', 'PATCH'])]
    public function updateUser(
        int $id,
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher
    ): JsonResponse {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $user = $userRepository->find($id);
        if (!$user) {
            return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        if (isset($data['email'])) {
            $existingUser = $userRepository->findOneBy(['email' => $data['email']]);
            if ($existingUser && $existingUser->getId() !== $user->getId()) {
                return $this->json(['error' => 'Cet email est déjà utilisé'], Response::HTTP_BAD_REQUEST);
            }
            $user->setEmail($data['email']);
        }

        if (isset($data['pseudo'])) {
            $user->setPseudo($data['pseudo']);
        }

        if (isset($data['password']) && !empty($data['password'])) {
            $user->setPassword($passwordHasher->hashPassword($user, $data['password']));
        }

        if (isset($data['roles'])) {
            $user->setRoles($data['roles']);
        }

        $this->entityManager->flush();

        return $this->json(
            ['user' => $user, 'message' => 'Utilisateur mis à jour avec succès'],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/users/{id}', name: 'admin_users_delete', methods: ['DELETE'])]
    public function deleteUser(int $id, UserRepository $userRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $user = $userRepository->find($id);
        if (!$user) {
            return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_NOT_FOUND);
        }

        // Empêcher la suppression de son propre compte
        if ($user->getId() === $admin->getId()) {
            return $this->json(
                ['error' => 'Vous ne pouvez pas supprimer votre propre compte'],
                Response::HTTP_FORBIDDEN
            );
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();

        return $this->json(['message' => 'Utilisateur supprimé avec succès'], Response::HTTP_OK);
    }

    // ==================== GARDENS ====================

    #[Route('/gardens', name: 'admin_gardens_list', methods: ['GET'])]
    public function listGardens(GardensRepository $gardensRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $gardens = $gardensRepository->findAll();
        return $this->json(
            ['gardens' => $gardens],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/gardens', name: 'admin_gardens_create', methods: ['POST'])]
    public function createGarden(
        Request $request,
        UserRepository $userRepository
    ): JsonResponse {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $name = $data['name'] ?? null;
        $userId = $data['user_id'] ?? null;

        if (!$name || !$userId) {
            return $this->json(
                ['error' => 'Les champs name et user_id sont requis'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $user = $userRepository->find($userId);
        if (!$user) {
            return $this->json(['error' => 'Utilisateur introuvable'], Response::HTTP_NOT_FOUND);
        }

        $garden = new Gardens();
        $garden->setName($name);
        $garden->setUserId($user);
        $garden->setWidth($data['width'] ?? 10);
        $garden->setHeight($data['height'] ?? 10);
        $garden->setStatus($data['status'] ?? true);
        $garden->setIsDefault($data['is_default'] ?? false);
        $garden->setCreatedAt(new \DateTime());
        $garden->setUpdatedAt(new \DateTime());

        $this->entityManager->persist($garden);
        $this->entityManager->flush();

        return $this->json(
            ['garden' => $garden, 'message' => 'Jardin créé avec succès'],
            Response::HTTP_CREATED,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/gardens/{id}', name: 'admin_gardens_show', methods: ['GET'])]
    public function showGarden(
        int $id,
        GardensRepository $gardensRepository,
        GardenPlantsRepository $gardenPlantsRepository
    ): JsonResponse {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $garden = $gardensRepository->find($id);
        if (!$garden) {
            return $this->json(['error' => 'Jardin introuvable'], Response::HTTP_NOT_FOUND);
        }

        // Récupérer les plantes du jardin
        $gardenPlants = $gardenPlantsRepository->findBy(['garden_id' => $garden]);

        return $this->json(
            [
                'garden' => $garden,
                'plants' => $gardenPlants
            ],
            Response::HTTP_OK,
            [],
            ['groups' => ['admin', 'garden_plant', 'plant']]
        );
    }

    #[Route('/gardens/{id}/plants', name: 'admin_gardens_add_plant', methods: ['POST'])]
    public function addPlantToGarden(
        int $id,
        Request $request,
        GardensRepository $gardensRepository,
        PlantsRepository $plantsRepository,
        StatusesRepository $statusesRepository,
        PlantTypesRepository $plantTypesRepository
    ): JsonResponse {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $garden = $gardensRepository->find($id);
        if (!$garden) {
            return $this->json(['error' => 'Jardin introuvable'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $required = ['pos_x', 'pos_y', 'planted_on', 'status_id', 'trefle_plant_id'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === null || $data[$field] === '') {
                return $this->json(['error' => "Champ requis manquant: $field"], Response::HTTP_BAD_REQUEST);
            }
        }

        // Récupérer ou créer la plante depuis Trefle
        $treflePlantId = (int) $data['trefle_plant_id'];
        $plant = $plantsRepository->findOneBy(['api_id' => $treflePlantId]);
        
        if (!$plant) {
            // Créer la plante depuis Trefle
            $trefleToken = $_ENV['TREFL_TOKEN_API'] ?? getenv('TREFL_TOKEN_API');
            $trefleUrl = "https://trefle.io/api/v1/plants/{$treflePlantId}?token={$trefleToken}";

            try {
                $ch = curl_init($trefleUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                $trefleResponse = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                
                if ($trefleResponse === false || $httpCode !== 200) {
                    return $this->json(['error' => 'Erreur lors de la récupération depuis Trefle (HTTP ' . $httpCode . ')'], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
                $trefleData = json_decode($trefleResponse, true);
                $plantData = $trefleData['data'] ?? null;
                if (!$plantData) {
                    return $this->json(['error' => 'Plante non trouvée sur Trefle'], Response::HTTP_NOT_FOUND);
                }

                // Trouver ou créer le type de plante basé sur la famille
                $familyName = $plantData['family'] ?? 'Inconnue';
                $plantType = $plantTypesRepository->findOneBy(['name' => $familyName]);
                if (!$plantType) {
                    $plantType = new \App\Entity\PlantTypes();
                    $plantType->setName($familyName);
                    $this->entityManager->persist($plantType);
                }

                $plant = new \App\Entity\Plants();
                $plant->setApiId($treflePlantId);
                $plant->setName($plantData['common_name'] ?? $plantData['scientific_name'] ?? 'Plante inconnue');
                $plant->setTypeId($plantType);
                $plant->setWidth($data['width'] ?? 1.0);
                $plant->setHeight($data['height'] ?? 1.0);
                $plant->setSpacing($data['spacing'] ?? 0.5);
                $plant->setGetTimePlant(90);
                $plant->setCreatedAt(new \DateTime());
                $plant->setUpdatedAt(new \DateTime());
                $this->entityManager->persist($plant);
                $this->entityManager->flush();
            } catch (\Exception $e) {
                return $this->json(['error' => 'Erreur Trefle: ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        $status = $statusesRepository->find($data['status_id']);
        if (!$status) {
            return $this->json(['error' => 'Statut introuvable'], Response::HTTP_NOT_FOUND);
        }

        $plantedOn = \DateTime::createFromFormat('Y-m-d', $data['planted_on']);
        if (!$plantedOn) {
            return $this->json(['error' => 'Format planted_on invalide (attendu: Y-m-d)'], Response::HTTP_BAD_REQUEST);
        }

        $expectedHarvest = (clone $plantedOn)->modify('+' . ($plant->getGetTimePlant() ?? 90) . ' days');

        $gardenPlant = new \App\Entity\GardenPlants();
        $gardenPlant->setGardenId($garden);
        $gardenPlant->setPlantId($plant);
        $gardenPlant->setStatusId($status);
        $gardenPlant->setPosX((float) $data['pos_x']);
        $gardenPlant->setPosY((float) $data['pos_y']);
        $gardenPlant->setLength($data['length'] ?? 1.0);
        $gardenPlant->setWidth($data['width'] ?? 1.0);
        $gardenPlant->setSpacing($data['spacing'] ?? 0.5);
        $gardenPlant->setHeight($data['height'] ?? 1.0);
        $gardenPlant->setPlantedOn($plantedOn);
        $gardenPlant->setExpectedHarvest($expectedHarvest);
        $gardenPlant->setNotes($data['notes'] ?? null);
        $gardenPlant->setCreatedAt(new \DateTime());
        $gardenPlant->setUpdatedAt(new \DateTime());

        $this->entityManager->persist($gardenPlant);
        $this->entityManager->flush();

        return $this->json(
            ['message' => 'Plante ajoutée au jardin avec succès', 'garden_plant' => $gardenPlant],
            Response::HTTP_CREATED,
            [],
            ['groups' => ['admin', 'garden_plant', 'plant']]
        );
    }

    #[Route('/gardens/{id}', name: 'admin_gardens_update', methods: ['PUT', 'PATCH'])]
    public function updateGarden(
        int $id,
        Request $request,
        GardensRepository $gardensRepository,
        UserRepository $userRepository
    ): JsonResponse {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $garden = $gardensRepository->find($id);
        if (!$garden) {
            return $this->json(['error' => 'Jardin introuvable'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        if (isset($data['name'])) {
            $garden->setName($data['name']);
        }
        if (isset($data['width'])) {
            $garden->setWidth($data['width']);
        }
        if (isset($data['height'])) {
            $garden->setHeight($data['height']);
        }
        if (isset($data['status'])) {
            $garden->setStatus($data['status']);
        }
        if (isset($data['is_default'])) {
            $garden->setIsDefault($data['is_default']);
        }
        if (isset($data['user_id'])) {
            $user = $userRepository->find($data['user_id']);
            if ($user) {
                $garden->setUserId($user);
            }
        }

        $garden->setUpdatedAt(new \DateTime());
        $this->entityManager->flush();

        return $this->json(
            ['garden' => $garden, 'message' => 'Jardin mis à jour avec succès'],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/gardens/{id}', name: 'admin_gardens_delete', methods: ['DELETE'])]
    public function deleteGarden(int $id, GardensRepository $gardensRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $garden = $gardensRepository->find($id);
        if (!$garden) {
            return $this->json(['error' => 'Jardin introuvable'], Response::HTTP_NOT_FOUND);
        }

        $this->entityManager->remove($garden);
        $this->entityManager->flush();

        return $this->json(['message' => 'Jardin supprimé avec succès'], Response::HTTP_OK);
    }

    // ==================== PLANTS ====================

    #[Route('/plants', name: 'admin_plants_list', methods: ['GET'])]
    public function listPlants(PlantsRepository $plantsRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $plants = $plantsRepository->findAll();
        return $this->json(
            ['plants' => $plants],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/plants/{id}', name: 'admin_plants_show', methods: ['GET'])]
    public function showPlant(int $id, PlantsRepository $plantsRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $plant = $plantsRepository->find($id);
        if (!$plant) {
            return $this->json(['error' => 'Plante introuvable'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(
            ['plant' => $plant],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/plants', name: 'admin_plants_create', methods: ['POST'])]
    public function createPlant(
        Request $request,
        PlantTypesRepository $plantTypesRepository
    ): JsonResponse {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $name = $data['name'] ?? null;
        if (!$name) {
            return $this->json(['error' => 'Le champ name est requis'], Response::HTTP_BAD_REQUEST);
        }

        $plant = new Plants();
        $plant->setName($name);
        $plant->setWidth($data['width'] ?? 1);
        $plant->setHeight($data['height'] ?? 1);
        $plant->setSpacing($data['spacing'] ?? 0.5);

        if (isset($data['type_id'])) {
            $type = $plantTypesRepository->find($data['type_id']);
            if ($type) {
                $plant->setTypeId($type);
            }
        }

        if (isset($data['get_time_plant'])) {
            $plant->setGetTimePlant($data['get_time_plant']);
        }

        if (isset($data['api_id'])) {
            $plant->setApiId($data['api_id']);
        }

        $plant->setCreatedAt(new \DateTime());
        $plant->setUpdatedAt(new \DateTime());

        $this->entityManager->persist($plant);
        $this->entityManager->flush();

        return $this->json(
            ['plant' => $plant, 'message' => 'Plante créée avec succès'],
            Response::HTTP_CREATED,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/plants/{id}', name: 'admin_plants_update', methods: ['PUT', 'PATCH'])]
    public function updatePlant(
        int $id,
        Request $request,
        PlantsRepository $plantsRepository,
        PlantTypesRepository $plantTypesRepository
    ): JsonResponse {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $plant = $plantsRepository->find($id);
        if (!$plant) {
            return $this->json(['error' => 'Plante introuvable'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        if (isset($data['name'])) {
            $plant->setName($data['name']);
        }
        if (isset($data['width'])) {
            $plant->setWidth($data['width']);
        }
        if (isset($data['height'])) {
            $plant->setHeight($data['height']);
        }
        if (isset($data['spacing'])) {
            $plant->setSpacing($data['spacing']);
        }
        if (isset($data['get_time_plant'])) {
            $plant->setGetTimePlant($data['get_time_plant']);
        }
        if (isset($data['type_id'])) {
            $type = $plantTypesRepository->find($data['type_id']);
            if ($type) {
                $plant->setTypeId($type);
            }
        }
        if (isset($data['api_id'])) {
            $plant->setApiId($data['api_id']);
        }

        $plant->setUpdatedAt(new \DateTime());
        $this->entityManager->flush();

        return $this->json(
            ['plant' => $plant, 'message' => 'Plante mise à jour avec succès'],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/plants/{id}', name: 'admin_plants_delete', methods: ['DELETE'])]
    public function deletePlant(int $id, PlantsRepository $plantsRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $plant = $plantsRepository->find($id);
        if (!$plant) {
            return $this->json(['error' => 'Plante introuvable'], Response::HTTP_NOT_FOUND);
        }

        $this->entityManager->remove($plant);
        $this->entityManager->flush();

        return $this->json(['message' => 'Plante supprimée avec succès'], Response::HTTP_OK);
    }

    // ==================== PLANT TYPES ====================

    #[Route('/plant-types', name: 'admin_plant_types_list', methods: ['GET'])]
    public function listPlantTypes(PlantTypesRepository $plantTypesRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $types = $plantTypesRepository->findAll();
        return $this->json(
            ['plant_types' => $types],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/plant-types/{id}', name: 'admin_plant_types_show', methods: ['GET'])]
    public function showPlantType(int $id, PlantTypesRepository $plantTypesRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $type = $plantTypesRepository->find($id);
        if (!$type) {
            return $this->json(['error' => 'Type de plante introuvable'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(
            ['plant_type' => $type],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/plant-types', name: 'admin_plant_types_create', methods: ['POST'])]
    public function createPlantType(Request $request): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $name = $data['name'] ?? null;
        if (!$name) {
            return $this->json(['error' => 'Le champ name est requis'], Response::HTTP_BAD_REQUEST);
        }

        $type = new PlantTypes();
        $type->setName($name);

        if (isset($data['api_id'])) {
            $type->setApiId($data['api_id']);
        }

        $this->entityManager->persist($type);
        $this->entityManager->flush();

        return $this->json(
            ['plant_type' => $type, 'message' => 'Type de plante créé avec succès'],
            Response::HTTP_CREATED,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/plant-types/{id}', name: 'admin_plant_types_update', methods: ['PUT', 'PATCH'])]
    public function updatePlantType(
        int $id,
        Request $request,
        PlantTypesRepository $plantTypesRepository
    ): JsonResponse {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $type = $plantTypesRepository->find($id);
        if (!$type) {
            return $this->json(['error' => 'Type de plante introuvable'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        if (isset($data['name'])) {
            $type->setName($data['name']);
        }
        if (isset($data['api_id'])) {
            $type->setApiId($data['api_id']);
        }

        $this->entityManager->flush();

        return $this->json(
            ['plant_type' => $type, 'message' => 'Type de plante mis à jour avec succès'],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/plant-types/{id}', name: 'admin_plant_types_delete', methods: ['DELETE'])]
    public function deletePlantType(int $id, PlantTypesRepository $plantTypesRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $type = $plantTypesRepository->find($id);
        if (!$type) {
            return $this->json(['error' => 'Type de plante introuvable'], Response::HTTP_NOT_FOUND);
        }

        $this->entityManager->remove($type);
        $this->entityManager->flush();

        return $this->json(['message' => 'Type de plante supprimé avec succès'], Response::HTTP_OK);
    }

    // ==================== STATUSES ====================

    #[Route('/statuses', name: 'admin_statuses_list', methods: ['GET'])]
    public function listStatuses(StatusesRepository $statusesRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $statuses = $statusesRepository->findAll();
        return $this->json(
            ['statuses' => $statuses],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/statuses/{id}', name: 'admin_statuses_show', methods: ['GET'])]
    public function showStatus(int $id, StatusesRepository $statusesRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $status = $statusesRepository->find($id);
        if (!$status) {
            return $this->json(['error' => 'Statut introuvable'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(
            ['status' => $status],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/statuses', name: 'admin_statuses_create', methods: ['POST'])]
    public function createStatus(Request $request): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        $name = $data['name'] ?? null;
        if (!$name) {
            return $this->json(['error' => 'Le champ name est requis'], Response::HTTP_BAD_REQUEST);
        }

        $status = new Statuses();
        $status->setName($name);

        $this->entityManager->persist($status);
        $this->entityManager->flush();

        return $this->json(
            ['status' => $status, 'message' => 'Statut créé avec succès'],
            Response::HTTP_CREATED,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/statuses/{id}', name: 'admin_statuses_update', methods: ['PUT', 'PATCH'])]
    public function updateStatus(
        int $id,
        Request $request,
        StatusesRepository $statusesRepository
    ): JsonResponse {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $status = $statusesRepository->find($id);
        if (!$status) {
            return $this->json(['error' => 'Statut introuvable'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!$data) {
            return $this->json(['error' => 'Données JSON invalides'], Response::HTTP_BAD_REQUEST);
        }

        if (isset($data['name'])) {
            $status->setName($data['name']);
        }

        $this->entityManager->flush();

        return $this->json(
            ['status' => $status, 'message' => 'Statut mis à jour avec succès'],
            Response::HTTP_OK,
            [],
            ['groups' => 'admin']
        );
    }

    #[Route('/statuses/{id}', name: 'admin_statuses_delete', methods: ['DELETE'])]
    public function deleteStatus(int $id, StatusesRepository $statusesRepository): JsonResponse
    {
        $admin = $this->securityService->requireAdmin();
        if ($admin instanceof JsonResponse) {
            return $admin;
        }

        $status = $statusesRepository->find($id);
        if (!$status) {
            return $this->json(['error' => 'Statut introuvable'], Response::HTTP_NOT_FOUND);
        }

        $this->entityManager->remove($status);
        $this->entityManager->flush();

        return $this->json(['message' => 'Statut supprimé avec succès'], Response::HTTP_OK);
    }
}
