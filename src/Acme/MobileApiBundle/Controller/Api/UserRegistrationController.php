<?php

namespace Acme\MobileApiBundle\Controller\Api;

use Oro\Bundle\UserBundle\Entity\User;
use Oro\Bundle\UserBundle\Entity\UserManager;
use Oro\Bundle\SecurityBundle\Encoder\MessageDigestPasswordEncoder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Doctrine\ORM\EntityManagerInterface;

class UserRegistrationController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private UserManager $userManager;
    private MessageDigestPasswordEncoder $passwordEncoder;
    private ValidatorInterface $validator;

    public function __construct(
        EntityManagerInterface $entityManager,
        UserManager $userManager,
        MessageDigestPasswordEncoder $passwordEncoder,
        ValidatorInterface $validator
    ) {
        $this->entityManager = $entityManager;
        $this->userManager = $userManager;
        $this->passwordEncoder = $passwordEncoder;
        $this->validator = $validator;
    }

    /**
     * @Route("/register", name="acme_mobile_api_register", methods={"POST"})
     */
    public function register(Request $request): JsonResponse
    {
        try {
            // Récupérer les données JSON
            $data = json_decode($request->getContent(), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Invalid JSON data'
                ], 400);
            }

            // Validation des données requises
            $validationResult = $this->validateRegistrationData($data);
            if (!$validationResult['valid']) {
                return new JsonResponse([
                    'success' => false,
                    'message' => $validationResult['message']
                ], 400);
            }

            $email = $data['email'];
            $password = $data['password'];
            $firstName = $data['firstName'];
            $lastName = $data['lastName'];

            // Vérifier si l'email existe déjà
            $existingUser = $this->userManager->findUserByEmail($email);
            if ($existingUser) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Email already exists'
                ], 409);
            }

            // Créer un nouvel utilisateur
            $user = new User();
            $user->setEmail($email);
            $user->setUsername($email); // Utiliser l'email comme nom d'utilisateur
            $user->setFirstName($firstName);
            $user->setLastName($lastName);
            $user->setEnabled(true); // Activer automatiquement le compte

            // Hasher le mot de passe
            $encodedPassword = $this->passwordEncoder->encodePassword($password, $user->getSalt());
            $user->setPassword($encodedPassword);

            // Validation de l'entité
            $errors = $this->validator->validate($user);
            if (count($errors) > 0) {
                $errorMessages = [];
                foreach ($errors as $error) {
                    $errorMessages[] = $error->getMessage();
                }
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Validation failed: ' . implode(', ', $errorMessages)
                ], 400);
            }

            // Sauvegarder l'utilisateur
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'User registered successfully',
                'data' => [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                    'enabled' => $user->isEnabled()
                ]
            ], 201);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'An error occurred during registration: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Valide les données d'inscription
     */
    private function validateRegistrationData(array $data): array
    {
        $requiredFields = ['email', 'password', 'firstName', 'lastName'];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                return [
                    'valid' => false,
                    'message' => "Field '{$field}' is required and cannot be empty"
                ];
            }
        }

        // Validation de l'email
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return [
                'valid' => false,
                'message' => 'Invalid email format'
            ];
        }

        // Validation du mot de passe (minimum 6 caractères)
        if (strlen($data['password']) < 6) {
            return [
                'valid' => false,
                'message' => 'Password must be at least 6 characters long'
            ];
        }

        // Validation des noms (pas de caractères spéciaux dangereux)
        $namePattern = '/^[a-zA-ZÀ-ÿ\s\-\']+$/u';
        if (!preg_match($namePattern, $data['firstName'])) {
            return [
                'valid' => false,
                'message' => 'First name contains invalid characters'
            ];
        }

        if (!preg_match($namePattern, $data['lastName'])) {
            return [
                'valid' => false,
                'message' => 'Last name contains invalid characters'
            ];
        }

        return ['valid' => true];
    }
}