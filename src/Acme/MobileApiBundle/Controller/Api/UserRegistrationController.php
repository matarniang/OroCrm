<?php

namespace Acme\MobileApiBundle\Controller\Api;

use Acme\MobileApiBundle\Service\UserRegistrationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class UserRegistrationController extends AbstractController
{
    private UserRegistrationService $userRegistrationService;

    public function __construct(UserRegistrationService $userRegistrationService)
    {
        $this->userRegistrationService = $userRegistrationService;
    }

    /**
     * @Route("/register", name="acme_mobile_api_register", methods={"POST"})
     */
    public function register(Request $request): JsonResponse
    {
        // Récupérer les données JSON
        $data = json_decode($request->getContent(), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Invalid JSON data'
            ], 400);
        }

        // Utiliser le service pour enregistrer l'utilisateur
        $result = $this->userRegistrationService->registerUser($data);

        return new JsonResponse([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => $result['data'] ?? null
        ], $result['status_code']);
    }
}