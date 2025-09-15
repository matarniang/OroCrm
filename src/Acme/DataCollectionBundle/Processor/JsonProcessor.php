<?php

namespace Acme\DataCollectionBundle\Processor;

use Psr\Log\LoggerInterface;

/**
 * Processeur pour les données JSON
 */
class JsonProcessor implements DataProcessorInterface
{
    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Constructor
     *
     * @param LoggerInterface $logger
     */
    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * {@inheritdoc}
     */
    public function process($rawData, array $options = [])
    {
        try {
            $decoded = json_decode($rawData, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \InvalidArgumentException('Invalid JSON: ' . json_last_error_msg());
            }

            $result = [
                'type' => 'json',
                'data' => $decoded,
                'metadata' => [
                    'processed_at' => date('Y-m-d H:i:s')
                ]
            ];

            // Analyse des données pour ajouter des métadonnées
            if (is_array($decoded)) {
                $result['metadata']['is_array'] = true;
                $result['metadata']['count'] = count($decoded);
                
                if (!empty($decoded)) {
                    $result['metadata']['keys'] = array_keys($decoded);
                    
                    // Si c'est un tableau indexé, vérifier la structure
                    if (array_keys($decoded) === range(0, count($decoded) - 1)) {
                        $result['metadata']['is_indexed_array'] = true;
                        $result['metadata']['first_item_keys'] = is_array($decoded[0]) ? array_keys($decoded[0]) : [];
                    }
                }
            } else {
                $result['metadata']['is_array'] = false;
                $result['metadata']['data_type'] = gettype($decoded);
            }

            $this->logger->info('JSON data processed successfully', [
                'data_type' => gettype($decoded),
                'is_array' => is_array($decoded),
                'count' => is_array($decoded) ? count($decoded) : 1
            ]);

            return $result;

        } catch (\Exception $e) {
            $this->logger->error('Error processing JSON data', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function supports($rawData)
    {
        if (!is_string($rawData)) {
            return false;
        }

        $decoded = json_decode($rawData, true);
        return json_last_error() === JSON_ERROR_NONE;
    }
}