<?php

namespace Acme\DataCollectionBundle\Processor;

use Psr\Log\LoggerInterface;

/**
 * Processeur pour les données CSV
 */
class CsvProcessor implements DataProcessorInterface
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
            $delimiter = $options['delimiter'] ?? ',';
            $enclosure = $options['enclosure'] ?? '"';
            $escape = $options['escape'] ?? '\\';

            $lines = explode("\n", $rawData);
            if (empty($lines)) {
                return [];
            }

            $headers = str_getcsv(array_shift($lines), $delimiter, $enclosure, $escape);
            $data = [];

            foreach ($lines as $line) {
                if (empty(trim($line))) {
                    continue;
                }

                $values = str_getcsv($line, $delimiter, $enclosure, $escape);
                if (count($values) === count($headers)) {
                    $data[] = array_combine($headers, $values);
                }
            }

            $this->logger->info('CSV data processed successfully', [
                'rows_count' => count($data),
                'columns_count' => count($headers)
            ]);

            return [
                'type' => 'csv',
                'headers' => $headers,
                'data' => $data,
                'metadata' => [
                    'rows_count' => count($data),
                    'columns_count' => count($headers),
                    'processed_at' => date('Y-m-d H:i:s')
                ]
            ];

        } catch (\Exception $e) {
            $this->logger->error('Error processing CSV data', [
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

        // Vérification simple : présence de virgules et de retours à la ligne
        return strpos($rawData, ',') !== false && strpos($rawData, "\n") !== false;
    }
}