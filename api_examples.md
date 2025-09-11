# Exemples d'utilisation de l'API OroCRM pour Application Mobile

## Authentification

### 1. Obtenir un token d'accès

```bash
curl -X POST "https://votre-oro-instance.com/oauth/v2/token" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=password" \
  -d "client_id=mobile_app_client" \
  -d "client_secret=mobile_app_secret_key_change_in_production" \
  -d "username=votre_utilisateur" \
  -d "password=votre_mot_de_passe"
```

**Réponse :**
```json
{
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
  "expires_in": 3600,
  "token_type": "Bearer",
  "scope": "api",
  "refresh_token": "def50200..."
}
```

### 2. Rafraîchir un token

```bash
curl -X POST "https://votre-oro-instance.com/oauth/v2/token" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=refresh_token" \
  -d "client_id=mobile_app_client" \
  -d "client_secret=mobile_app_secret_key_change_in_production" \
  -d "refresh_token=votre_refresh_token"
```

## Endpoints API Principaux

### Base URL
```
https://votre-oro-instance.com/api/
```

### Headers requis
```http
Authorization: Bearer votre_access_token
Content-Type: application/vnd.api+json
Accept: application/vnd.api+json
```

## Contacts

### 1. Lister tous les contacts

```bash
curl -X GET "https://votre-oro-instance.com/api/contacts" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"
```

### 2. Récupérer un contact spécifique

```bash
curl -X GET "https://votre-oro-instance.com/api/contacts/123" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"
```

### 3. Créer un nouveau contact

```bash
curl -X POST "https://votre-oro-instance.com/api/contacts" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Content-Type: application/vnd.api+json" \
  -H "Accept: application/vnd.api+json" \
  -d '{
    "data": {
      "type": "contacts",
      "attributes": {
        "firstName": "Jean",
        "lastName": "Dupont",
        "email": "jean.dupont@example.com",
        "phone": "+33123456789"
      }
    }
  }'
```

### 4. Modifier un contact

```bash
curl -X PATCH "https://votre-oro-instance.com/api/contacts/123" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Content-Type: application/vnd.api+json" \
  -H "Accept: application/vnd.api+json" \
  -d '{
    "data": {
      "type": "contacts",
      "id": "123",
      "attributes": {
        "firstName": "Jean-Pierre",
        "phone": "+33987654321"
      }
    }
  }'
```

### 5. Supprimer un contact

```bash
curl -X DELETE "https://votre-oro-instance.com/api/contacts/123" \
  -H "Authorization: Bearer votre_access_token"
```

### 6. Filtrer les contacts

```bash
# Filtrer par prénom
curl -X GET "https://votre-oro-instance.com/api/contacts?filter[firstName]=Jean" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"

# Filtrer par email
curl -X GET "https://votre-oro-instance.com/api/contacts?filter[email]=jean.dupont@example.com" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"
```

### 7. Trier les contacts

```bash
# Trier par nom de famille
curl -X GET "https://votre-oro-instance.com/api/contacts?sort=lastName" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"

# Trier par date de création (plus récent en premier)
curl -X GET "https://votre-oro-instance.com/api/contacts?sort=-createdAt" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"
```

## Comptes (Accounts)

### 1. Lister tous les comptes

```bash
curl -X GET "https://votre-oro-instance.com/api/accounts" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"
```

### 2. Créer un nouveau compte

```bash
curl -X POST "https://votre-oro-instance.com/api/accounts" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Content-Type: application/vnd.api+json" \
  -H "Accept: application/vnd.api+json" \
  -d '{
    "data": {
      "type": "accounts",
      "attributes": {
        "name": "Entreprise ABC",
        "website": "https://www.entreprise-abc.com",
        "phone": "+33123456789",
        "email": "contact@entreprise-abc.com"
      }
    }
  }'
```

## Prospects (Leads)

### 1. Lister tous les prospects

```bash
curl -X GET "https://votre-oro-instance.com/api/leads" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"
```

### 2. Créer un nouveau prospect

```bash
curl -X POST "https://votre-oro-instance.com/api/leads" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Content-Type: application/vnd.api+json" \
  -H "Accept: application/vnd.api+json" \
  -d '{
    "data": {
      "type": "leads",
      "attributes": {
        "firstName": "Marie",
        "lastName": "Martin",
        "email": "marie.martin@example.com",
        "phone": "+33987654321",
        "companyName": "Nouvelle Entreprise"
      }
    }
  }'
```

## Opportunités

### 1. Lister toutes les opportunités

```bash
curl -X GET "https://votre-oro-instance.com/api/opportunities" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"
```

### 2. Créer une nouvelle opportunité

```bash
curl -X POST "https://votre-oro-instance.com/api/opportunities" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Content-Type: application/vnd.api+json" \
  -H "Accept: application/vnd.api+json" \
  -d '{
    "data": {
      "type": "opportunities",
      "attributes": {
        "name": "Nouveau projet",
        "amount": "50000.00",
        "currency": "EUR",
        "probability": 75
      }
    }
  }'
```

## Pagination

### Utiliser la pagination

```bash
# Première page (par défaut)
curl -X GET "https://votre-oro-instance.com/api/contacts?page[size]=10&page[number]=1" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"

# Page suivante
curl -X GET "https://votre-oro-instance.com/api/contacts?page[size]=10&page[number]=2" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"
```

## Relations

### Récupérer les relations d'un contact

```bash
# Récupérer un contact avec ses relations
curl -X GET "https://votre-oro-instance.com/api/contacts/123?include=organization,opportunities" \
  -H "Authorization: Bearer votre_access_token" \
  -H "Accept: application/vnd.api+json"
```

## Gestion des erreurs

### Codes de statut HTTP courants

- `200 OK` - Requête réussie
- `201 Created` - Ressource créée avec succès
- `400 Bad Request` - Données invalides
- `401 Unauthorized` - Token invalide ou expiré
- `403 Forbidden` - Accès refusé
- `404 Not Found` - Ressource non trouvée
- `422 Unprocessable Entity` - Erreur de validation
- `500 Internal Server Error` - Erreur serveur

### Exemple de réponse d'erreur

```json
{
  "errors": [
    {
      "id": "validation_error",
      "status": "422",
      "code": "validation_failed",
      "title": "Validation Failed",
      "detail": "The email field is required.",
      "source": {
        "pointer": "/data/attributes/email"
      }
    }
  ]
}
```

## Configuration pour l'application mobile

### Variables d'environnement recommandées

```env
# Configuration OroCRM
ORO_BASE_URL=https://votre-oro-instance.com
ORO_CLIENT_ID=mobile_app_client
ORO_CLIENT_SECRET=mobile_app_secret_key_change_in_production

# Configuration des tokens
ORO_ACCESS_TOKEN_LIFETIME=3600
ORO_REFRESH_TOKEN_LIFETIME=2592000
```

### Gestion des tokens dans l'application mobile

1. **Stockage sécurisé** : Utilisez le Keychain (iOS) ou Keystore (Android)
2. **Renouvellement automatique** : Vérifiez l'expiration et renouvelez avant expiration
3. **Gestion des erreurs** : Gérez les cas où le refresh token est expiré