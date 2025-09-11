# API d'Inscription Mobile - OroCRM

Ce document décrit l'endpoint d'inscription pour l'application mobile avec OroCRM comme backend.

## Base URL
```
http://votre-serveur-orocrm.com
```

## Endpoint d'Inscription

### Inscription d'un nouvel utilisateur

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

**Réponse d'erreur - Validation (400):**
```json
{
    "success": false,
    "message": "Erreurs de validation",
    "errors": [
        "Le nom d'utilisateur est requis",
        "L'email n'est pas valide",
        "Le mot de passe doit contenir au moins 6 caractères"
    ]
}
```

**Réponse d'erreur - Utilisateur existant (409):**
```json
{
    "success": false,
    "message": "Un utilisateur avec cet email existe déjà"
}
```

**Réponse d'erreur - Nom d'utilisateur existant (409):**
```json
{
    "success": false,
    "message": "Ce nom d'utilisateur est déjà utilisé"
}
```

**Réponse d'erreur - Serveur (500):**
```json
{
    "success": false,
    "message": "Erreur lors de la création de l'utilisateur: [détails de l'erreur]"
}
```

## Exemple d'utilisation avec cURL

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

## Règles de validation

- **username** : Requis, 3-50 caractères
- **email** : Requis, format email valide
- **password** : Requis, minimum 6 caractères
- **firstName** : Requis, 2-50 caractères
- **lastName** : Requis, 2-50 caractères

## Codes d'erreur HTTP

- **201** : Utilisateur créé avec succès
- **400** : Erreur de validation ou données invalides
- **409** : Conflit (utilisateur déjà existant)
- **500** : Erreur serveur interne

## Notes importantes

1. **Unicité** : L'email et le nom d'utilisateur doivent être uniques
2. **Sécurité** : Le mot de passe est automatiquement haché
3. **Activation** : L'utilisateur est automatiquement activé après inscription
4. **Validation** : Toutes les données sont validées avant la création