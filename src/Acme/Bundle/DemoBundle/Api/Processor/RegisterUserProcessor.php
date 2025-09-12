<?php

namespace Acme\Bundle\DemoBundle\Api\Processor;

use Acme\Bundle\DemoBundle\Api\Model\User;
use Oro\Bundle\UserBundle\Entity\User as OroUser;
use Oro\Bundle\UserBundle\Entity\Role;
use Oro\Bundle\UserBundle\Entity\UserManager;
use Oro\Component\ChainProcessor\ContextInterface;
use Oro\Component\ChainProcessor\ProcessorInterface;
use Oro\Bundle\ApiBundle\Processor\Create\CreateContext;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Processeur pour gérer l'inscription d'un nouvel utilisateur système
 */
class RegisterUserProcessor implements ProcessorInterface
{
    private UserPasswordHasherInterface $passwordHasher;
    private EntityManagerInterface $entityManager;
    private UserManager $userManager;
    private LoggerInterface $logger;

    public function __construct(
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        UserManager $userManager,
        LoggerInterface $logger
    ) {
        $this->passwordHasher = $passwordHasher;
        $this->entityManager = $entityManager;
        $this->userManager = $userManager;
        $this->logger = $logger;
    }

    public function process(ContextInterface $context): void
    {
        /** @var CreateContext $context */
        if (!$context instanceof CreateContext) {
            return;
        }

        /** @var User $userModel */
        $userModel = $context->getResult();
        if (!$userModel instanceof User) {
            return;
        }

        try {
            // Vérifier si l'username existe déjà
            $existingUserByUsername = $this->userManager->findUserByUsername($userModel->getUsername());
            if ($existingUserByUsername) {
                $context->addError('Un utilisateur avec ce nom d\'utilisateur existe déjà.');
                return;
            }

            // Vérifier si l'email existe déjà
            $existingUserByEmail = $this->userManager->findUserByEmail($userModel->getEmail());
            if ($existingUserByEmail) {
                $context->addError('Un utilisateur avec cet email existe déjà.');
                return;
            }

            // Créer le nouvel utilisateur Oro
            $oroUser = new OroUser();
            $oroUser->setUsername($userModel->getUsername());
            $oroUser->setEmail($userModel->getEmail());
            $oroUser->setFirstName($userModel->getFirstName());
            $oroUser->setLastName($userModel->getLastName());
            $oroUser->setPhone($userModel->getPhone());
            $oroUser->setJobTitle($userModel->getJobTitle());
            $oroUser->setDepartment($userModel->getDepartment());
            $oroUser->setEnabled($userModel->getEnabled() ?? true);

            // Hasher le mot de passe
            $hashedPassword = $this->passwordHasher->hashPassword($oroUser, $userModel->getPassword());
            $oroUser->setPassword($hashedPassword);

            // Assigner le rôle par défaut (ROLE_USER)
            $defaultRole = $this->entityManager->getRepository(Role::class)
                ->findOneBy(['role' => 'ROLE_USER']);
            if ($defaultRole) {
                $oroUser->addUserRole($defaultRole);
            }

            // Sauvegarder l'utilisateur
            $this->userManager->updateUser($oroUser);

            $this->logger->info('Nouvel utilisateur système enregistré via API', [
                'username' => $userModel->getUsername(),
                'email' => $userModel->getEmail(),
                'user_id' => $oroUser->getId()
            ]);

            // Retourner les informations de l'utilisateur créé
            $userModel->setUsername($oroUser->getUsername());
            $userModel->setEmail($oroUser->getEmail());
            $userModel->setFirstName($oroUser->getFirstName());
            $userModel->setLastName($oroUser->getLastName());
            $userModel->setPhone($oroUser->getPhone());
            $userModel->setJobTitle($oroUser->getJobTitle());
            $userModel->setDepartment($oroUser->getDepartment());
            $userModel->setEnabled($oroUser->isEnabled());
            $userModel->setPassword(null); // Ne pas retourner le mot de passe

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de l\'inscription utilisateur via API', [
                'username' => $userModel->getUsername(),
                'email' => $userModel->getEmail(),
                'error' => $e->getMessage()
            ]);
            $context->addError('Une erreur est survenue lors de l\'inscription de l\'utilisateur.');
        }
    }
}