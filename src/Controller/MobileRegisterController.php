<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;
use Oro\Bundle\UserBundle\Entity\UserManager;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Controller pour l'inscription des utilisateurs mobiles
 */
class MobileRegisterController extends AbstractController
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
}