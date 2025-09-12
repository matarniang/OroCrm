<?php

namespace App\PublicApiBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Oro\Bundle\OrganizationBundle\Entity\Organization;
use Oro\Bundle\UserBundle\Entity\User;
use Oro\Bundle\UserBundle\Entity\UserManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class RegistrationController extends AbstractController
{
    private UserManager $userManager;
    private EntityManagerInterface $entityManager;
    private ValidatorInterface $validator;

    public function __construct(
        UserManager $userManager,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator
    ) {
        $this->userManager = $userManager;
        $this->entityManager = $entityManager;
        $this->validator = $validator;
    }

    /**
     * @Route("/public-api/registration/register", name="app_public_registration_register", methods={"POST"})
     */
    public function register(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return new JsonResponse(['error' => 'Données JSON invalides'], 400);
        }

        $requiredFields = ['username', 'email', 'firstName', 'lastName', 'password'];
        foreach ($requiredFields as $field) {
            if (empty($data[$field])) {
                return new JsonResponse(['error' => "Le champ '$field' est requis"], 400);
            }
        }

        if ($this->userManager->findUserByUsername($data['username'])) {
            return new JsonResponse(['error' => 'Nom d\'utilisateur déjà utilisé'], 409);
        }

        if ($this->userManager->findUserByEmail($data['email'])) {
            return new JsonResponse(['error' => 'Email déjà utilisé'], 409);
        }

        $user = new User();
        $user->setUsername($data['username']);
        $user->setEmail($data['email']);
        $user->setFirstName($data['firstName']);
        $user->setLastName($data['lastName']);
        $user->setEnabled(true);
        $user->setPlainPassword($data['password']);

        $organization = $this->entityManager->getRepository(Organization::class)->find(1);
        if ($organization) {
            $user->setOrganization($organization);
        }

        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            return new JsonResponse([
                'error' => 'Erreurs de validation',
                'details' => array_map(fn($e) => $e->getMessage(), iterator_to_array($errors))
            ], 400);
        }

        $this->userManager->updateUser($user);

        return new JsonResponse([
            'success' => true,
            'message' => 'Utilisateur créé avec succès',
            'user' => [
                'id' => $user->getId(),
                'username' => $user->getUsername(),
                'email' => $user->getEmail()
            ]
        ], 201);
    }
}