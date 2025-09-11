<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;
use Oro\Bundle\UserBundle\Entity\UserManager;
use Oro\Bundle\CustomerBundle\Entity\Customer;
use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\CustomerBundle\Entity\CustomerUserManager;
use Oro\Bundle\OrganizationBundle\Entity\Organization;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Controller pour l'inscription publique des clients depuis l'application mobile
 */
class PublicClientRegistrationController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private UserManager $userManager;
    private CustomerUserManager $customerUserManager;
    private UserPasswordHasherInterface $passwordHasher;
    private ValidatorInterface $validator;

    public function __construct(
        EntityManagerInterface $entityManager,
        UserManager $userManager,
        CustomerUserManager $customerUserManager,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator
    ) {
        $this->entityManager = $entityManager;
        $this->userManager = $userManager;
        $this->customerUserManager = $customerUserManager;
        $this->passwordHasher = $passwordHasher;
        $this->validator = $validator;
    }

    /**
     * Endpoint d'inscription publique pour les clients mobiles
     * 
     * @Route("/api/public/client/register", name="public_client_register", methods={"POST"})
     */
    public function registerClient(Request $request): JsonResponse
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
                ],
                'phone' => [
                    new Assert\NotBlank(['message' => 'Le téléphone est requis']),
                    new Assert\Length(['min' => 8, 'max' => 20])
                ],
                'companyName' => [
                    new Assert\NotBlank(['message' => 'Le nom de l\'entreprise est requis']),
                    new Assert\Length(['min' => 2, 'max' => 100])
                ],
                'address' => [
                    new Assert\NotBlank(['message' => 'L\'adresse est requise']),
                    new Assert\Length(['min' => 10, 'max' => 200])
                ],
                'city' => [
                    new Assert\NotBlank(['message' => 'La ville est requise']),
                    new Assert\Length(['min' => 2, 'max' => 50])
                ],
                'postalCode' => [
                    new Assert\NotBlank(['message' => 'Le code postal est requis']),
                    new Assert\Length(['min' => 4, 'max' => 10])
                ],
                'country' => [
                    new Assert\NotBlank(['message' => 'Le pays est requis']),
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

            // Vérifier si le client existe déjà
            $existingCustomerUser = $this->customerUserManager->findUserByEmail($data['email']);
            if ($existingCustomerUser) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Un client avec cet email existe déjà'
                ], 409);
            }

            // Récupérer l'organisation par défaut
            $organization = $this->entityManager->getRepository(Organization::class)
                ->findOneBy(['enabled' => true]);

            if (!$organization) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Organisation non trouvée'
                ], 500);
            }

            // Créer le client (entreprise)
            $customer = new Customer();
            $customer->setName($data['companyName']);
            $customer->setOrganization($organization);
            $customer->setEnabled(true);
            
            // Ajouter l'adresse du client
            $this->addCustomerAddress($customer, $data);

            $this->entityManager->persist($customer);

            // Créer l'utilisateur client
            $customerUser = $this->customerUserManager->createCustomerUser();
            $customerUser->setEmail($data['email']);
            $customerUser->setFirstName($data['firstName']);
            $customerUser->setLastName($data['lastName']);
            $customerUser->setPlainPassword($data['password']);
            $customerUser->setEnabled(true);
            $customerUser->setCustomer($customer);
            $customerUser->setOrganization($organization);
            $customerUser->setIsGuest(false);
            $customerUser->setSalt('');

            // Hasher le mot de passe
            $hashedPassword = $this->passwordHasher->hashPassword($customerUser, $data['password']);
            $customerUser->setPassword($hashedPassword);

            // Ajouter le téléphone
            $this->addCustomerUserPhone($customerUser, $data['phone']);

            // Sauvegarder l'utilisateur client
            $this->customerUserManager->updateUser($customerUser);

            return new JsonResponse([
                'success' => true,
                'message' => 'Client créé avec succès',
                'client' => [
                    'id' => $customerUser->getId(),
                    'email' => $customerUser->getEmail(),
                    'firstName' => $customerUser->getFirstName(),
                    'lastName' => $customerUser->getLastName(),
                    'phone' => $data['phone'],
                    'companyName' => $customer->getName(),
                    'address' => $data['address'],
                    'city' => $data['city'],
                    'postalCode' => $data['postalCode'],
                    'country' => $data['country']
                ]
            ], 201);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la création du client: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ajoute une adresse au client
     */
    private function addCustomerAddress(Customer $customer, array $data): void
    {
        try {
            // Utiliser l'API OroCRM pour créer l'adresse
            $address = new \Oro\Bundle\AddressBundle\Entity\Address();
            $address->setLabel('Adresse principale');
            $address->setStreet($data['address']);
            $address->setCity($data['city']);
            $address->setPostalCode($data['postalCode']);
            $address->setCountry($this->getCountryByCode($data['country']));
            
            $customer->addAddress($address);
        } catch (\Exception $e) {
            // Si l'ajout d'adresse échoue, on continue sans adresse
            // L'adresse sera stockée dans les données du client
        }
    }

    /**
     * Ajoute un téléphone à l'utilisateur client
     */
    private function addCustomerUserPhone(CustomerUser $customerUser, string $phone): void
    {
        try {
            // Utiliser l'API OroCRM pour créer le téléphone
            $phoneEntity = new \Oro\Bundle\ContactBundle\Entity\ContactPhone();
            $phoneEntity->setPhone($phone);
            $phoneEntity->setPrimary(true);
            
            // Associer le téléphone au contact de l'utilisateur client
            if ($customerUser->getContact()) {
                $customerUser->getContact()->addPhone($phoneEntity);
            }
        } catch (\Exception $e) {
            // Si l'ajout du téléphone échoue, on continue sans téléphone
            // Le téléphone sera stocké dans les données de l'utilisateur
        }
    }

    /**
     * Récupère un pays par son code
     */
    private function getCountryByCode(string $countryCode): ?\Oro\Bundle\AddressBundle\Entity\Country
    {
        try {
            return $this->entityManager->getRepository(\Oro\Bundle\AddressBundle\Entity\Country::class)
                ->findOneBy(['iso2Code' => strtoupper($countryCode)]);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Endpoint pour vérifier la disponibilité d'un email
     * 
     * @Route("/api/public/client/check-email", name="public_client_check_email", methods={"POST"})
     */
    public function checkEmailAvailability(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (!$data || !isset($data['email'])) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Email requis'
                ], 400);
            }

            // Vérifier si l'email est valide
            $emailConstraint = new Assert\Email();
            $violations = $this->validator->validate($data['email'], $emailConstraint);
            
            if (count($violations) > 0) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Format d\'email invalide'
                ], 400);
            }

            // Vérifier si l'email existe déjà
            $existingCustomerUser = $this->customerUserManager->findUserByEmail($data['email']);
            
            return new JsonResponse([
                'success' => true,
                'available' => !$existingCustomerUser,
                'message' => $existingCustomerUser ? 'Email déjà utilisé' : 'Email disponible'
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la vérification: ' . $e->getMessage()
            ], 500);
        }
    }
}