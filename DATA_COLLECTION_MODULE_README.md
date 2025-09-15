# Module de Collecte de Données pour OroCRM

Ce module permet d'intégrer un système de collecte de données dans votre application OroCRM. Il offre une API REST complète pour collecter, traiter et gérer des données provenant de diverses sources.

## Fonctionnalités

- ✅ **Collecte de données** : API REST pour recevoir des données de sources externes
- ✅ **Traitement automatique** : Processeurs spécialisés pour CSV, JSON, XML
- ✅ **Gestion des statuts** : Suivi du cycle de vie des données (pending, processing, processed, error)
- ✅ **API REST complète** : Endpoints pour toutes les opérations
- ✅ **Statistiques** : Tableaux de bord et métriques
- ✅ **Nettoyage automatique** : Suppression des anciennes données
- ✅ **Sécurité** : Intégration avec le système ACL d'OroCRM

## Installation

### 1. Enregistrement du Bundle

Le bundle est déjà enregistré dans `src/AppKernel.php` :

```php
new Acme\DataCollectionBundle\AcmeDataCollectionBundle(),
```

### 2. Mise à jour de la base de données

```bash
php bin/console oro:platform:update
```

### 3. Installation des assets

```bash
php bin/console oro:assets:install
```

## Utilisation

### API Endpoints

#### Collecte de données
```http
POST /api/data-collection/collect
Content-Type: application/json
Authorization: Bearer YOUR_TOKEN

{
    "source": "external_api",
    "dataType": "customer_data",
    "rawData": "{\"customer_id\": 123, \"name\": \"John Doe\"}",
    "options": {
        "metadata": {
            "api_version": "1.0"
        }
    }
}
```

#### Traitement d'une donnée
```http
POST /api/data-collection/process/123
Authorization: Bearer YOUR_TOKEN
```

#### Traitement en lot
```http
POST /api/data-collection/process-pending
Authorization: Bearer YOUR_TOKEN
```

#### Liste des données
```http
GET /api/data-collection/list?status=pending&source=external_api
Authorization: Bearer YOUR_TOKEN
```

#### Récupération d'une donnée
```http
GET /api/data-collection/get/123
Authorization: Bearer YOUR_TOKEN
```

#### Statistiques
```http
GET /api/data-collection/statistics
Authorization: Bearer YOUR_TOKEN
```

#### Nettoyage des données
```http
POST /api/data-collection/cleanup
Content-Type: application/json
Authorization: Bearer YOUR_TOKEN

{
    "daysToKeep": 30
}
```

### Utilisation du Service

```php
use Acme\DataCollectionBundle\Service\DataCollectionService;

// Injection du service
public function __construct(DataCollectionService $dataCollectionService)
{
    $this->dataCollectionService = $dataCollectionService;
}

// Collecte de données
$dataCollection = $this->dataCollectionService->collectData(
    'manual_entry',
    'json',
    json_encode(['key' => 'value']),
    ['metadata' => ['entry_method' => 'manual']]
);

// Traitement des données
$processed = $this->dataCollectionService->processData($dataCollection);

// Traitement en lot
$processedCount = $this->dataCollectionService->processPendingData();

// Statistiques
$stats = $this->dataCollectionService->getStatistics();
```

## Types de Données Supportés

### 1. JSON
```json
{
    "source": "api",
    "dataType": "json",
    "rawData": "{\"name\": \"John\", \"age\": 30}"
}
```

### 2. CSV
```json
{
    "source": "import",
    "dataType": "csv",
    "rawData": "name,email,phone\nJohn,john@example.com,+1234567890",
    "options": {
        "delimiter": ",",
        "enclosure": "\""
    }
}
```

### 3. XML
```json
{
    "source": "xml_feed",
    "dataType": "xml",
    "rawData": "<customers><customer><name>John</name><email>john@example.com</email></customer></customers>"
}
```

## Processeurs de Données

Le module inclut des processeurs spécialisés :

- **CsvProcessor** : Traite les données CSV avec options de délimiteur
- **JsonProcessor** : Traite et valide les données JSON
- **XmlProcessor** : Parse et convertit les données XML

### Créer un Processeur Personnalisé

```php
<?php

namespace Acme\DataCollectionBundle\Processor;

use Acme\DataCollectionBundle\Processor\DataProcessorInterface;

class CustomProcessor implements DataProcessorInterface
{
    public function process($rawData, array $options = [])
    {
        // Votre logique de traitement
        return $processedData;
    }

    public function supports($rawData)
    {
        // Vérifier si ce processeur peut traiter ces données
        return true; // ou false
    }
}
```

## Configuration

### Services (services.yml)

```yaml
services:
    acme_data_collection.service.data_collection:
        class: Acme\DataCollectionBundle\Service\DataCollectionService
        arguments:
            - '@doctrine.orm.entity_manager'
            - '@logger'
        public: true
```

### Routing

Le routing est configuré dans :
- `Resources/config/routing.yml`
- `Resources/config/routing/api.yml`

## Sécurité

Le module utilise le système ACL d'OroCRM :

- `acme_data_collection_create` : Création de données
- `acme_data_collection_view` : Consultation des données
- `acme_data_collection_update` : Modification des données
- `acme_data_collection_delete` : Suppression des données

## Exemples d'Intégration

### 1. Webhook pour collecte automatique

```php
// webhook.php
$data = json_decode(file_get_contents('php://input'), true);

$payload = [
    'source' => 'webhook',
    'dataType' => 'json',
    'rawData' => json_encode($data),
    'options' => [
        'metadata' => [
            'ip' => $_SERVER['REMOTE_ADDR'],
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://your-orocrm.com/api/data-collection/collect');
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer YOUR_TOKEN'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
curl_close($ch);
```

### 2. Collecte depuis un formulaire web

```javascript
// script.js
document.getElementById('data-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    fetch('/api/data-collection/collect', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Authorization': 'Bearer ' + token
        },
        body: JSON.stringify({
            source: 'web_form',
            dataType: 'form_data',
            rawData: JSON.stringify(data),
            options: {
                metadata: {
                    form_name: 'contact_form',
                    timestamp: new Date().toISOString()
                }
            }
        })
    })
    .then(response => response.json())
    .then(result => {
        console.log('Data collected:', result);
    });
});
```

### 3. Collecte programmée (Cron)

```bash
# collect_data.sh
#!/bin/bash

# Collecte de données depuis une API externe
curl -X POST "https://your-orocrm.com/api/data-collection/collect" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "source": "scheduled_collection",
    "dataType": "api_data",
    "rawData": "'$(curl -s "https://external-api.com/data")'",
    "options": {
      "metadata": {
        "scheduled_at": "'$(date)'"
      }
    }
  }'
```

## Monitoring et Maintenance

### Statistiques

```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  https://your-orocrm.com/api/data-collection/statistics
```

### Nettoyage automatique

```bash
# Supprimer les données de plus de 30 jours
curl -X POST "https://your-orocrm.com/api/data-collection/cleanup" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{"daysToKeep": 30}'
```

### Traitement en lot

```bash
# Traiter toutes les données en attente
curl -X POST "https://your-orocrm.com/api/data-collection/process-pending" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Logs

Le module utilise le système de logs d'OroCRM. Les logs sont disponibles dans :
- `/var/logs/prod.log` (production)
- `/var/logs/dev.log` (développement)

## Support et Développement

Pour étendre le module :

1. **Nouveaux processeurs** : Implémenter `DataProcessorInterface`
2. **Nouveaux endpoints** : Ajouter des méthodes au contrôleur
3. **Nouveaux types de données** : Étendre l'entité `DataCollection`

## Dépendances

- PHP 8.4+
- OroCRM 6.1+
- Symfony 6.4+
- Doctrine ORM
- PSR-3 Logger

## Licence

Ce module suit la même licence que OroCRM (OSL-3.0).