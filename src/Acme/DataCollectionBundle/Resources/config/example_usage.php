<?php

/**
 * Exemple d'utilisation du module de collecte de données
 * 
 * Ce fichier montre comment utiliser le module de collecte de données
 * dans votre application OroCRM.
 */

use Acme\DataCollectionBundle\Service\DataCollectionService;

// Exemple 1: Collecte de données via API REST
function collectDataViaApi()
{
    // Données à collecter
    $data = [
        'source' => 'external_api',
        'dataType' => 'customer_data',
        'rawData' => json_encode([
            'customer_id' => 123,
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '+1234567890'
        ]),
        'options' => [
            'metadata' => [
                'api_version' => '1.0',
                'collected_by' => 'system'
            ]
        ]
    ];

    // Envoi via cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://your-orocrm-instance.com/api/data-collection/collect');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer YOUR_API_TOKEN'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

// Exemple 2: Collecte de données CSV
function collectCsvData()
{
    $csvData = "name,email,phone,company
John Doe,john@example.com,+1234567890,Acme Corp
Jane Smith,jane@example.com,+0987654321,Tech Inc";

    $data = [
        'source' => 'csv_import',
        'dataType' => 'csv',
        'rawData' => $csvData,
        'options' => [
            'delimiter' => ',',
            'enclosure' => '"'
        ]
    ];

    // Envoi via cURL
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://your-orocrm-instance.com/api/data-collection/collect');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer YOUR_API_TOKEN'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

// Exemple 3: Utilisation du service directement dans OroCRM
function useDataCollectionService(DataCollectionService $service)
{
    // Collecte de données
    $dataCollection = $service->collectData(
        'manual_entry',
        'json',
        json_encode(['key' => 'value']),
        ['metadata' => ['entry_method' => 'manual']]
    );

    // Traitement des données
    $processed = $service->processData($dataCollection);

    // Récupération des statistiques
    $stats = $service->getStatistics();

    return [
        'collected_id' => $dataCollection->getId(),
        'processed' => $processed,
        'statistics' => $stats
    ];
}

// Exemple 4: Traitement en lot
function batchProcessData(DataCollectionService $service)
{
    // Traitement de toutes les données en attente
    $processedCount = $service->processPendingData();
    
    return $processedCount;
}

// Exemple 5: Nettoyage des anciennes données
function cleanupOldData(DataCollectionService $service)
{
    // Supprimer les données traitées de plus de 30 jours
    $deletedCount = $service->cleanOldData(30);
    
    return $deletedCount;
}

// Exemple 6: Récupération de données avec filtres
function getFilteredData(DataCollectionService $service)
{
    // Récupérer les données par statut
    $pendingData = $service->findData(['status' => 'pending']);
    
    // Récupérer les données par source
    $apiData = $service->findData(['source' => 'external_api']);
    
    return [
        'pending' => $pendingData,
        'api_data' => $apiData
    ];
}

// Exemple 7: Configuration pour un webhook
function webhookHandler($requestData)
{
    // Validation des données reçues
    $requiredFields = ['source', 'dataType', 'rawData'];
    foreach ($requiredFields as $field) {
        if (!isset($requestData[$field])) {
            return [
                'error' => "Missing required field: {$field}",
                'status' => 400
            ];
        }
    }

    // Traitement des données
    $data = [
        'source' => $requestData['source'],
        'dataType' => $requestData['dataType'],
        'rawData' => $requestData['rawData'],
        'options' => $requestData['options'] ?? []
    ];

    // Envoi vers l'API de collecte
    return collectDataViaApi($data);
}

// Exemple 8: Intégration avec un système externe
function integrateWithExternalSystem()
{
    // Collecte de données depuis une API externe
    $externalData = file_get_contents('https://api.external-system.com/data');
    
    $data = [
        'source' => 'external_system_api',
        'dataType' => 'json',
        'rawData' => $externalData,
        'options' => [
            'metadata' => [
                'external_api_url' => 'https://api.external-system.com/data',
                'collected_at' => date('Y-m-d H:i:s')
            ]
        ]
    ];

    return collectDataViaApi($data);
}

// Exemple 9: Collecte de données depuis un formulaire web
function collectFromWebForm($formData)
{
    $data = [
        'source' => 'web_form',
        'dataType' => 'form_data',
        'rawData' => json_encode($formData),
        'options' => [
            'metadata' => [
                'form_name' => 'contact_form',
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]
        ]
    ];

    return collectDataViaApi($data);
}

// Exemple 10: Monitoring et alertes
function monitorDataCollection()
{
    // Récupération des statistiques
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://your-orocrm-instance.com/api/data-collection/statistics');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer YOUR_API_TOKEN'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    $stats = json_decode($response, true);

    // Vérification des seuils
    if (isset($stats['statistics']['error']) && $stats['statistics']['error'] > 10) {
        // Envoyer une alerte
        error_log('ALERT: Too many errors in data collection: ' . $stats['statistics']['error']);
    }

    if (isset($stats['statistics']['pending']) && $stats['statistics']['pending'] > 100) {
        // Déclencher le traitement en lot
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://your-orocrm-instance.com/api/data-collection/process-pending');
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer YOUR_API_TOKEN'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        
        $response = curl_exec($ch);
        curl_close($ch);
    }

    return $stats;
}