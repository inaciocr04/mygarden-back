<?php

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Entity\User;
use App\Entity\Plants;
use App\Entity\PlantTypes;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $hasher;

    public function __construct(UserPasswordHasherInterface $hasher)
    {
        $this->hasher = $hasher;
    }

    public function load(ObjectManager $manager): void
    {
        $user = $this->createUser("user@mygarden.com", "password", ["ROLE_USER"], "user");
        $manager->persist($user);

        $admin = $this->createUser("admin@mygarden.com", "password", ["ROLE_ADMIN"], "admin");
        $manager->persist($admin);

        // for ($i = 0; $i < 5; $i++) {
        //     $plantType = $this->createPlantType("Plant Type " . $i);
        //     $manager->persist($plantType);

        //     for ($j = 0; $j < 10; $j++) {
        //         $plant = $this->createPlant("Plant " . $j, $plantType, rand(1, 10), rand(1, 10), rand(1, 10), rand(1, 10), new \DateTime(), new \DateTime());
        //         $manager->persist($plant);
        //     }
        // }

        foreach (STATUSES_PLANT as $statuses) {
            $statuses = $this->createStatusesPlant($statuses);
            $manager->persist($statuses);
        }


        $manager->flush();
    }

    public function createUser(String $email, String $password, array $roles, String $pseudo): User
    {
        $user = new User();
        $user->setPseudo($pseudo);
        $user->setEmail($email);
        $user->setRoles($roles);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        return $user;
    }

    public function createStatusesPlant(String $name): Statuses
    {
        $statuses = new Statuses();
        $statuses->setName($name);
        return $statuses;
    }

    const STATUSES_PLANT = [
        "Semé",
        "Planté",
        "Repiqué",
        "Bouturé",
        "Greffé",
        "Transplanté",
        "En pot",
        "Sous abri",
        "En croissance",
        "En dormance",
    ];

    // public function createPlantType(String $name): PlantTypes
    // {
    //     $plantType = new PlantTypes();
    //     $plantType->setName($name);
    //     return $plantType;
    // }

    // public function createPlant(String $name, PlantTypes $typeId, float $getTimePlant, float $width, float $height, float $spacing, \DateTime $createdAt, \DateTime $updatedAt): Plants
    // {
    //     $plant = new Plants();
    //     $plant->setName($name);
    //     $plant->setTypeId($typeId);
    //     $plant->setGetTimePlant($getTimePlant);
    //     $plant->setCreatedAt(new \DateTime());
    //     $plant->setUpdatedAt(new \DateTime());
    //     $plant->setWidth($width);
    //     $plant->setHeight($height);
    //     $plant->setSpacing($spacing);
    //     return $plant;
    // }
}
