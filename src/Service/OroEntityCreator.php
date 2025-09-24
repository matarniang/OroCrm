<?php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Oro\Bundle\UserBundle\Entity\User;
use Oro\Bundle\AccountBundle\Entity\Account;
use Oro\Bundle\ContactBundle\Entity\Contact;
use Oro\Bundle\SalesBundle\Entity\Opportunity;
use Oro\Bundle\OAuth2ServerBundle\Entity\Client;
use Oro\Bundle\OrganizationBundle\Entity\Organization;

/**
 * Service pour la création automatique des entités Oro
 */
class OroEntityCreator
{
    private EntityManagerInterface $entityManager;
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ) {
        $this->entityManager = $entityManager;
        $this->passwordHasher = $passwordHasher;
    }

    /**
     * Crée un utilisateur complet avec toutes les entités associées
     */
    public function createCompleteUser(string $phoneNumber, array $additionalData = []): array
    {
        $this->entityManager->beginTransaction();

        try {
            // 1. Créer l'utilisateur
            $user = $this->createUser($phoneNumber, $additionalData);
            
            // 2. Créer l'account
            $account = $this->createAccount($user, $additionalData);
            
            // 3. Créer le contact
            $contact = $this->createContact($user, $account, $additionalData);
            
            // 4. Créer l'opportunity
            $opportunity = $this->createOpportunity($user, $account, $additionalData);
            
            // 5. Créer l'application OAuth2
            $oauthClient = $this->createOAuthClient($user);

            $this->entityManager->commit();

            return [
                'user' => $user,
                'account' => $account,
                'contact' => $contact,
                'opportunity' => $opportunity,
                'oauth_client' => $oauthClient
            ];

        } catch (\Exception $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }

    /**
     * Crée un utilisateur Oro
     */
    public function createUser(string $phoneNumber, array $additionalData = []): User
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $phoneNumber);
        $username = 'sms_user_' . $cleanPhone;
        $email = $cleanPhone . '@sms.oro.local';

        // Vérifier si l'utilisateur existe déjà
        $existingUser = $this->entityManager->getRepository(User::class)
            ->findOneBy(['username' => $username]);

        if ($existingUser) {
            return $existingUser;
        }

        $user = new User();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setFirstName($additionalData['first_name'] ?? 'User');
        $user->setLastName($additionalData['last_name'] ?? $cleanPhone);
        $user->setEnabled(true);
        $user->setPlainPassword(uniqid('sms_', true));

        // Hasher le mot de passe
        $hashedPassword = $this->passwordHasher->hashPassword($user, $user->getPlainPassword());
        $user->setPassword($hashedPassword);
        $user->setPlainPassword(null);

        // Définir l'organisation par défaut
        $organization = $this->getDefaultOrganization();
        $user->setOrganization($organization);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /**
     * Crée un Account
     */
    public function createAccount(User $user, array $additionalData = []): Account
    {
        $account = new Account();
        $account->setName($additionalData['account_name'] ?? 'Account - ' . $user->getUsername());
        $account->setOwner($user);
        $account->setOrganization($user->getOrganization());

        // Ajouter des données supplémentaires si fournies
        if (isset($additionalData['account_phone'])) {
            $account->setPrimaryPhone($additionalData['account_phone']);
        }

        $this->entityManager->persist($account);
        $this->entityManager->flush();

        return $account;
    }

    /**
     * Crée un Contact
     */
    public function createContact(User $user, Account $account, array $additionalData = []): Contact
    {
        $contact = new Contact();
        $contact->setFirstName($user->getFirstName());
        $contact->setLastName($user->getLastName());
        $contact->setOwner($user);
        $contact->setOrganization($user->getOrganization());
        
        // Ajouter l'email si disponible
        if ($user->getEmail()) {
            $contact->setPrimaryEmail($user->getEmail());
        }

        // Ajouter des données supplémentaires si fournies
        if (isset($additionalData['contact_phone'])) {
            $contact->setPrimaryPhone($additionalData['contact_phone']);
        }

        // Associer le contact à l'account
        $contact->addAccount($account);

        $this->entityManager->persist($contact);
        $this->entityManager->flush();

        return $contact;
    }

    /**
     * Crée une Opportunity
     */
    public function createOpportunity(User $user, Account $account, array $additionalData = []): Opportunity
    {
        $opportunity = new Opportunity();
        $opportunity->setName($additionalData['opportunity_name'] ?? 'Opportunity - ' . $user->getUsername());
        $opportunity->setOwner($user);
        $opportunity->setOrganization($user->getOrganization());
        $opportunity->setAccount($account);

        // Ajouter des données supplémentaires si fournies
        if (isset($additionalData['opportunity_value'])) {
            $opportunity->setBudgetAmount($additionalData['opportunity_value']);
        }

        if (isset($additionalData['opportunity_probability'])) {
            $opportunity->setProbability($additionalData['opportunity_probability']);
        }

        $this->entityManager->persist($opportunity);
        $this->entityManager->flush();

        return $opportunity;
    }

    /**
     * Crée une application OAuth2 pour l'utilisateur
     */
    public function createOAuthClient(User $user): Client
    {
        $clientIdentifier = 'sms_client_' . $user->getId();
        
        $existingClient = $this->entityManager->getRepository(Client::class)
            ->findOneBy(['identifier' => $clientIdentifier]);

        if ($existingClient) {
            return $existingClient;
        }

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

        // Configurer les scopes (permissions) pour l'API Oro
        $scopes = [
            'user:profile',
            'user:read',
            'user:write',
            'account:read',
            'account:write',
            'contact:read',
            'contact:write',
            'opportunity:read',
            'opportunity:write',
            'api:read',
            'api:write'
        ];
        $client->setScopes($scopes);

        $this->entityManager->persist($client);
        $this->entityManager->flush();

        return $client;
    }

    /**
     * Récupère l'organisation par défaut
     */
    private function getDefaultOrganization(): Organization
    {
        $organization = $this->entityManager->getRepository(Organization::class)
            ->findOneBy(['name' => 'Main']);

        if (!$organization) {
            // Créer une organisation par défaut si elle n'existe pas
            $organization = new Organization();
            $organization->setName('Main');
            $organization->setEnabled(true);
            $this->entityManager->persist($organization);
            $this->entityManager->flush();
        }

        return $organization;
    }

    /**
     * Met à jour les informations d'un utilisateur existant
     */
    public function updateUser(User $user, array $data): User
    {
        if (isset($data['first_name'])) {
            $user->setFirstName($data['first_name']);
        }
        
        if (isset($data['last_name'])) {
            $user->setLastName($data['last_name']);
        }
        
        if (isset($data['email'])) {
            $user->setEmail($data['email']);
        }

        $this->entityManager->flush();

        return $user;
    }

    /**
     * Vérifie si un utilisateur existe déjà pour un numéro de téléphone
     */
    public function userExists(string $phoneNumber): bool
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $phoneNumber);
        $username = 'sms_user_' . $cleanPhone;

        $user = $this->entityManager->getRepository(User::class)
            ->findOneBy(['username' => $username]);

        return $user !== null;
    }

    /**
     * Récupère un utilisateur existant par numéro de téléphone
     */
    public function getUserByPhone(string $phoneNumber): ?User
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $phoneNumber);
        $username = 'sms_user_' . $cleanPhone;

        return $this->entityManager->getRepository(User::class)
            ->findOneBy(['username' => $username]);
    }
}