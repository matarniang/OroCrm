<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;
use Oro\Bundle\UserBundle\Entity\User;
use Oro\Bundle\UserBundle\Entity\UserManager;
use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\OAuth2ServerBundle\Entity\AccessToken;
use Oro\Bundle\OAuth2ServerBundle\Entity\RefreshToken;
use Oro\Bundle\OAuth2ServerBundle\Security\OAuth2TokenAuthenticator;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Controller pour l'authentification mobile
 */
class MobileAuthController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private UserManager $userManager;
    private UserPasswordHasherInterface $passwordHasher;
    private ValidatorInterface $validator;

    public function __construct(
        EntityManagerInterface $entityManager,
        UserManager $userManager,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator
    ) {
        $this->entityManager = $entityManager;
        $this->userManager = $userManager;
        $this->passwordHasher = $passwordHasher;
        $this->validator = $validator;
    }

    /**
     * Endpoint d'inscription pour les utilisateurs mobiles
     * 
     * @Route("/api/mobile/register", name="mobile_register", methods={"POST"})
     */
    public function register(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (!$data) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Données JSON invalides'
                ], 400);
            }

            // Validation des données d'entrée
            $constraints = new Assert\Collection([
                'username' => [
                    new Assert\NotBlank(['message' => 'Le nom d\'utilisateur est requis']),
                    new Assert\Length(['min' => 3, 'max' => 50, 'minMessage' => 'Le nom d\'utilisateur doit contenir au moins 3 caractères'])
                ],
                'email' => [
                    new Assert\NotBlank(['message' => 'L\'email est requis']),
                    new Assert\Email(['message' => 'L\'email n\'est pas valide'])
                ],
                'password' => [
                    new Assert\NotBlank(['message' => 'Le mot de passe est requis']),
                    new Assert\Length(['min' => 6, 'minMessage' => 'Le mot de passe doit contenir au moins 6 caractères'])
                ],
                'firstName' => [
                    new Assert\NotBlank(['message' => 'Le prénom est requis']),
                    new Assert\Length(['min' => 2, 'max' => 50])
                ],
                'lastName' => [
                    new Assert\NotBlank(['message' => 'Le nom est requis']),
                    new Assert\Length(['min' => 2, 'max' => 50])
                ]
            ]);

            $violations = $this->validator->validate($data, $constraints);
            
            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[] = $violation->getMessage();
                }
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Erreurs de validation',
                    'errors' => $errors
                ], 400);
            }

            // Vérifier si l'utilisateur existe déjà
            $existingUser = $this->userManager->findUserByEmail($data['email']);
            if ($existingUser) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Un utilisateur avec cet email existe déjà'
                ], 409);
            }

            $existingUserByUsername = $this->userManager->findUserByUsername($data['username']);
            if ($existingUserByUsername) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Ce nom d\'utilisateur est déjà utilisé'
                ], 409);
            }

            // Créer le nouvel utilisateur
            $user = $this->userManager->createUser();
            $user->setUsername($data['username']);
            $user->setEmail($data['email']);
            $user->setFirstName($data['firstName']);
            $user->setLastName($data['lastName']);
            $user->setPlainPassword($data['password']);
            $user->setEnabled(true);
            $user->setSalt('');

            // Hasher le mot de passe
            $hashedPassword = $this->passwordHasher->hashPassword($user, $data['password']);
            $user->setPassword($hashedPassword);

            // Sauvegarder l'utilisateur
            $this->userManager->updateUser($user);

            return new JsonResponse([
                'success' => true,
                'message' => 'Utilisateur créé avec succès',
                'user' => [
                    'id' => $user->getId(),
                    'username' => $user->getUsername(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName()
                ]
            ], 201);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la création de l\'utilisateur: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Endpoint de connexion pour les utilisateurs mobiles
     * 
     * @Route("/api/mobile/login", name="mobile_login", methods={"POST"})
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (!$data) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Données JSON invalides'
                ], 400);
            }

            // Validation des données d'entrée
            $constraints = new Assert\Collection([
                'username' => [
                    new Assert\NotBlank(['message' => 'Le nom d\'utilisateur ou email est requis'])
                ],
                'password' => [
                    new Assert\NotBlank(['message' => 'Le mot de passe est requis'])
                ]
            ]);

            $violations = $this->validator->validate($data, $constraints);
            
            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[] = $violation->getMessage();
                }
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Erreurs de validation',
                    'errors' => $errors
                ], 400);
            }

            // Trouver l'utilisateur par username ou email
            $user = $this->userManager->findUserByUsername($data['username']);
            if (!$user) {
                $user = $this->userManager->findUserByEmail($data['username']);
            }

            if (!$user) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Identifiants invalides'
                ], 401);
            }

            // Vérifier le mot de passe
            if (!$this->passwordHasher->isPasswordValid($user, $data['password'])) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Identifiants invalides'
                ], 401);
            }

            // Vérifier si l'utilisateur est activé
            if (!$user->isEnabled()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Compte utilisateur désactivé'
                ], 401);
            }

            // Créer un client OAuth2 pour l'application mobile
            $client = $this->getOrCreateMobileClient();

            // Générer les tokens OAuth2
            $accessToken = $this->generateAccessToken($user, $client);
            $refreshToken = $this->generateRefreshToken($user, $client);

            return new JsonResponse([
                'success' => true,
                'message' => 'Connexion réussie',
                'access_token' => $accessToken->getIdentifier(),
                'refresh_token' => $refreshToken->getIdentifier(),
                'token_type' => 'Bearer',
                'expires_in' => 3600, // 1 heure
                'user' => [
                    'id' => $user->getId(),
                    'username' => $user->getUsername(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName()
                ]
            ], 200);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la connexion: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Endpoint pour rafraîchir le token d'accès
     * 
     * @Route("/api/mobile/refresh", name="mobile_refresh", methods={"POST"})
     */
    public function refreshToken(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (!$data || !isset($data['refresh_token'])) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Refresh token requis'
                ], 400);
            }

            // Trouver le refresh token
            $refreshToken = $this->entityManager->getRepository(RefreshToken::class)
                ->findOneBy(['identifier' => $data['refresh_token']]);

            if (!$refreshToken || $refreshToken->isExpired()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Refresh token invalide ou expiré'
                ], 401);
            }

            $user = $refreshToken->getAccessToken()->getUser();
            $client = $refreshToken->getAccessToken()->getClient();

            // Générer un nouveau access token
            $newAccessToken = $this->generateAccessToken($user, $client);
            $newRefreshToken = $this->generateRefreshToken($user, $client);

            // Supprimer l'ancien refresh token
            $this->entityManager->remove($refreshToken);
            $this->entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'access_token' => $newAccessToken->getIdentifier(),
                'refresh_token' => $newRefreshToken->getIdentifier(),
                'token_type' => 'Bearer',
                'expires_in' => 3600
            ], 200);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du rafraîchissement du token: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère ou crée un client OAuth2 pour l'application mobile
     */
    private function getOrCreateMobileClient(): Client
    {
        $client = $this->entityManager->getRepository(Client::class)
            ->findOneBy(['name' => 'Mobile App']);

        if (!$client) {
            $client = new Client();
            $client->setName('Mobile App');
            $client->setIdentifier('mobile_app_' . uniqid());
            $client->setSecret(password_hash(uniqid(), PASSWORD_DEFAULT));
            $client->setActive(true);
            $client->setConfidential(false);
            $client->setRedirectUris(['http://localhost']);
            $client->setGrants(['password', 'refresh_token']);

            $this->entityManager->persist($client);
            $this->entityManager->flush();
        }

        return $client;
    }

    /**
     * Génère un access token pour l'utilisateur
     */
    private function generateAccessToken(User $user, Client $client): AccessToken
    {
        $accessToken = new AccessToken();
        $accessToken->setIdentifier(bin2hex(random_bytes(32)));
        $accessToken->setUser($user);
        $accessToken->setClient($client);
        $accessToken->setExpiresAt(new \DateTime('+1 hour'));
        $accessToken->setScopes(['read', 'write']);

        $this->entityManager->persist($accessToken);
        $this->entityManager->flush();

        return $accessToken;
    }

    /**
     * Génère un refresh token pour l'utilisateur
     */
    private function generateRefreshToken(User $user, Client $client): RefreshToken
    {
        $refreshToken = new RefreshToken();
        $refreshToken->setIdentifier(bin2hex(random_bytes(32)));
        $refreshToken->setAccessToken($this->entityManager->getRepository(AccessToken::class)
            ->findOneBy(['user' => $user, 'client' => $client]));
        $refreshToken->setExpiresAt(new \DateTime('+30 days'));

        $this->entityManager->persist($refreshToken);
        $this->entityManager->flush();

        return $refreshToken;
    }
}