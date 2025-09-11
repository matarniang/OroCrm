<?php

namespace App\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Oro\Bundle\OAuth2ServerBundle\Entity\AccessToken;
use Doctrine\ORM\EntityManagerInterface;

class MobileTokenAuthenticator extends AbstractAuthenticator
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function supports(Request $request): ?bool
    {
        return $request->headers->has('Authorization') && 
               str_starts_with($request->headers->get('Authorization'), 'Bearer ');
    }

    public function authenticate(Request $request): Passport
    {
        $token = $this->extractToken($request);
        
        if (!$token) {
            throw new AuthenticationException('Token manquant');
        }

        $accessToken = $this->entityManager->getRepository(AccessToken::class)
            ->findOneBy(['identifier' => $token]);

        if (!$accessToken || $accessToken->isExpired()) {
            throw new AuthenticationException('Token invalide ou expiré');
        }

        $user = $accessToken->getUser();
        
        if (!$user) {
            throw new AuthenticationException('Utilisateur non trouvé');
        }

        return new SelfValidatingPassport(new UserBadge($user->getUserIdentifier()));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?JsonResponse
    {
        return null; // Laisser passer la requête
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => 'Authentification échouée',
            'error' => $exception->getMessage()
        ], 401);
    }

    private function extractToken(Request $request): ?string
    {
        $authorizationHeader = $request->headers->get('Authorization');
        
        if (!$authorizationHeader || !str_starts_with($authorizationHeader, 'Bearer ')) {
            return null;
        }

        return substr($authorizationHeader, 7); // Retirer "Bearer "
    }
}