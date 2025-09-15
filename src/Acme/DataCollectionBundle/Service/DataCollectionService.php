<?php

namespace Acme\DataCollectionBundle\Service;

use Acme\DataCollectionBundle\Entity\DataCollection;
use Acme\DataCollectionBundle\Entity\Repository\DataCollectionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Service pour la collecte et le traitement des données
 */
class DataCollectionService
{
    /**
     * @var EntityManagerInterface
     */
    private $entityManager;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var DataCollectionRepository
     */
    private $repository;

    /**
     * Constructor
     *
     * @param EntityManagerInterface $entityManager
     * @param LoggerInterface $logger
     */
    public function __construct(EntityManagerInterface $entityManager, LoggerInterface $logger)
    {
        $this->entityManager = $entityManager;
        $this->logger = $logger;
        $this->repository = $entityManager->getRepository(DataCollection::class);
    }

    /**
     * Collecte des données depuis une source externe
     *
     * @param string $source
     * @param string $dataType
     * @param mixed $rawData
     * @param array $options
     * @return DataCollection
     */
    public function collectData($source, $dataType, $rawData, array $options = [])
    {
        try {
            $dataCollection = new DataCollection();
            $dataCollection->setSource($source);
            $dataCollection->setDataType($dataType);
            $dataCollection->setRawData($this->serializeData($rawData));
            $dataCollection->setStatus('pending');

            // Ajouter des métadonnées si fournies
            if (isset($options['metadata'])) {
                $dataCollection->setProcessedData($this->serializeData($options['metadata']));
            }

            $this->entityManager->persist($dataCollection);
            $this->entityManager->flush();

            $this->logger->info('Données collectées avec succès', [
                'id' => $dataCollection->getId(),
                'source' => $source,
                'dataType' => $dataType
            ]);

            return $dataCollection;

        } catch (\Exception $e) {
            $this->logger->error('Erreur lors de la collecte de données', [
                'source' => $source,
                'dataType' => $dataType,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Traite les données en attente
     *
     * @param DataCollection $dataCollection
     * @param callable $processor
     * @return DataCollection
     */
    public function processData(DataCollection $dataCollection, callable $processor = null)
    {
        try {
            $dataCollection->setStatus('processing');
            $this->entityManager->flush();

            $rawData = $this->unserializeData($dataCollection->getRawData());
            
            // Utiliser le processeur personnalisé ou le processeur par défaut
            if ($processor) {
                $processedData = $processor($rawData);
            } else {
                $processedData = $this->defaultProcessor($rawData);
            }

            $dataCollection->setProcessedData($this->serializeData($processedData));
            $dataCollection->setStatus('processed');
            $dataCollection->setProcessedAt(new \DateTime());
            $dataCollection->setErrorMessage(null);

            $this->entityManager->flush();

            $this->logger->info('Données traitées avec succès', [
                'id' => $dataCollection->getId(),
                'source' => $dataCollection->getSource()
            ]);

            return $dataCollection;

        } catch (\Exception $e) {
            $dataCollection->setStatus('error');
            $dataCollection->setErrorMessage($e->getMessage());
            $this->entityManager->flush();

            $this->logger->error('Erreur lors du traitement des données', [
                'id' => $dataCollection->getId(),
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * Traite toutes les données en attente
     *
     * @param callable $processor
     * @return int Nombre de données traitées
     */
    public function processPendingData(callable $processor = null)
    {
        $pendingData = $this->repository->findPendingData();
        $processedCount = 0;

        foreach ($pendingData as $dataCollection) {
            try {
                $this->processData($dataCollection, $processor);
                $processedCount++;
            } catch (\Exception $e) {
                $this->logger->error('Erreur lors du traitement en lot', [
                    'id' => $dataCollection->getId(),
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $processedCount;
    }

    /**
     * Récupère les statistiques de collecte
     *
     * @return array
     */
    public function getStatistics()
    {
        $statusCounts = $this->repository->countByStatus();
        $stats = [];

        foreach ($statusCounts as $statusCount) {
            $stats[$statusCount['status']] = $statusCount['count'];
        }

        return $stats;
    }

    /**
     * Récupère les données par critères
     *
     * @param array $criteria
     * @return array
     */
    public function findData(array $criteria = [])
    {
        return $this->repository->findBy($criteria);
    }

    /**
     * Nettoie les anciennes données
     *
     * @param int $daysToKeep
     * @return int Nombre de données supprimées
     */
    public function cleanOldData($daysToKeep = 30)
    {
        $cutoffDate = new \DateTime("-{$daysToKeep} days");
        
        $qb = $this->repository->createQueryBuilder('dc');
        $qb->delete()
           ->where('dc.collectedAt < :cutoffDate')
           ->andWhere('dc.status = :status')
           ->setParameter('cutoffDate', $cutoffDate)
           ->setParameter('status', 'processed');

        $deletedCount = $qb->getQuery()->execute();

        $this->logger->info('Nettoyage des anciennes données terminé', [
            'deleted_count' => $deletedCount,
            'cutoff_date' => $cutoffDate->format('Y-m-d H:i:s')
        ]);

        return $deletedCount;
    }

    /**
     * Processeur par défaut
     *
     * @param mixed $rawData
     * @return array
     */
    private function defaultProcessor($rawData)
    {
        // Processeur simple qui structure les données
        if (is_string($rawData)) {
            // Tentative de décodage JSON
            $decoded = json_decode($rawData, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
            
            // Tentative de décodage CSV
            $lines = explode("\n", $rawData);
            if (count($lines) > 1) {
                $headers = str_getcsv($lines[0]);
                $data = [];
                
                for ($i = 1; $i < count($lines); $i++) {
                    if (!empty(trim($lines[$i]))) {
                        $values = str_getcsv($lines[$i]);
                        $data[] = array_combine($headers, $values);
                    }
                }
                
                return $data;
            }
        }

        return ['raw_data' => $rawData, 'processed_at' => date('Y-m-d H:i:s')];
    }

    /**
     * Sérialise les données
     *
     * @param mixed $data
     * @return string
     */
    private function serializeData($data)
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }

    /**
     * Désérialise les données
     *
     * @param string $data
     * @return mixed
     */
    private function unserializeData($data)
    {
        $decoded = json_decode($data, true);
        return $decoded !== null ? $decoded : $data;
    }
}