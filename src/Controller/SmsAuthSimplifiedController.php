<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use App\Service\OtpStorageService;
use App\Service\OroEntityCreator;
use App\Service\OAuth2TokenGenerator;
use Twilio\Rest\Client as TwilioClient;

/**
 * Contrôleur simplifié pour l'authentification SMS avec JWT OAuth2
 */
class SmsAuthSimplifiedController extends AbstractController
{
    private OtpStorageService $otpStorage;
    private OroEntityCreator $entityCreator;
    private OAuth2TokenGenerator $tokenGenerator;
    private string $twilioAccountSid;
    private string $twilioAuthToken;
    private string $twilioPhoneNumber;

    public function __construct(
        OtpStorageService $otpStorage,
        OroEntityCreator $entityCreator,
        OAuth2TokenGenerator $tokenGenerator,
        string $twilioAccountSid,
        string $twilioAuthToken,
        string $twilioPhoneNumber
    ) {
        $this->otpStorage = $otpStorage;
        $this->entityCreator = $entityCreator;
        $this->tokenGenerator = $tokenGenerator;
        $this->twilioAccountSid = $twilioAccountSid;
        $this->twilioAuthToken = $twilioAuthToken;
        $this->twilioPhoneNumber = $twilioPhoneNumber;
    }

    /**
     * Étape 1: Envoi du SMS avec code OTP
     */
    #[Route('/api/sms/send', name: 'sms_send_simplified', methods: ['POST'])]
    public function sendSms(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $phoneNumber = $data['phone_number'] ?? null;

        if (!$phoneNumber) {
            return new JsonResponse(['error' => 'Phone number is required'], 400);
        }

        // Vérifier le format du numéro (optionnel)
        if (!$this->isValidPhoneNumber($phoneNumber)) {
            return new JsonResponse(['error' => 'Invalid phone number format'], 400);
        }

        // Générer un code OTP (6 chiffres)
        $otpCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Stocker le code OTP
        $this->otpStorage->storeOtp($phoneNumber, $otpCode);

        // Envoyer le SMS via Twilio
        try {
            $twilio = new TwilioClient($this->twilioAccountSid, $this->twilioAuthToken);
            $message = $twilio->messages->create(
                $phoneNumber,
                [
                    'from' => $this->twilioPhoneNumber,
                    'body' => "Votre code de vérification OroCRM : {$otpCode}. Code valide 5 minutes."
                ]
            );

            return new JsonResponse([
                'success' => true,
                'message' => 'SMS envoyé avec succès',
                'message_id' => $message->sid,
                'expires_in' => 300 // 5 minutes
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Erreur lors de l\'envoi du SMS',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Étape 2: Vérification OTP et création du compte + génération JWT
     */
    #[Route('/api/sms/verify', name: 'sms_verify_simplified', methods: ['POST'])]
    public function verifyOtpAndCreateAccount(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $phoneNumber = $data['phone_number'] ?? null;
        $otpCode = $data['otp_code'] ?? null;
        $additionalData = $data['user_data'] ?? []; // Données optionnelles

        if (!$phoneNumber || !$otpCode) {
            return new JsonResponse([
                'error' => 'Phone number and OTP code are required'
            ], 400);
        }

        // Vérifier le code OTP
        if (!$this->otpStorage->verifyOtp($phoneNumber, $otpCode)) {
            return new JsonResponse([
                'error' => 'Code OTP invalide ou expiré'
            ], 400);
        }

        try {
            // Vérifier si l'utilisateur existe déjà
            $existingUser = $this->entityCreator->getUserByPhone($phoneNumber);
            
            if ($existingUser) {
                // Utilisateur existant - créer un nouveau token OAuth2
                $oauthClient = $this->entityCreator->createOAuthClient($existingUser);
                $jwtToken = $this->tokenGenerator->generateToken($existingUser, $oauthClient);
                
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Utilisateur existant - authentification réussie',
                    'user' => [
                        'id' => $existingUser->getId(),
                        'username' => $existingUser->getUsername(),
                        'email' => $existingUser->getEmail(),
                        'first_name' => $existingUser->getFirstName(),
                        'last_name' => $existingUser->getLastName()
                    ],
                    'access_token' => $jwtToken['access_token'],
                    'token_type' => $jwtToken['token_type'],
                    'expires_in' => $jwtToken['expires_in'],
                    'client_id' => $oauthClient->getIdentifier(),
                    'client_secret' => $oauthClient->getSecret()
                ]);
            } else {
                // Nouvel utilisateur - créer toutes les entités
                $entities = $this->entityCreator->createCompleteUser($phoneNumber, $additionalData);
                $jwtToken = $this->tokenGenerator->generateToken($entities['user'], $entities['oauth_client']);

                return new JsonResponse([
                    'success' => true,
                    'message' => 'Compte créé et authentifié avec succès',
                    'user' => [
                        'id' => $entities['user']->getId(),
                        'username' => $entities['user']->getUsername(),
                        'email' => $entities['user']->getEmail(),
                        'first_name' => $entities['user']->getFirstName(),
                        'last_name' => $entities['user']->getLastName()
                    ],
                    'account' => [
                        'id' => $entities['account']->getId(),
                        'name' => $entities['account']->getName()
                    ],
                    'contact' => [
                        'id' => $entities['contact']->getId(),
                        'first_name' => $entities['contact']->getFirstName(),
                        'last_name' => $entities['contact']->getLastName()
                    ],
                    'opportunity' => [
                        'id' => $entities['opportunity']->getId(),
                        'name' => $entities['opportunity']->getName()
                    ],
                    'access_token' => $jwtToken['access_token'],
                    'token_type' => $jwtToken['token_type'],
                    'expires_in' => $jwtToken['expires_in'],
                    'client_id' => $entities['oauth_client']->getIdentifier(),
                    'client_secret' => $entities['oauth_client']->getSecret()
                ]);
            }

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Erreur lors de la création du compte',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Vérifier le statut d'un code OTP
     */
    #[Route('/api/sms/status/{phoneNumber}', name: 'sms_status', methods: ['GET'])]
    public function checkOtpStatus(string $phoneNumber): JsonResponse
    {
        if ($this->otpStorage->hasOtp($phoneNumber)) {
            $timeRemaining = $this->otpStorage->getOtpTimeRemaining($phoneNumber);
            return new JsonResponse([
                'has_otp' => true,
                'time_remaining' => $timeRemaining
            ]);
        }

        return new JsonResponse([
            'has_otp' => false
        ]);
    }

    /**
     * Valide un token JWT (pour test)
     */
    #[Route('/api/sms/validate-token', name: 'validate_jwt', methods: ['POST'])]
    public function validateToken(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $token = $data['access_token'] ?? null;

        if (!$token) {
            return new JsonResponse(['error' => 'Token is required'], 400);
        }

        try {
            $payload = $this->tokenGenerator->verifyToken($token);
            
            return new JsonResponse([
                'valid' => true,
                'payload' => $payload,
                'expires_at' => date('Y-m-d H:i:s', $payload['exp'] ?? 0)
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'valid' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Vérifie la validité d'un numéro de téléphone
     */
    private function isValidPhoneNumber(string $phoneNumber): bool
    {
        // Regex simple pour les numéros internationaux
        $pattern = '/^\+?[1-9]\d{1,14}$/';
        return preg_match($pattern, $phoneNumber) === 1;
    }
}