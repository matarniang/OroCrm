<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Security;

/**
 * Controller pour les endpoints utilisateur protégés
 */
class MobileUserController extends AbstractController
{
    private Security $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    /**
     * Endpoint pour obtenir le profil de l'utilisateur connecté
     * 
     * @Route("/api/mobile/profile", name="mobile_profile", methods={"GET"})
     */
    public function getProfile(): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Utilisateur non authentifié'
            ], 401);
        }

        return new JsonResponse([
            'success' => true,
            'user' => [
                'id' => $user->getId(),
                'username' => $user->getUsername(),
                'email' => $user->getEmail(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'enabled' => $user->isEnabled(),
                'createdAt' => $user->getCreatedAt() ? $user->getCreatedAt()->format('Y-m-d H:i:s') : null,
                'updatedAt' => $user->getUpdatedAt() ? $user->getUpdatedAt()->format('Y-m-d H:i:s') : null
            ]
        ]);
    }

    /**
     * Endpoint pour mettre à jour le profil de l'utilisateur
     * 
     * @Route("/api/mobile/profile", name="mobile_update_profile", methods={"PUT"})
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Utilisateur non authentifié'
            ], 401);
        }

        try {
            $data = json_decode($request->getContent(), true);
            
            if (!$data) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Données JSON invalides'
                ], 400);
            }

            // Mettre à jour les champs si fournis
            if (isset($data['firstName'])) {
                $user->setFirstName($data['firstName']);
            }
            
            if (isset($data['lastName'])) {
                $user->setLastName($data['lastName']);
            }
            
            if (isset($data['email'])) {
                $user->setEmail($data['email']);
            }

            $this->getDoctrine()->getManager()->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Profil mis à jour avec succès',
                'user' => [
                    'id' => $user->getId(),
                    'username' => $user->getUsername(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName()
                ]
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Endpoint pour changer le mot de passe
     * 
     * @Route("/api/mobile/change-password", name="mobile_change_password", methods={"POST"})
     */
    public function changePassword(Request $request): JsonResponse
    {
        $user = $this->security->getUser();
        
        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Utilisateur non authentifié'
            ], 401);
        }

        try {
            $data = json_decode($request->getContent(), true);
            
            if (!$data || !isset($data['currentPassword']) || !isset($data['newPassword'])) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Mot de passe actuel et nouveau mot de passe requis'
                ], 400);
            }

            // Vérifier le mot de passe actuel
            $passwordHasher = $this->container->get('security.user_password_hasher');
            if (!$passwordHasher->isPasswordValid($user, $data['currentPassword'])) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Mot de passe actuel incorrect'
                ], 400);
            }

            // Valider le nouveau mot de passe
            if (strlen($data['newPassword']) < 6) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Le nouveau mot de passe doit contenir au moins 6 caractères'
                ], 400);
            }

            // Mettre à jour le mot de passe
            $hashedPassword = $passwordHasher->hashPassword($user, $data['newPassword']);
            $user->setPassword($hashedPassword);

            $this->getDoctrine()->getManager()->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Mot de passe modifié avec succès'
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du changement de mot de passe: ' . $e->getMessage()
            ], 500);
        }
    }
}