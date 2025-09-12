# Acme Mobile API Bundle

Ce bundle fournit des endpoints REST API pour l'application mobile utilisant OroPlatform comme backend.

## Architecture

Le bundle utilise une architecture en couches :
- **Controller** : `UserRegistrationController` - Gère les requêtes HTTP
- **Service** : `UserRegistrationService` - Contient la logique métier d'inscription
- **Configuration** : Services configurés avec injection de dépendances

## Endpoint d'inscription

### POST /api/register

Endpoint public permettant l'inscription d'un nouvel utilisateur.

#### Paramètres requis (JSON)

```json
{
    "email": "user@example.com",
    "password": "motdepasse123",
    "firstName": "Prénom",
    "lastName": "Nom"
}
```

#### Validation

- **email** : Doit être un email valide et unique
- **password** : Minimum 6 caractères
- **firstName** : Doit contenir uniquement des lettres, espaces, tirets et apostrophes
- **lastName** : Doit contenir uniquement des lettres, espaces, tirets et apostrophes

#### Réponses

##### Succès (201)
```json
{
    "success": true,
    "message": "User registered successfully",
    "data": {
        "id": 123,
        "email": "user@example.com",
        "firstName": "Prénom",
        "lastName": "Nom",
        "enabled": true
    }
}
```

##### Erreur (400/409/500)
```json
{
    "success": false,
    "message": "Description de l'erreur"
}
```

#### Codes d'erreur

- **400** : Données invalides ou manquantes
- **409** : Email déjà existant
- **500** : Erreur serveur

## Installation

1. Le bundle est automatiquement enregistré dans `AppKernel.php`
2. Le routing est configuré dans `config/routing.yml`
3. La sécurité est configurée dans `config/security.yml`

## Test

Utilisez le script de test fourni :

```bash
./test_registration_api.sh
```

## Configuration de sécurité

L'endpoint `/api/register` est configuré comme public dans `security.yml` et ne nécessite pas d'authentification.