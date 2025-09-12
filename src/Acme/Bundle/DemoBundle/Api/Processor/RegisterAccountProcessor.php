<?php

namespace Acme\Bundle\DemoBundle\Api\Processor;

use Acme\Bundle\DemoBundle\Api\Model\Account;
use Oro\Bundle\CustomerBundle\Entity\CustomerUser;
use Oro\Bundle\CustomerBundle\Entity\Customer;
use Oro\Bundle\CustomerBundle\Entity\CustomerUserRole;
use Oro\Bundle\CustomerBundle\Entity\CustomerGroup;
use Oro\Bundle\CustomerBundle\Entity\CustomerUserManager;
use Oro\Bundle\CustomerBundle\Entity\CustomerManager;
use Oro\Component\ChainProcessor\ContextInterface;
use Oro\Component\ChainProcessor\ProcessorInterface;
use Oro\Bundle\ApiBundle\Processor\Create\CreateContext;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Processeur pour gérer l'inscription d'un nouveau compte utilisateur
 */
class RegisterAccountProcessor implements ProcessorInterface
{
    private UserPasswordHasherInterface $passwordHasher;
    private EntityManagerInterface $entityManager;
    private CustomerUserManager $customerUserManager;
    private CustomerManager $customerManager;
    private LoggerInterface $logger;

    public function __construct(
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        CustomerUserManager $customerUserManager,
        CustomerManager $customerManager,
        LoggerInterface $logger
    ) {
        $this->passwordHasher = $passwordHasher;
        $this->entityManager = $entityManager;
        $this->customerUserManager = $customerUserManager;
        $this->customerManager = $customerManager;
        $this->logger = $logger;
    }

    public function process(ContextInterface $context): void
    {
        /** @var CreateContext $context */
        if (!$context instanceof CreateContext) {
            return;
        }

        /** @var Account $account */
        $account = $context->getResult();
        if (!$account instanceof Account) {
            return;
        }

        try {
            // Vérifier si l'email existe déjà
            $existingUser = $this->customerUserManager->findUserByEmail($account->getEmail());
            if ($existingUser) {
                $context->addError('Un utilisateur avec cet email existe déjà.');
                return;
            }

            // Créer ou récupérer le customer
            $customer = $this->createOrGetCustomer($account);

            // Créer le CustomerUser
            $customerUser = new CustomerUser();
            $customerUser->setCustomer($customer);
            $customerUser->setEmail($account->getEmail());
            $customerUser->setFirstName($account->getFirstName());
            $customerUser->setLastName($account->getLastName());
            $customerUser->setPhone($account->getPhone());
            $customerUser->setEnabled(true);
            $customerUser->setIsGuest(false);

            // Hasher le mot de passe
            $hashedPassword = $this->passwordHasher->hashPassword($customerUser, $account->getPassword());
            $customerUser->setPassword($hashedPassword);

            // Assigner le rôle par défaut
            $defaultRole = $this->entityManager->getRepository(CustomerUserRole::class)
                ->findOneBy(['role' => 'ROLE_FRONTEND_USER']);
            if ($defaultRole) {
                $customerUser->addUserRole($defaultRole);
            }

            // Sauvegarder l'utilisateur
            $this->customerUserManager->updateUser($customerUser);

            $this->logger->info('Nouvel utilisateur enregistré via API', [
                'email' => $account->getEmail(),
                'customer_id' => $customer->getId()
            ]);

            // Retourner les informations de l'utilisateur créé
            $account->setEmail($customerUser->getEmail());
            $account->setFirstName($customerUser->getFirstName());
            $account->setLastName($customerUser->getLastName());
            $account->setPhone($customerUser->getPhone());
            $account->setPassword(null); // Ne pas retourner le mot de passe

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de l\'inscription via API', [
                'email' => $account->getEmail(),
                'error' => $e->getMessage()
            ]);
            $context->addError('Une erreur est survenue lors de l\'inscription.');
        }
    }

    private function createOrGetCustomer(Account $account): Customer
    {
        // Chercher un customer existant par email
        $customer = $this->customerManager->findCustomerByEmail($account->getEmail());
        
        if (!$customer) {
            // Créer un nouveau customer
            $customer = new Customer();
            $customer->setName($account->getCompany() ?: $account->getFirstName() . ' ' . $account->getLastName());
            $customer->setEmail($account->getEmail());
            $customer->setPhone($account->getPhone());
            $customer->setEnabled(true);

            // Assigner le groupe par défaut
            $defaultGroup = $this->entityManager->getRepository(CustomerGroup::class)
                ->findOneBy(['name' => 'General']);
            if ($defaultGroup) {
                $customer->setGroup($defaultGroup);
            }

            $this->entityManager->persist($customer);
            $this->entityManager->flush();
        }

        return $customer;
    }
}