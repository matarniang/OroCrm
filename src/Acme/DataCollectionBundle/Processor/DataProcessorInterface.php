<?php

namespace Acme\DataCollectionBundle\Processor;

/**
 * Interface pour les processeurs de données
 */
interface DataProcessorInterface
{
    /**
     * Traite les données
     *
     * @param mixed $rawData
     * @param array $options
     * @return mixed
     */
    public function process($rawData, array $options = []);

    /**
     * Vérifie si le processeur peut traiter ce type de données
     *
     * @param mixed $rawData
     * @return bool
     */
    public function supports($rawData);
}