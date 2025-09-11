# API d'Inscription Publique des Clients - OroCRM

Ce document décrit les endpoints d'inscription publique pour les clients depuis l'application mobile avec OroCRM comme backend.

## Base URL
```
http://votre-serveur-orocrm.com
```

## Endpoints Disponibles

### 1. Inscription d'un nouveau client

**Endpoint:** `POST /api/public/client/register`

**Description:** Permet à un nouveau client de s'inscrire publiquement dans le système OroCRM.

**Headers:**
```
Content-Type: application/json
```

**Body:**
```json
{
    "email": "client@entreprise.com",
    "password": "motdepasse123",
    "firstName": "Jean",
    "lastName": "Dupont",
    "phone": "+33123456789",
    "companyName": "Entreprise Dupont SARL",
    "address": "123 Rue de la Paix",
    "city": "Paris",
    "postalCode": "75001",
    "country": "FR"
}
```

**Réponse de succès (201):**
```json
{
    "success": true,
    "message": "Client créé avec succès",
    "client": {
        "id": 456,
        "email": "client@entreprise.com",
        "firstName": "Jean",
        "lastName": "Dupont",
        "phone": "+33123456789",
        "companyName": "Entreprise Dupont SARL",
        "address": "123 Rue de la Paix",
        "city": "Paris",
        "postalCode": "75001",
        "country": "FR"
    }
}
```

**Réponse d'erreur - Validation (400):**
```json
{
    "success": false,
    "message": "Erreurs de validation",
    "errors": [
        "L'email est requis",
        "Le mot de passe doit contenir au moins 6 caractères",
        "Le nom de l'entreprise est requis"
    ]
}
```

**Réponse d'erreur - Client existant (409):**
```json
{
    "success": false,
    "message": "Un client avec cet email existe déjà"
}
```

**Réponse d'erreur - Serveur (500):**
```json
{
    "success": false,
    "message": "Erreur lors de la création du client: [détails de l'erreur]"
}
```

### 2. Vérification de disponibilité d'email

**Endpoint:** `POST /api/public/client/check-email`

**Description:** Vérifie si un email est disponible pour l'inscription.

**Headers:**
```
Content-Type: application/json
```

**Body:**
```json
{
    "email": "client@entreprise.com"
}
```

**Réponse de succès - Email disponible (200):**
```json
{
    "success": true,
    "available": true,
    "message": "Email disponible"
}
```

**Réponse de succès - Email non disponible (200):**
```json
{
    "success": true,
    "available": false,
    "message": "Email déjà utilisé"
}
```

**Réponse d'erreur - Format invalide (400):**
```json
{
    "success": false,
    "message": "Format d'email invalide"
}
```

## Exemples d'utilisation avec cURL

### Inscription d'un client
```bash
curl -X POST http://votre-serveur-orocrm.com/api/public/client/register \
  -H "Content-Type: application/json" \
  -d '{
    "email": "client@entreprise.com",
    "password": "motdepasse123",
    "firstName": "Jean",
    "lastName": "Dupont",
    "phone": "+33123456789",
    "companyName": "Entreprise Dupont SARL",
    "address": "123 Rue de la Paix",
    "city": "Paris",
    "postalCode": "75001",
    "country": "FR"
  }'
```

### Vérification d'email
```bash
curl -X POST http://votre-serveur-orocrm.com/api/public/client/check-email \
  -H "Content-Type: application/json" \
  -d '{
    "email": "client@entreprise.com"
  }'
```

## Règles de validation

### Champs obligatoires :
- **email** : Format email valide, unique dans le système
- **password** : Minimum 6 caractères
- **firstName** : 2-50 caractères
- **lastName** : 2-50 caractères
- **phone** : 8-20 caractères
- **companyName** : 2-100 caractères
- **address** : 10-200 caractères
- **city** : 2-50 caractères
- **postalCode** : 4-10 caractères
- **country** : Code pays (2 caractères, ex: FR, US, DE)

## Codes d'erreur HTTP

- **200** : Succès
- **201** : Client créé avec succès
- **400** : Erreur de validation ou données invalides
- **409** : Conflit (client déjà existant)
- **500** : Erreur serveur interne

## Fonctionnalités implémentées

### ✅ Création automatique :
- **Client (Customer)** : Entité entreprise avec nom et adresse
- **Utilisateur Client (CustomerUser)** : Compte utilisateur lié au client
- **Adresse** : Adresse principale du client
- **Téléphone** : Numéro de téléphone du contact

### ✅ Sécurité :
- **Hachage du mot de passe** : Utilisation de l'hasher Symfony
- **Validation stricte** : Tous les champs sont validés
- **Vérification d'unicité** : Email unique dans le système
- **Gestion d'erreurs** : Messages d'erreur explicites

### ✅ Intégration OroCRM :
- **Organisation** : Association à l'organisation par défaut
- **Entités OroCRM** : Utilisation des entités Customer et CustomerUser
- **Gestion des adresses** : Intégration avec le système d'adresses OroCRM
- **Gestion des contacts** : Association avec le système de contacts

## Notes importantes

1. **Inscription publique** : Aucune authentification requise pour l'inscription
2. **Activation automatique** : Le client est automatiquement activé après inscription
3. **Organisation** : Le client est associé à l'organisation par défaut
4. **Adresses** : L'adresse est automatiquement ajoutée au profil du client
5. **Téléphone** : Le numéro de téléphone est associé au contact utilisateur
6. **Pays** : Utilise les codes ISO 2 lettres (FR, US, DE, etc.)

## Intégration dans l'application mobile

### Flux d'inscription recommandé :
1. **Vérification d'email** : Vérifier la disponibilité avant l'inscription
2. **Validation côté client** : Valider les données avant l'envoi
3. **Inscription** : Envoyer les données complètes
4. **Confirmation** : Afficher le message de succès

### Exemple JavaScript :
```javascript
// 1. Vérifier l'email
const checkEmail = async (email) => {
    const response = await fetch('/api/public/client/check-email', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email })
    });
    return response.json();
};

// 2. Inscrire le client
const registerClient = async (clientData) => {
    const response = await fetch('/api/public/client/register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(clientData)
    });
    return response.json();
};
```

## Gestion des erreurs

### Erreurs courantes :
- **Email déjà utilisé** : Proposer de se connecter ou utiliser un autre email
- **Données manquantes** : Afficher les champs manquants
- **Format invalide** : Indiquer le format attendu
- **Erreur serveur** : Proposer de réessayer plus tard

### Messages utilisateur :
- Utiliser les messages retournés par l'API
- Afficher les erreurs de validation de manière claire
- Proposer des actions correctives