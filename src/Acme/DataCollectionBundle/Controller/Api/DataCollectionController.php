<?php

namespace Acme\DataCollectionBundle\Controller\Api;

use Acme\DataCollectionBundle\Entity\DataCollection;
use Acme\DataCollectionBundle\Service\DataCollectionService;
use Oro\Bundle\ApiBundle\Controller\ApiController;
use Oro\Bundle\ApiBundle\Request\JsonApi\JsonApiDocumentBuilder;
use Oro\Bundle\SecurityBundle\Annotation\AclAncestor;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Contrôleur API pour la collecte de données
 *
 * @Route("/api/data-collection")
 */
class DataCollectionController extends ApiController
{
    /**
     * @var DataCollectionService
     */
    private $dataCollectionService;

    /**
     * Constructor
     *
     * @param DataCollectionService $dataCollectionService
     */
    public function __construct(DataCollectionService $dataCollectionService)
    {
        $this->dataCollectionService = $dataCollectionService;
    }

    /**
     * Collecte de nouvelles données
     *
     * @Route("/collect", methods={"POST"})
     * @AclAncestor("acme_data_collection_create")
     */
    public function collectAction(Request $request)
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (!$data) {
                return new JsonResponse([
                    'error' => 'Invalid JSON data'
                ], Response::HTTP_BAD_REQUEST);
            }

            $requiredFields = ['source', 'dataType', 'rawData'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field])) {
                    return new JsonResponse([
                        'error' => "Missing required field: {$field}"
                    ], Response::HTTP_BAD_REQUEST);
                }
            }

            $dataCollection = $this->dataCollectionService->collectData(
                $data['source'],
                $data['dataType'],
                $data['rawData'],
                $data['options'] ?? []
            );

            return new JsonResponse([
                'success' => true,
                'data' => [
                    'id' => $dataCollection->getId(),
                    'source' => $dataCollection->getSource(),
                    'dataType' => $dataCollection->getDataType(),
                    'status' => $dataCollection->getStatus(),
                    'collectedAt' => $dataCollection->getCollectedAt()->format('Y-m-d H:i:s')
                ]
            ], Response::HTTP_CREATED);

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Internal server error',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Traitement d'une donnée spécifique
     *
     * @Route("/process/{id}", methods={"POST"})
     * @AclAncestor("acme_data_collection_update")
     */
    public function processAction($id, Request $request)
    {
        try {
            $dataCollection = $this->getDoctrine()
                ->getRepository(DataCollection::class)
                ->find($id);

            if (!$dataCollection) {
                return new JsonResponse([
                    'error' => 'Data collection not found'
                ], Response::HTTP_NOT_FOUND);
            }

            $this->dataCollectionService->processData($dataCollection);

            return new JsonResponse([
                'success' => true,
                'data' => [
                    'id' => $dataCollection->getId(),
                    'status' => $dataCollection->getStatus(),
                    'processedAt' => $dataCollection->getProcessedAt() ? 
                        $dataCollection->getProcessedAt()->format('Y-m-d H:i:s') : null
                ]
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Processing failed',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Traitement en lot des données en attente
     *
     * @Route("/process-pending", methods={"POST"})
     * @AclAncestor("acme_data_collection_update")
     */
    public function processPendingAction()
    {
        try {
            $processedCount = $this->dataCollectionService->processPendingData();

            return new JsonResponse([
                'success' => true,
                'processed_count' => $processedCount
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Batch processing failed',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Récupération des données collectées
     *
     * @Route("/list", methods={"GET"})
     * @AclAncestor("acme_data_collection_view")
     */
    public function listAction(Request $request)
    {
        try {
            $criteria = [];
            
            // Filtres optionnels
            if ($request->query->has('status')) {
                $criteria['status'] = $request->query->get('status');
            }
            
            if ($request->query->has('source')) {
                $criteria['source'] = $request->query->get('source');
            }
            
            if ($request->query->has('dataType')) {
                $criteria['dataType'] = $request->query->get('dataType');
            }

            $dataCollections = $this->dataCollectionService->findData($criteria);
            
            $result = [];
            foreach ($dataCollections as $dc) {
                $result[] = [
                    'id' => $dc->getId(),
                    'source' => $dc->getSource(),
                    'dataType' => $dc->getDataType(),
                    'status' => $dc->getStatus(),
                    'collectedAt' => $dc->getCollectedAt()->format('Y-m-d H:i:s'),
                    'processedAt' => $dc->getProcessedAt() ? 
                        $dc->getProcessedAt()->format('Y-m-d H:i:s') : null,
                    'errorMessage' => $dc->getErrorMessage()
                ];
            }

            return new JsonResponse([
                'success' => true,
                'data' => $result,
                'count' => count($result)
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Failed to retrieve data',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Récupération d'une donnée spécifique
     *
     * @Route("/get/{id}", methods={"GET"})
     * @AclAncestor("acme_data_collection_view")
     */
    public function getAction($id)
    {
        try {
            $dataCollection = $this->getDoctrine()
                ->getRepository(DataCollection::class)
                ->find($id);

            if (!$dataCollection) {
                return new JsonResponse([
                    'error' => 'Data collection not found'
                ], Response::HTTP_NOT_FOUND);
            }

            return new JsonResponse([
                'success' => true,
                'data' => [
                    'id' => $dataCollection->getId(),
                    'source' => $dataCollection->getSource(),
                    'dataType' => $dataCollection->getDataType(),
                    'rawData' => $dataCollection->getRawData(),
                    'processedData' => $dataCollection->getProcessedData(),
                    'status' => $dataCollection->getStatus(),
                    'collectedAt' => $dataCollection->getCollectedAt()->format('Y-m-d H:i:s'),
                    'processedAt' => $dataCollection->getProcessedAt() ? 
                        $dataCollection->getProcessedAt()->format('Y-m-d H:i:s') : null,
                    'errorMessage' => $dataCollection->getErrorMessage()
                ]
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Failed to retrieve data',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Récupération des statistiques
     *
     * @Route("/statistics", methods={"GET"})
     * @AclAncestor("acme_data_collection_view")
     */
    public function statisticsAction()
    {
        try {
            $stats = $this->dataCollectionService->getStatistics();

            return new JsonResponse([
                'success' => true,
                'statistics' => $stats
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Failed to retrieve statistics',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Nettoyage des anciennes données
     *
     * @Route("/cleanup", methods={"POST"})
     * @AclAncestor("acme_data_collection_delete")
     */
    public function cleanupAction(Request $request)
    {
        try {
            $data = json_decode($request->getContent(), true);
            $daysToKeep = $data['daysToKeep'] ?? 30;

            $deletedCount = $this->dataCollectionService->cleanOldData($daysToKeep);

            return new JsonResponse([
                'success' => true,
                'deleted_count' => $deletedCount,
                'days_kept' => $daysToKeep
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => 'Cleanup failed',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}