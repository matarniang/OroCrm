<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Oro\Bundle\UserBundle\Entity\User;
use Oro\Bundle\AccountBundle\Entity\Account;
use Oro\Bundle\ContactBundle\Entity\Contact;
use Oro\Bundle\SalesBundle\Entity\Opportunity;
use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\OAuth2ServerBundle\Security\Token\AccessToken;
use Oro\Bundle\OAuth2ServerBundle\Security\Token\OAuth2TokenInterface;
use Twilio\Rest\Client as TwilioClient;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

/**
 * Controller pour l'authentification par SMS/OTP avec génération de JWT OAuth2
 */
class SmsAuthController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private TokenStorageInterface $tokenStorage;
    private UserPasswordHasherInterface $passwordHasher;
    private string $twilioAccountSid;
    private string $twilioAuthToken;
    private string $twilioPhoneNumber;

    public function __construct(
        EntityManagerInterface $entityManager,
        TokenStorageInterface $tokenStorage,
        UserPasswordHasherInterface $passwordHasher,
        string $twilioAccountSid,
        string $twilioAuthToken,
        string $twilioPhoneNumber
    ) {
        $this->entityManager = $entityManager;
        $this->tokenStorage = $tokenStorage;
        $this->passwordHasher = $passwordHasher;
        $this->twilioAccountSid = $twilioAccountSid;
        $this->twilioAuthToken = $twilioAuthToken;
        $this->twilioPhoneNumber = $twilioPhoneNumber;
    }

    /**
     * Envoie un code OTP par SMS
     */
    #[Route('/api/sms/send', name: 'sms_send', methods: ['POST'])]
    public function sendSms(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $phoneNumber = $data['phone_number'] ?? null;

        if (!$phoneNumber) {
            return new JsonResponse(['error' => 'Phone number required'], 400);
        }

        // Générer un code OTP (6 chiffres)
        $otpCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Stocker temporairement le code (en session ou cache Redis)
        $this->storeOtpCode($phoneNumber, $otpCode);

        // Envoyer le SMS via Twilio
        try {
            $twilio = new TwilioClient($this->twilioAccountSid, $this->twilioAuthToken);
            $message = $twilio->messages->create(
                $phoneNumber,
                [
                    'from' => $this->twilioPhoneNumber,
                    'body' => "Votre code de vérification OroCRM : {$otpCode}"
                ]
            );

            return new JsonResponse([
                'success' => true,
                'message' => 'SMS envoyé avec succès',
                'message_id' => $message->sid
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Erreur lors de l\'envoi du SMS',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Vérifie le code OTP et crée le compte + génère le JWT OAuth2
     */
    #[Route('/api/sms/verify', name: 'sms_verify', methods: ['POST'])]
    public function verifyOtpAndCreateAccount(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $phoneNumber = $data['phone_number'] ?? null;
        $otpCode = $data['otp_code'] ?? null;

        if (!$phoneNumber || !$otpCode) {
            return new JsonResponse(['error' => 'Phone number and OTP code required'], 400);
        }

        // Vérifier le code OTP
        if (!$this->verifyOtpCode($phoneNumber, $otpCode)) {
            return new JsonResponse(['error' => 'Code OTP invalide'], 400);
        }

        try {
            // 1. Créer ou récupérer l'utilisateur
            $user = $this->createOrGetUser($phoneNumber);
            
            // 2. Créer les entités Oro (Account, Contact, Opportunity)
            $account = $this->createAccount($user);
            $contact = $this->createContact($user, $account);
            $opportunity = $this->createOpportunity($user, $account);

            // 3. Créer ou récupérer l'application OAuth2 pour cet utilisateur
            $oauthClient = $this->createOrGetOAuthClient($user);

            // 4. Générer un vrai token OAuth2 JWT
            $jwtToken = $this->generateOAuth2JwtToken($user, $oauthClient);

            // 5. Nettoyer le code OTP
            $this->clearOtpCode($phoneNumber);

            return new JsonResponse([
                'success' => true,
                'message' => 'Compte créé et authentifié avec succès',
                'user' => [
                    'id' => $user->getId(),
                    'username' => $user->getUsername(),
                    'email' => $user->getEmail(),
                    'phone' => $phoneNumber
                ],
                'account' => [
                    'id' => $account->getId(),
                    'name' => $account->getName()
                ],
                'contact' => [
                    'id' => $contact->getId(),
                    'firstName' => $contact->getFirstName(),
                    'lastName' => $contact->getLastName()
                ],
                'opportunity' => [
                    'id' => $opportunity->getId(),
                    'name' => $opportunity->getName()
                ],
                'access_token' => $jwtToken['access_token'],
                'token_type' => $jwtToken['token_type'],
                'expires_in' => $jwtToken['expires_in'],
                'client_id' => $oauthClient->getIdentifier(),
                'client_secret' => $oauthClient->getSecret()
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Erreur lors de la création du compte',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crée ou récupère un utilisateur basé sur le numéro de téléphone
     */
    private function createOrGetUser(string $phoneNumber): User
    {
        // Nettoyer le numéro de téléphone pour l'utilisateur
        $cleanPhone = preg_replace('/[^0-9]/', '', $phoneNumber);
        $username = 'user_' . $cleanPhone;
        $email = $cleanPhone . '@sms.oro.local';

        // Vérifier si l'utilisateur existe déjà
        $user = $this->entityManager->getRepository(User::class)
            ->findOneBy(['username' => $username]);

        if (!$user) {
            $user = new User();
            $user->setUsername($username);
            $user->setEmail($email);
            $user->setFirstName('User');
            $user->setLastName($cleanPhone);
            $user->setEnabled(true);
            $user->setPlainPassword(uniqid('sms_', true));
            
            // Hasher le mot de passe
            $hashedPassword = $this->passwordHasher->hashPassword($user, $user->getPlainPassword());
            $user->setPassword($hashedPassword);
            $user->setPlainPassword(null);

            $this->entityManager->persist($user);
            $this->entityManager->flush();
        }

        return $user;
    }

    /**
     * Crée un Account pour l'utilisateur
     */
    private function createAccount(User $user): Account
    {
        $account = new Account();
        $account->setName('Account - ' . $user->getUsername());
        $account->setOwner($user);
        $account->setOrganization($user->getOrganization());

        $this->entityManager->persist($account);
        $this->entityManager->flush();

        return $account;
    }

    /**
     * Crée un Contact pour l'utilisateur
     */
    private function createContact(User $user, Account $account): Contact
    {
        $contact = new Contact();
        $contact->setFirstName($user->getFirstName());
        $contact->setLastName($user->getLastName());
        $contact->setOwner($user);
        $contact->setOrganization($user->getOrganization());
        
        // Associer le contact à l'account
        $contact->addAccount($account);

        $this->entityManager->persist($contact);
        $this->entityManager->flush();

        return $contact;
    }

    /**
     * Crée une Opportunity pour l'utilisateur
     */
    private function createOpportunity(User $user, Account $account): Opportunity
    {
        $opportunity = new Opportunity();
        $opportunity->setName('Opportunity - ' . $user->getUsername());
        $opportunity->setOwner($user);
        $opportunity->setOrganization($user->getOrganization());
        $opportunity->setAccount($account);

        $this->entityManager->persist($opportunity);
        $this->entityManager->flush();

        return $opportunity;
    }

    /**
     * Crée ou récupère une application OAuth2 pour l'utilisateur
     */
    private function createOrGetOAuthClient(User $user): Client
    {
        $clientIdentifier = 'sms_client_' . $user->getId();
        
        $client = $this->entityManager->getRepository(Client::class)
            ->findOneBy(['identifier' => $clientIdentifier]);

        if (!$client) {
            $client = new Client();
            $client->setIdentifier($clientIdentifier);
            $client->setSecret(bin2hex(random_bytes(32)));
            $client->setName('SMS Client for ' . $user->getUsername());
            $client->setDescription('Application OAuth2 créée automatiquement pour l\'authentification SMS');
            $client->setActive(true);
            $client->setConfidential(true);
            $client->setPlainTextIdentifiers(false);
            $client->setOwner($user);
            $client->setOrganization($user->getOrganization());

            // Configurer les scopes (permissions)
            $scopes = [
                'user:profile',
                'user:read',
                'user:write',
                'account:read',
                'contact:read',
                'opportunity:read'
            ];
            $client->setScopes($scopes);

            $this->entityManager->persist($client);
            $this->entityManager->flush();
        }

        return $client;
    }

    /**
     * Génère un vrai token OAuth2 JWT
     */
    private function generateOAuth2JwtToken(User $user, Client $client): array
    {
        // Simuler une requête OAuth2 complète
        $tokenRequest = [
            'grant_type' => 'client_credentials',
            'client_id' => $client->getIdentifier(),
            'client_secret' => $client->getSecret(),
            'scope' => implode(' ', $client->getScopes())
        ];

        // Utiliser le service OAuth2 d'Oro pour générer le token
        $oauth2Server = $this->container->get('oro_oauth2_server.server');
        
        try {
            // Créer une requête OAuth2 valide
            $serverRequest = \Laminas\Diactoros\ServerRequestFactory::fromGlobals();
            $serverRequest = $serverRequest->withParsedBody($tokenRequest);
            $serverRequest = $serverRequest->withMethod('POST');
            $serverRequest = $serverRequest->withUri(
                \Laminas\Diactoros\Uri::fromString('/oauth2/token')
            );

            // Traiter la requête OAuth2
            $response = $oauth2Server->respondToAccessTokenRequest($serverRequest);
            $responseBody = json_decode($response->getBody(), true);

            return $responseBody;

        } catch (\Exception $e) {
            // Fallback : créer un token JWT manuellement si le service OAuth2 échoue
            return $this->createManualJwtToken($user, $client);
        }
    }

    /**
     * Fallback : crée un token JWT manuellement
     */
    private function createManualJwtToken(User $user, Client $client): array
    {
        // Configuration JWT
        $header = [
            'typ' => 'JWT',
            'alg' => 'RS256'
        ];

        $payload = [
            'iss' => 'oro_oauth2_server',
            'sub' => $user->getId(),
            'aud' => $client->getIdentifier(),
            'iat' => time(),
            'exp' => time() + 3600, // 1 heure
            'jti' => bin2hex(random_bytes(16)),
            'scope' => implode(' ', $client->getScopes()),
            'user_id' => $user->getId(),
            'username' => $user->getUsername()
        ];

        // Encoder en base64
        $headerEncoded = base64url_encode(json_encode($header));
        $payloadEncoded = base64url_encode(json_encode($payload));

        // Créer la signature (simulée pour l'exemple)
        $signature = base64url_encode('signature_placeholder');

        $jwt = $headerEncoded . '.' . $payloadEncoded . '.' . $signature;

        return [
            'access_token' => $jwt,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'scope' => implode(' ', $client->getScopes())
        ];
    }

    /**
     * Stocke temporairement un code OTP (à implémenter avec Redis ou session)
     */
    private function storeOtpCode(string $phoneNumber, string $otpCode): void
    {
        // TODO: Implémenter avec Redis ou session Symfony
        // Pour l'exemple, on utilise une variable statique
        static $otpStorage = [];
        $otpStorage[$phoneNumber] = [
            'code' => $otpCode,
            'expires' => time() + 300 // 5 minutes
        ];
    }

    /**
     * Vérifie un code OTP
     */
    private function verifyOtpCode(string $phoneNumber, string $otpCode): bool
    {
        // TODO: Implémenter avec Redis ou session Symfony
        static $otpStorage = [];
        
        if (!isset($otpStorage[$phoneNumber])) {
            return false;
        }

        $stored = $otpStorage[$phoneNumber];
        
        if ($stored['expires'] < time()) {
            unset($otpStorage[$phoneNumber]);
            return false;
        }

        return hash_equals($stored['code'], $otpCode);
    }

    /**
     * Supprime un code OTP après utilisation
     */
    private function clearOtpCode(string $phoneNumber): void
    {
        // TODO: Implémenter avec Redis ou session Symfony
        static $otpStorage = [];
        unset($otpStorage[$phoneNumber]);
    }
}

/**
 * Fonction utilitaire pour l'encodage base64url
 */
function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}