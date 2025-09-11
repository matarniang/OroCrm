# API d'Authentification Mobile - OroCRM

Ce document décrit les endpoints d'authentification pour l'application mobile avec OroCRM comme backend.

## Base URL
```
http://votre-serveur-orocrm.com
```

## Endpoints Disponibles

### 1. Inscription d'un nouvel utilisateur

**Endpoint:** `POST /api/mobile/register`

**Description:** Permet à un nouvel utilisateur de s'inscrire dans le système.

**Headers:**
```
Content-Type: application/json
```

**Body:**
```json
{
    "username": "john_doe",
    "email": "john.doe@example.com",
    "password": "motdepasse123",
    "firstName": "John",
    "lastName": "Doe"
}
```

**Réponse de succès (201):**
```json
{
    "success": true,
    "message": "Utilisateur créé avec succès",
    "user": {
        "id": 123,
        "username": "john_doe",
        "email": "john.doe@example.com",
        "firstName": "John",
        "lastName": "Doe"
    }
}
```

**Réponse d'erreur (400):**
```json
{
    "success": false,
    "message": "Erreurs de validation",
    "errors": [
        "Le nom d'utilisateur est requis",
        "L'email n'est pas valide"
    ]
}
```

### 2. Connexion d'un utilisateur

**Endpoint:** `POST /api/mobile/login`

**Description:** Permet à un utilisateur de se connecter et d'obtenir un token d'accès.

**Headers:**
```
Content-Type: application/json
```

**Body:**
```json
{
    "username": "john_doe",
    "password": "motdepasse123"
}
```

**Réponse de succès (200):**
```json
{
    "success": true,
    "message": "Connexion réussie",
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "refresh_token": "def50200a1b2c3d4e5f6...",
    "token_type": "Bearer",
    "expires_in": 3600,
    "user": {
        "id": 123,
        "username": "john_doe",
        "email": "john.doe@example.com",
        "firstName": "John",
        "lastName": "Doe"
    }
}
```

**Réponse d'erreur (401):**
```json
{
    "success": false,
    "message": "Identifiants invalides"
}
```

### 3. Rafraîchissement du token d'accès

**Endpoint:** `POST /api/mobile/refresh`

**Description:** Permet de rafraîchir un token d'accès expiré en utilisant le refresh token.

**Headers:**
```
Content-Type: application/json
```

**Body:**
```json
{
    "refresh_token": "def50200a1b2c3d4e5f6..."
}
```

**Réponse de succès (200):**
```json
{
    "success": true,
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "refresh_token": "def50200a1b2c3d4e5f7...",
    "token_type": "Bearer",
    "expires_in": 3600
}
```

### 4. Obtenir le profil utilisateur (Protégé)

**Endpoint:** `GET /api/mobile/profile`

**Description:** Récupère les informations du profil de l'utilisateur connecté.

**Headers:**
```
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...
Content-Type: application/json
```

**Réponse de succès (200):**
```json
{
    "success": true,
    "user": {
        "id": 123,
        "username": "john_doe",
        "email": "john.doe@example.com",
        "firstName": "John",
        "lastName": "Doe",
        "enabled": true,
        "createdAt": "2024-01-15 10:30:00",
        "updatedAt": "2024-01-15 10:30:00"
    }
}
```

### 5. Mettre à jour le profil utilisateur (Protégé)

**Endpoint:** `PUT /api/mobile/profile`

**Description:** Met à jour les informations du profil de l'utilisateur connecté.

**Headers:**
```
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...
Content-Type: application/json
```

**Body:**
```json
{
    "firstName": "John",
    "lastName": "Smith",
    "email": "john.smith@example.com"
}
```

**Réponse de succès (200):**
```json
{
    "success": true,
    "message": "Profil mis à jour avec succès",
    "user": {
        "id": 123,
        "username": "john_doe",
        "email": "john.smith@example.com",
        "firstName": "John",
        "lastName": "Smith"
    }
}
```

### 6. Changer le mot de passe (Protégé)

**Endpoint:** `POST /api/mobile/change-password`

**Description:** Permet à l'utilisateur de changer son mot de passe.

**Headers:**
```
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...
Content-Type: application/json
```

**Body:**
```json
{
    "currentPassword": "ancienmotdepasse",
    "newPassword": "nouveaumotdepasse123"
}
```

**Réponse de succès (200):**
```json
{
    "success": true,
    "message": "Mot de passe modifié avec succès"
}
```

## Exemples d'utilisation avec cURL

### Inscription
```bash
curl -X POST http://votre-serveur-orocrm.com/api/mobile/register \
  -H "Content-Type: application/json" \
  -d '{
    "username": "test_user",
    "email": "test@example.com",
    "password": "password123",
    "firstName": "Test",
    "lastName": "User"
  }'
```

### Connexion
```bash
curl -X POST http://votre-serveur-orocrm.com/api/mobile/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "test_user",
    "password": "password123"
  }'
```

### Obtenir le profil (avec token)
```bash
curl -X GET http://votre-serveur-orocrm.com/api/mobile/profile \
  -H "Authorization: Bearer VOTRE_ACCESS_TOKEN" \
  -H "Content-Type: application/json"
```

### Rafraîchir le token
```bash
curl -X POST http://votre-serveur-orocrm.com/api/mobile/refresh \
  -H "Content-Type: application/json" \
  -d '{
    "refresh_token": "VOTRE_REFRESH_TOKEN"
  }'
```

## Codes d'erreur HTTP

- **200** : Succès
- **201** : Créé avec succès
- **400** : Erreur de validation ou données invalides
- **401** : Non authentifié ou identifiants invalides
- **409** : Conflit (utilisateur déjà existant)
- **500** : Erreur serveur interne

## Notes importantes

1. **Tokens d'accès** : Expirent après 1 heure (3600 secondes)
2. **Refresh tokens** : Expirent après 30 jours
3. **Sécurité** : Tous les endpoints protégés nécessitent un token Bearer valide
4. **Validation** : Les mots de passe doivent contenir au moins 6 caractères
5. **Email** : Doit être un format d'email valide
6. **Nom d'utilisateur** : Doit contenir entre 3 et 50 caractères

## Intégration dans l'application mobile

### Stockage des tokens
```javascript
// Stocker les tokens après connexion
const tokens = {
    access_token: response.access_token,
    refresh_token: response.refresh_token,
    expires_at: Date.now() + (response.expires_in * 1000)
};
localStorage.setItem('auth_tokens', JSON.stringify(tokens));
```

### Utilisation des tokens
```javascript
// Ajouter le token aux requêtes
const tokens = JSON.parse(localStorage.getItem('auth_tokens'));
const headers = {
    'Authorization': `Bearer ${tokens.access_token}`,
    'Content-Type': 'application/json'
};
```

### Rafraîchissement automatique
```javascript
// Vérifier et rafraîchir le token si nécessaire
if (Date.now() >= tokens.expires_at) {
    // Rafraîchir le token
    const refreshResponse = await fetch('/api/mobile/refresh', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ refresh_token: tokens.refresh_token })
    });
    // Mettre à jour les tokens stockés
}
```