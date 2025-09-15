<?php

namespace Acme\DataCollectionBundle\Entity\Repository;

use Doctrine\ORM\EntityRepository;

/**
 * Repository pour l'entité DataCollection
 */
class DataCollectionRepository extends EntityRepository
{
    /**
     * Trouve les données par statut
     *
     * @param string $status
     * @return array
     */
    public function findByStatus($status)
    {
        return $this->createQueryBuilder('dc')
            ->where('dc.status = :status')
            ->setParameter('status', $status)
            ->orderBy('dc.collectedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les données par source
     *
     * @param string $source
     * @return array
     */
    public function findBySource($source)
    {
        return $this->createQueryBuilder('dc')
            ->where('dc.source = :source')
            ->setParameter('source', $source)
            ->orderBy('dc.collectedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les données par type
     *
     * @param string $dataType
     * @return array
     */
    public function findByDataType($dataType)
    {
        return $this->createQueryBuilder('dc')
            ->where('dc.dataType = :dataType')
            ->setParameter('dataType', $dataType)
            ->orderBy('dc.collectedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les données en attente de traitement
     *
     * @return array
     */
    public function findPendingData()
    {
        return $this->findByStatus('pending');
    }

    /**
     * Trouve les données traitées avec succès
     *
     * @return array
     */
    public function findProcessedData()
    {
        return $this->findByStatus('processed');
    }

    /**
     * Trouve les données en erreur
     *
     * @return array
     */
    public function findErrorData()
    {
        return $this->findByStatus('error');
    }

    /**
     * Compte les données par statut
     *
     * @return array
     */
    public function countByStatus()
    {
        return $this->createQueryBuilder('dc')
            ->select('dc.status, COUNT(dc.id) as count')
            ->groupBy('dc.status')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les données collectées dans une période
     *
     * @param \DateTime $startDate
     * @param \DateTime $endDate
     * @return array
     */
    public function findByDateRange(\DateTime $startDate, \DateTime $endDate)
    {
        return $this->createQueryBuilder('dc')
            ->where('dc.collectedAt >= :startDate')
            ->andWhere('dc.collectedAt <= :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('dc.collectedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}