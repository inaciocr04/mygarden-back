<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class UserService
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager
    ) {}

    /**
     * Valide un mot de passe selon les règles de sécurité
     * 
     * @param string $password
     * @return array|null Retourne ['error' => string] si invalide, null si valide
     */
    public function validatePassword(string $password): ?array
    {
        $passwordLength = strlen($password);

        if ($passwordLength < 8) {
            return [
                'error' => 'Le mot de passe doit contenir au moins 8 caractères'
            ];
        }

        if ($passwordLength > 128) {
            return [
                'error' => 'Le mot de passe ne doit pas dépasser 128 caractères'
            ];
        }

        if (!preg_match('/[A-Z]/', $password)) {
            return [
                'error' => 'Le mot de passe doit contenir au moins une majuscule'
            ];
        }

        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $password)) {
            return [
                'error' => 'Le mot de passe doit contenir au moins un caractère spécial (!@#$%^&*...)'
            ];
        }

        return null;
    }

    /**
     * Vérifie si un email ou pseudo est déjà utilisé
     * 
     * @param string $email
     * @param string $pseudo
     * @return User|null Retourne l'utilisateur existant si trouvé, null sinon
     */
    public function findExistingUser(string $email, string $pseudo): ?User
    {
        return $this->userRepository->findOneBy([
            'email' => $email,
            'pseudo' => $pseudo
        ]);
    }

    /**
     * Crée un nouvel utilisateur
     * 
     * @param string $email
     * @param string $pseudo
     * @param string $password
     * @param array $roles
     * @return User
     */
    public function createUser(string $email, string $pseudo, string $password, array $roles = ['ROLE_USER']): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $user->setRoles($roles);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /**
     * Valide et crée un utilisateur avec toutes les vérifications
     * 
     * @param string $email
     * @param string $pseudo
     * @param string $password
     * @param array $roles
     * @return array Retourne ['user' => User] en cas de succès, ['error' => string] en cas d'erreur
     */
    public function registerUser(string $email, string $pseudo, string $password, array $roles = ['ROLE_USER']): array
    {
        $passwordValidation = $this->validatePassword($password);
        if ($passwordValidation !== null) {
            return $passwordValidation;
        }

        $existingUser = $this->findExistingUser($email, $pseudo);
        if ($existingUser) {
            return [
                'error' => 'Cet email ou pseudo est déjà utilisé'
            ];
        }

        $user = $this->createUser($email, $pseudo, $password, $roles);

        return ['user' => $user];
    }

    /**
     * Met à jour le profil d'un utilisateur
     * 
     * @param User $user
     * @param string|null $email
     * @param string|null $pseudo
     * @param string|null $password
     * @return array Retourne ['user' => User] en cas de succès, ['error' => string] en cas d'erreur
     */
    public function updateProfile(User $user, ?string $email = null, ?string $pseudo = null, ?string $password = null): array
    {
        if ($email !== null && $email !== $user->getEmail()) {
            $existingUser = $this->userRepository->findOneBy(['email' => $email]);
            if ($existingUser && $existingUser->getId() !== $user->getId()) {
                return [
                    'error' => 'Cet email est déjà utilisé par un autre utilisateur'
                ];
            }
            $user->setEmail($email);
        }

        if ($pseudo !== null && $pseudo !== $user->getPseudo()) {
            $existingUser = $this->userRepository->findOneBy(['pseudo' => $pseudo]);
            if ($existingUser && $existingUser->getId() !== $user->getId()) {
                return [
                    'error' => 'Ce pseudo est déjà utilisé par un autre utilisateur'
                ];
            }
            $user->setPseudo($pseudo);
        }

        if ($password !== null && $password !== '') {
            $passwordValidation = $this->validatePassword($password);
            if ($passwordValidation !== null) {
                return $passwordValidation;
            }
            $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        }

        $this->entityManager->flush();

        return ['user' => $user];
    }
}
