# MyGarden - Backend API

API REST pour l'application MyGarden, construite avec Symfony 7.4.

## Prérequis

- PHP >= 8.2
- Composer
- MySQL / MariaDB
- Extensions PHP : ctype, iconv, curl

## Installation

1. **Cloner le projet et installer les dépendances**

```bash
cd mygarden-back
composer install
```

2. **Configurer l'environnement**

Copier le fichier `.env` en `.env.local` et configurer les variables :

```bash
cp .env .env.local
```

Modifier `.env.local` :

```env
# Base de données
DATABASE_URL="mysql://root:password@127.0.0.1:3306/my_garden?charset=utf8mb4"

# CORS (adapter selon l'URL du frontend)
CORS_ALLOW_ORIGIN=^http://localhost:3000$

# Token API Trefle (pour la recherche de plantes)
TREFL_TOKEN_API=votre_token_trefle
```

3. **Générer les clés JWT**

```bash
php bin/console lexik:jwt:generate-keypair
```

4. **Créer la base de données et exécuter les migrations**

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

5. **Charger les fixtures (données de test)**

```bash
php bin/console doctrine:fixtures:load
```

## Lancement

```bash
php -S 0.0.0.0:8000 -t public
```

Ou avec le script composer :

```bash
symfony serve
```

L'API est accessible sur `http://localhost:8000`

## Structure du projet

```
src/
├── Controller/          # Contrôleurs API
│   ├── AdminController.php      # Endpoints admin (CRUD complet)
│   ├── GardenController.php     # Gestion des jardins
│   ├── GardenPlantsController.php # Plantes dans les jardins
│   ├── PlantController.php      # Catalogue de plantes
│   ├── PlantTypeController.php  # Types de plantes
│   ├── StatusesController.php   # Statuts des plantes
│   └── UserController.php       # Authentification
├── Entity/              # Entités Doctrine
├── Repository/          # Repositories
└── Service/             # Services
    ├── SecurityService.php   # Auth et droits d'accès
    ├── PlantService.php      # Appel API Trefle (détail plante)
    ├── GardenPlantService.php # Calculs (récolte, dimensions, collisions)
    └── UserService.php       # Logique métier utilisateur
```

## Endpoints API

### Authentification

| Méthode | Endpoint | Description |
|---------|----------|-------------|
| POST | `/api/login` | Connexion (retourne JWT) |
| POST | `/api/register` | Inscription |

### Jardins

| Méthode | Endpoint | Description |
|---------|----------|-------------|
| GET | `/api/garden` | Liste des jardins de l'utilisateur |
| GET | `/api/garden/{id}` | Détails d'un jardin |
| POST | `/api/garden` | Créer un jardin |
| PUT / PATCH | `/api/garden/{id}` | Modifier un jardin (nom, dimensions, statut) |
| DELETE | `/api/garden/{id}` | Supprimer un jardin (et ses plantes) |

### Plantes dans un jardin

| Méthode | Endpoint | Description |
|---------|----------|-------------|
| GET | `/api/garden/{gardenId}/plants` | Plantes d'un jardin |
| POST | `/api/garden/{gardenId}/plants` | Ajouter une plante au jardin |
| PUT | `/api/garden/{gardenId}/plants/{plantId}` | Modifier une plante du jardin |
| DELETE | `/api/garden/{gardenId}/plants/{plantId}` | Retirer une plante du jardin |

### Admin (ROLE_ADMIN requis)

| Méthode | Endpoint | Description |
|---------|----------|-------------|
| GET | `/api/admin/dashboard` | Statistiques |
| GET/POST/PUT/DELETE | `/api/admin/users` | Gestion utilisateurs |
| GET/POST/PUT/DELETE | `/api/admin/gardens` | Gestion jardins |
| GET/PUT/DELETE | `/api/admin/plants` | Gestion plantes |
| GET/POST/PUT/DELETE | `/api/admin/plant-types` | Gestion types |
| GET/POST/PUT/DELETE | `/api/admin/statuses` | Gestion statuts |

## Rôles

- `ROLE_USER` : Utilisateur standard
- `ROLE_ADMIN` : Administrateur (accès au back-office)

## Technologies

- **Framework** : Symfony 7.4
- **ORM** : Doctrine
- **Authentification** : JWT (lexik/jwt-authentication-bundle)
- **CORS** : nelmio/cors-bundle
- **API externe** : Trefle.io (catalogue de plantes)

## Tests

Tests unitaires PHPUnit (entités, services) :

```bash
./vendor/bin/phpunit --configuration phpunit.dist.xml tests/
```

Ou après `composer install` :

```bash
php bin/phpunit tests/
```

- `tests/Entity/GardensTest.php` : getters/setters, fluent interface
- `tests/Service/GardenPlantServiceTest.php` : calcul date de récolte, dimensions, validation position
