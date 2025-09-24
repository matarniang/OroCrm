<?php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use Oro\Bundle\UserBundle\Entity\User;
use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use League\OAuth2\Server\AuthorizationServer;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Service pour la génération de tokens OAuth2 JWT
 */
class OAuth2TokenGenerator
{
    private EntityManagerInterface $entityManager;
    private ContainerInterface $container;
    private string $privateKeyPath;
    private string $publicKeyPath;

    public function __construct(
        EntityManagerInterface $entityManager,
        ContainerInterface $container,
        string $privateKeyPath,
        string $publicKeyPath
    ) {
        $this->entityManager = $entityManager;
        $this->container = $container;
        $this->privateKeyPath = $privateKeyPath;
        $this->publicKeyPath = $publicKeyPath;
    }

    /**
     * Génère un token OAuth2 JWT valide pour un utilisateur et un client
     */
    public function generateToken(User $user, Client $client): array
    {
        try {
            // Méthode 1: Utiliser le serveur OAuth2 d'Oro directement
            return $this->generateTokenViaOAuth2Server($user, $client);
        } catch (\Exception $e) {
            // Méthode 2: Fallback avec génération manuelle JWT
            return $this->generateManualJwtToken($user, $client);
        }
    }

    /**
     * Génère un token via le serveur OAuth2 d'Oro
     */
    private function generateTokenViaOAuth2Server(User $user, Client $client): array
    {
        // Simuler une requête OAuth2 complète
        $tokenRequest = [
            'grant_type' => 'client_credentials',
            'client_id' => $client->getIdentifier(),
            'client_secret' => $client->getSecret(),
            'scope' => implode(' ', $client->getScopes())
        ];

        // Créer une requête PSR-7 pour le serveur OAuth2
        $serverRequest = $this->createServerRequest($tokenRequest);
        
        // Obtenir le serveur OAuth2 d'Oro
        $oauth2Server = $this->container->get('oro_oauth2_server.server');
        
        // Traiter la requête
        $response = $oauth2Server->respondToAccessTokenRequest($serverRequest);
        
        // Vérifier la réponse
        if ($response->getStatusCode() !== 200) {
            throw new \Exception('OAuth2 server returned error: ' . $response->getBody());
        }

        return json_decode($response->getBody(), true);
    }

    /**
     * Crée une requête PSR-7 pour le serveur OAuth2
     */
    private function createServerRequest(array $data)
    {
        // Créer une requête PSR-7 basique
        $request = new \Laminas\Diactoros\ServerRequest(
            'POST',
            '/oauth2/token',
            ['Content-Type' => 'application/json'],
            json_encode($data)
        );

        return $request->withParsedBody($data);
    }

    /**
     * Génère un token JWT manuellement (fallback)
     */
    private function generateManualJwtToken(User $user, Client $client): array
    {
        // Vérifier que les clés existent
        if (!file_exists($this->privateKeyPath)) {
            throw new \Exception('Private key not found at: ' . $this->privateKeyPath);
        }

        $privateKey = file_get_contents($this->privateKeyPath);
        
        // Créer le header JWT
        $header = [
            'typ' => 'JWT',
            'alg' => 'RS256'
        ];

        // Créer le payload JWT
        $now = time();
        $payload = [
            'iss' => 'oro_oauth2_server',
            'sub' => $user->getId(),
            'aud' => $client->getIdentifier(),
            'iat' => $now,
            'exp' => $now + 3600, // 1 heure
            'jti' => bin2hex(random_bytes(16)),
            'scope' => implode(' ', $client->getScopes()),
            'user_id' => $user->getId(),
            'username' => $user->getUsername(),
            'organization_id' => $user->getOrganization() ? $user->getOrganization()->getId() : null
        ];

        // Encoder header et payload
        $headerEncoded = $this->base64urlEncode(json_encode($header));
        $payloadEncoded = $this->base64urlEncode(json_encode($payload));

        // Créer la signature
        $signature = '';
        $signingInput = $headerEncoded . '.' . $payloadEncoded;
        
        if (openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            $signatureEncoded = $this->base64urlEncode($signature);
        } else {
            throw new \Exception('Failed to sign JWT token');
        }

        $jwt = $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;

        return [
            'access_token' => $jwt,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'scope' => implode(' ', $client->getScopes())
        ];
    }

    /**
     * Vérifie qu'un token JWT est valide
     */
    public function verifyToken(string $jwt): array
    {
        if (!file_exists($this->publicKeyPath)) {
            throw new \Exception('Public key not found at: ' . $this->publicKeyPath);
        }

        $publicKey = file_get_contents($this->publicKeyPath);

        // Décoder le JWT
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new \Exception('Invalid JWT format');
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        // Vérifier la signature
        $signingInput = $headerEncoded . '.' . $payloadEncoded;
        $signature = $this->base64urlDecode($signatureEncoded);

        if (!openssl_verify($signingInput, $signature, $publicKey, OPENSSL_ALGO_SHA256)) {
            throw new \Exception('Invalid JWT signature');
        }

        // Décoder le payload
        $payload = json_decode($this->base64urlDecode($payloadEncoded), true);

        // Vérifier l'expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            throw new \Exception('JWT token expired');
        }

        return $payload;
    }

    /**
     * Encode en base64url
     */
    private function base64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Décode en base64url
     */
    private function base64urlDecode(string $data): string
    {
        return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
    }
}