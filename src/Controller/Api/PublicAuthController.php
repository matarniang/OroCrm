<?php

namespace App\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Doctrine\ORM\EntityManagerInterface;
use Oro\Bundle\UserBundle\Entity\User;
use Oro\Bundle\SecurityBundle\Authentication\Token\UsernamePasswordOrganizationToken;
use Oro\Bundle\OrganizationBundle\Entity\Organization;
use Psr\Log\LoggerInterface;

/**
 * Contrôleur pour l'authentification publique des clients
 */
class PublicAuthController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private ValidatorInterface $validator;
    private LoggerInterface $logger;

    public function __construct(
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        LoggerInterface $logger
    ) {
        $this->entityManager = $entityManager;
        $this->validator = $validator;
        $this->logger = $logger;
    }

    /**
     * Endpoint public pour l'authentification des clients
     * 
     * @Route("/api/public/auth/login", name="api_public_auth_login", methods={"POST"})
     */
    public function login(Request $request): JsonResponse
    {
        try {
            // Récupérer les données de la requête
            $data = json_decode($request->getContent(), true);
            
            if (!$data) {
                return $this->createErrorResponse('Données JSON invalides', 400);
            }

            // Valider les données d'entrée
            $validationResult = $this->validateLoginData($data);
            if ($validationResult !== null) {
                return $validationResult;
            }

            $email = $data['email'];
            $password = $data['password'];

            // Authentifier l'utilisateur
            $user = $this->authenticateUser($email, $password);
            
            if (!$user) {
                $this->logger->warning('Tentative de connexion échouée', [
                    'email' => $email,
                    'ip' => $request->getClientIp(),
                    'user_agent' => $request->headers->get('User-Agent')
                ]);
                
                return $this->createErrorResponse('Email ou mot de passe incorrect', 401);
            }

            // Générer un token d'accès
            $accessToken = $this->generateAccessToken($user);
            $refreshToken = $this->generateRefreshToken($user);

            // Log de la connexion réussie
            $this->logger->info('Connexion réussie via API publique', [
                'user_id' => $user->getId(),
                'email' => $user->getEmail(),
                'ip' => $request->getClientIp()
            ]);

            return $this->createSuccessResponse([
                'access_token' => $accessToken,
                'refresh_token' => $refreshToken,
                'token_type' => 'Bearer',
                'expires_in' => 3600, // 1 heure
                'user' => [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                    'roles' => $user->getRoles()
                ]
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de l\'authentification publique', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->createErrorResponse('Erreur interne du serveur', 500);
        }
    }

    /**
     * Endpoint pour rafraîchir un token
     * 
     * @Route("/api/public/auth/refresh", name="api_public_auth_refresh", methods={"POST"})
     */
    public function refreshToken(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (!$data || !isset($data['refresh_token'])) {
                return $this->createErrorResponse('Token de rafraîchissement requis', 400);
            }

            $refreshToken = $data['refresh_token'];
            
            // Valider et récupérer l'utilisateur depuis le refresh token
            $user = $this->validateRefreshToken($refreshToken);
            
            if (!$user) {
                return $this->createErrorResponse('Token de rafraîchissement invalide ou expiré', 401);
            }

            // Générer un nouveau token d'accès
            $newAccessToken = $this->generateAccessToken($user);
            $newRefreshToken = $this->generateRefreshToken($user);

            return $this->createSuccessResponse([
                'access_token' => $newAccessToken,
                'refresh_token' => $newRefreshToken,
                'token_type' => 'Bearer',
                'expires_in' => 3600
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors du rafraîchissement du token', [
                'error' => $e->getMessage()
            ]);

            return $this->createErrorResponse('Erreur interne du serveur', 500);
        }
    }

    /**
     * Endpoint pour vérifier la validité d'un token
     * 
     * @Route("/api/public/auth/verify", name="api_public_auth_verify", methods={"POST"})
     */
    public function verifyToken(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (!$data || !isset($data['access_token'])) {
                return $this->createErrorResponse('Token d\'accès requis', 400);
            }

            $accessToken = $data['access_token'];
            
            // Valider le token
            $user = $this->validateAccessToken($accessToken);
            
            if (!$user) {
                return $this->createErrorResponse('Token invalide ou expiré', 401);
            }

            return $this->createSuccessResponse([
                'valid' => true,
                'user' => [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName()
                ]
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la vérification du token', [
                'error' => $e->getMessage()
            ]);

            return $this->createErrorResponse('Erreur interne du serveur', 500);
        }
    }

    /**
     * Valider les données de connexion
     */
    private function validateLoginData(array $data): ?JsonResponse
    {
        $constraints = new Assert\Collection([
            'email' => [
                new Assert\NotBlank(['message' => 'L\'email est requis']),
                new Assert\Email(['message' => 'Format d\'email invalide'])
            ],
            'password' => [
                new Assert\NotBlank(['message' => 'Le mot de passe est requis']),
                new Assert\Length(['min' => 6, 'minMessage' => 'Le mot de passe doit contenir au moins 6 caractères'])
            ]
        ]);

        $violations = $this->validator->validate($data, $constraints);
        
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $field = str_replace(['[', ']'], '', $violation->getPropertyPath());
                $errors[$field] = $violation->getMessage();
            }
            
            return $this->createErrorResponse('Données invalides', 400, $errors);
        }

        return null;
    }

    /**
     * Authentifier un utilisateur
     */
    private function authenticateUser(string $email, string $password): ?User
    {
        try {
            // Récupérer l'utilisateur par email
            $user = $this->entityManager->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if (!$user) {
                return null;
            }

            // Vérifier si l'utilisateur est actif
            if (!$user->isEnabled()) {
                return null;
            }

            // Vérifier le mot de passe
            $passwordEncoder = $this->container->get('security.password_encoder');
            if (!$passwordEncoder->isPasswordValid($user, $password)) {
                return null;
            }

            return $user;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de l\'authentification utilisateur', [
                'email' => $email,
                'error' => $e->getMessage()
            ]);
            
            return null;
        }
    }

    /**
     * Générer un token d'accès
     */
    private function generateAccessToken(User $user): string
    {
        // Utiliser JWT ou un autre mécanisme de token
        // Pour cet exemple, nous utilisons un token simple
        $payload = [
            'user_id' => $user->getId(),
            'email' => $user->getEmail(),
            'exp' => time() + 3600, // Expire dans 1 heure
            'iat' => time()
        ];

        return base64_encode(json_encode($payload));
    }

    /**
     * Générer un token de rafraîchissement
     */
    private function generateRefreshToken(User $user): string
    {
        $payload = [
            'user_id' => $user->getId(),
            'type' => 'refresh',
            'exp' => time() + (30 * 24 * 3600), // Expire dans 30 jours
            'iat' => time()
        ];

        return base64_encode(json_encode($payload));
    }

    /**
     * Valider un token d'accès
     */
    private function validateAccessToken(string $token): ?User
    {
        try {
            $payload = json_decode(base64_decode($token), true);
            
            if (!$payload || !isset($payload['user_id']) || !isset($payload['exp'])) {
                return null;
            }

            // Vérifier l'expiration
            if ($payload['exp'] < time()) {
                return null;
            }

            // Récupérer l'utilisateur
            $user = $this->entityManager->getRepository(User::class)
                ->find($payload['user_id']);

            if (!$user || !$user->isEnabled()) {
                return null;
            }

            return $user;

        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Valider un token de rafraîchissement
     */
    private function validateRefreshToken(string $token): ?User
    {
        try {
            $payload = json_decode(base64_decode($token), true);
            
            if (!$payload || 
                !isset($payload['user_id']) || 
                !isset($payload['type']) || 
                $payload['type'] !== 'refresh' ||
                !isset($payload['exp'])) {
                return null;
            }

            // Vérifier l'expiration
            if ($payload['exp'] < time()) {
                return null;
            }

            // Récupérer l'utilisateur
            $user = $this->entityManager->getRepository(User::class)
                ->find($payload['user_id']);

            if (!$user || !$user->isEnabled()) {
                return null;
            }

            return $user;

        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Créer une réponse de succès
     */
    private function createSuccessResponse(array $data): JsonResponse
    {
        return new JsonResponse([
            'success' => true,
            'data' => $data
        ], 200);
    }

    /**
     * Créer une réponse d'erreur
     */
    private function createErrorResponse(string $message, int $statusCode, array $errors = []): JsonResponse
    {
        $response = [
            'success' => false,
            'error' => $message
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        return new JsonResponse($response, $statusCode);
    }
}