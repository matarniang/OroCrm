<?php

namespace Acme\DataCollectionBundle\Processor;

use Psr\Log\LoggerInterface;

/**
 * Processeur pour les données XML
 */
class XmlProcessor implements DataProcessorInterface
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
            // Supprimer les espaces et caractères de contrôle
            $rawData = trim($rawData);
            
            // Vérifier si c'est du XML valide
            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($rawData);
            
            if ($xml === false) {
                $errors = libxml_get_errors();
                $errorMessages = array_map(function($error) {
                    return $error->message;
                }, $errors);
                
                throw new \InvalidArgumentException('Invalid XML: ' . implode(', ', $errorMessages));
            }

            // Convertir en tableau
            $array = json_decode(json_encode($xml), true);

            $result = [
                'type' => 'xml',
                'data' => $array,
                'metadata' => [
                    'root_element' => $xml->getName(),
                    'processed_at' => date('Y-m-d H:i:s')
                ]
            ];

            // Analyse de la structure XML
            if (is_array($array)) {
                $result['metadata']['elements_count'] = count($array);
                $result['metadata']['keys'] = array_keys($array);
            }

            $this->logger->info('XML data processed successfully', [
                'root_element' => $xml->getName(),
                'elements_count' => is_array($array) ? count($array) : 1
            ]);

            return $result;

        } catch (\Exception $e) {
            $this->logger->error('Error processing XML data', [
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

        $rawData = trim($rawData);
        
        // Vérification simple : commence par < et contient des balises XML
        if (strpos($rawData, '<') !== 0) {
            return false;
        }

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($rawData);
        $isValid = $xml !== false;
        libxml_clear_errors();

        return $isValid;
    }
}