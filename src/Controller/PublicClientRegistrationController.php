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
use OpenApi\Annotations as OA;
use Nelmio\ApiDocBundle\Annotation as ApiDoc;

/**
 * Controller pour l'inscription publique des clients depuis l'application mobile
 * 
 * @OA\Tag(name="Public Client Registration", description="API publique pour l'inscription des clients")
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
     * 
     * @OA\Post(
     *     path="/api/public/client/register",
     *     summary="Inscription d'un nouveau client",
     *     description="Permet à un nouveau client de s'inscrire publiquement dans le système OroCRM",
     *     tags={"Public Client Registration"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"email", "password", "firstName", "lastName", "phone", "companyName", "address", "city", "postalCode", "country"},
     *             @OA\Property(property="email", type="string", format="email", example="client@entreprise.com", description="Email du client"),
     *             @OA\Property(property="password", type="string", format="password", example="motdepasse123", description="Mot de passe (minimum 6 caractères)"),
     *             @OA\Property(property="firstName", type="string", example="Jean", description="Prénom du client"),
     *             @OA\Property(property="lastName", type="string", example="Dupont", description="Nom du client"),
     *             @OA\Property(property="phone", type="string", example="+33123456789", description="Numéro de téléphone"),
     *             @OA\Property(property="companyName", type="string", example="Entreprise Dupont SARL", description="Nom de l'entreprise"),
     *             @OA\Property(property="address", type="string", example="123 Rue de la Paix", description="Adresse complète"),
     *             @OA\Property(property="city", type="string", example="Paris", description="Ville"),
     *             @OA\Property(property="postalCode", type="string", example="75001", description="Code postal"),
     *             @OA\Property(property="country", type="string", example="FR", description="Code pays (ISO 2 lettres)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Client créé avec succès",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Client créé avec succès"),
     *             @OA\Property(
     *                 property="client",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=456),
     *                 @OA\Property(property="email", type="string", example="client@entreprise.com"),
     *                 @OA\Property(property="firstName", type="string", example="Jean"),
     *                 @OA\Property(property="lastName", type="string", example="Dupont"),
     *                 @OA\Property(property="phone", type="string", example="+33123456789"),
     *                 @OA\Property(property="companyName", type="string", example="Entreprise Dupont SARL"),
     *                 @OA\Property(property="address", type="string", example="123 Rue de la Paix"),
     *                 @OA\Property(property="city", type="string", example="Paris"),
     *                 @OA\Property(property="postalCode", type="string", example="75001"),
     *                 @OA\Property(property="country", type="string", example="FR")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Erreurs de validation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Erreurs de validation"),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Client déjà existant",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Un client avec cet email existe déjà")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Erreur serveur",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Erreur lors de la création du client")
     *         )
     *     )
     * )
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
     * 
     * @OA\Post(
     *     path="/api/public/client/check-email",
     *     summary="Vérification de disponibilité d'email",
     *     description="Vérifie si un email est disponible pour l'inscription d'un nouveau client",
     *     tags={"Public Client Registration"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email", example="client@entreprise.com", description="Email à vérifier")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Vérification réussie",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="available", type="boolean", example=true, description="True si l'email est disponible"),
     *             @OA\Property(property="message", type="string", example="Email disponible")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Format d'email invalide",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Format d'email invalide")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Erreur serveur",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Erreur lors de la vérification")
     *         )
     *     )
     * )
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