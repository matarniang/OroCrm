<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Doctrine\ORM\EntityManagerInterface;
use Oro\Bundle\UserBundle\Entity\User;
use Psr\Log\LoggerInterface;

/**
 * Authentificateur personnalisé pour les tokens d'API
 */
class TokenAuthenticator extends AbstractAuthenticator
{
    private EntityManagerInterface $entityManager;
    private LoggerInterface $logger;

    public function __construct(
        EntityManagerInterface $entityManager,
        LoggerInterface $logger
    ) {
        $this->entityManager = $entityManager;
        $this->logger = $logger;
    }

    /**
     * Vérifier si cet authentificateur doit être utilisé pour cette requête
     */
    public function supports(Request $request): ?bool
    {
        // Vérifier si la requête contient un header Authorization avec Bearer
        return $request->headers->has('Authorization') && 
               str_starts_with($request->headers->get('Authorization'), 'Bearer ');
    }

    /**
     * Authentifier l'utilisateur
     */
    public function authenticate(Request $request): Passport
    {
        $token = $this->extractToken($request);
        
        if (!$token) {
            throw new CustomUserMessageAuthenticationException('Token d\'accès manquant');
        }

        $user = $this->validateToken($token);
        
        if (!$user) {
            throw new CustomUserMessageAuthenticationException('Token invalide ou expiré');
        }

        return new SelfValidatingPassport(new UserBadge($user->getEmail(), function() use ($user) {
            return $user;
        }));
    }

    /**
     * Gérer l'authentification réussie
     */
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        // L'authentification a réussi, continuer avec la requête
        return null;
    }

    /**
     * Gérer l'échec de l'authentification
     */
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $this->logger->warning('Échec de l\'authentification API', [
            'ip' => $request->getClientIp(),
            'user_agent' => $request->headers->get('User-Agent'),
            'error' => $exception->getMessage()
        ]);

        return new JsonResponse([
            'success' => false,
            'error' => 'Authentification échouée',
            'message' => $exception->getMessage()
        ], Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Point d'entrée pour l'authentification
     */
    public function start(Request $request, AuthenticationException $authException = null): Response
    {
        return new JsonResponse([
            'success' => false,
            'error' => 'Authentification requise',
            'message' => 'Veuillez fournir un token d\'accès valide'
        ], Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Extraire le token de la requête
     */
    private function extractToken(Request $request): ?string
    {
        $authHeader = $request->headers->get('Authorization');
        
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return null;
        }

        return substr($authHeader, 7); // Retirer "Bearer "
    }

    /**
     * Valider le token et récupérer l'utilisateur
     */
    private function validateToken(string $token): ?User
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
            $this->logger->error('Erreur lors de la validation du token', [
                'error' => $e->getMessage()
            ]);
            
            return null;
        }
    }
}