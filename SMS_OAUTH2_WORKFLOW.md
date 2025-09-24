# 🔐 Workflow SMS → OTP → Compte Oro → JWT → API

## 📋 Vue d'ensemble

Ce workflow permet aux utilisateurs de s'authentifier dans OroCRM via SMS/OTP et d'obtenir un token OAuth2 JWT valide pour accéder aux APIs natives d'OroCRM.

## 🎯 Objectifs

- ✅ Envoi et validation de codes OTP par SMS (via Twilio)
- ✅ Création automatique des entités Oro (User, Account, Contact, Opportunity)
- ✅ Génération d'un token OAuth2 JWT reconnu par OroCRM
- ✅ Accès aux APIs natives Oro (/api/userprofile, /api/users, etc.)

## 🏗️ Architecture

```
Flutter App → OroCRM SMS Controller → Services → OroCRM APIs
     ↓              ↓                    ↓           ↓
   SMS/OTP → Validation → JWT Token → API Calls
```

## 📱 Workflow Étape par Étape

### **Étape 1 : Envoi du SMS**
```http
POST /api/sms/send
Content-Type: application/json

{
    "phone_number": "+33123456789"
}
```

**Réponse :**
```json
{
    "success": true,
    "message": "SMS envoyé avec succès",
    "message_id": "SM1234567890abcdef",
    "expires_in": 300
}
```

### **Étape 2 : Validation OTP et Création du Compte**
```http
POST /api/sms/verify
Content-Type: application/json

{
    "phone_number": "+33123456789",
    "otp_code": "123456",
    "user_data": {
        "first_name": "John",
        "last_name": "Doe",
        "account_name": "Mon Entreprise",
        "opportunity_name": "Nouvelle Opportunité"
    }
}
```

**Réponse (Nouvel utilisateur) :**
```json
{
    "success": true,
    "message": "Compte créé et authentifié avec succès",
    "user": {
        "id": 123,
        "username": "sms_user_33123456789",
        "email": "33123456789@sms.oro.local",
        "first_name": "John",
        "last_name": "Doe"
    },
    "account": {
        "id": 456,
        "name": "Mon Entreprise"
    },
    "contact": {
        "id": 789,
        "first_name": "John",
        "last_name": "Doe"
    },
    "opportunity": {
        "id": 101112,
        "name": "Nouvelle Opportunité"
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "token_type": "Bearer",
    "expires_in": 3600,
    "client_id": "sms_client_123",
    "client_secret": "abc123def456..."
}
```

**Réponse (Utilisateur existant) :**
```json
{
    "success": true,
    "message": "Utilisateur existant - authentification réussie",
    "user": {
        "id": 123,
        "username": "sms_user_33123456789",
        "email": "33123456789@sms.oro.local",
        "first_name": "John",
        "last_name": "Doe"
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "token_type": "Bearer",
    "expires_in": 3600,
    "client_id": "sms_client_123",
    "client_secret": "abc123def456..."
}
```

### **Étape 3 : Utilisation du JWT avec les APIs Oro**

#### Test du profil utilisateur
```http
GET /api/userprofile
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...
```

#### Liste des utilisateurs
```http
GET /api/users
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...
```

#### Liste des comptes
```http
GET /api/accounts
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...
```

## 🛠️ Implémentation Technique

### **Services Créés**

1. **SmsAuthSimplifiedController** : Contrôleur principal pour le workflow SMS
2. **OtpStorageService** : Gestion des codes OTP avec Redis
3. **OroEntityCreator** : Création automatique des entités Oro
4. **OAuth2TokenGenerator** : Génération de tokens JWT OAuth2

### **Configuration Requise**

#### Variables d'environnement (.env)
```bash
# Twilio Configuration
TWILIO_ACCOUNT_SID=your_twilio_account_sid
TWILIO_AUTH_TOKEN=your_twilio_auth_token
TWILIO_PHONE_NUMBER=your_twilio_phone_number

# OroCRM OAuth2 Keys (déjà configurées)
ORO_OAUTH_PUBLIC_KEY_PATH=/workspace/var/oauth_public.key
ORO_OAUTH_PRIVATE_KEY_PATH=/workspace/var/oauth_private.key
```

#### Services Symfony (config/services_sms_auth.yml)
```yaml
services:
    app.sms_auth_controller:
        class: App\Controller\SmsAuthSimplifiedController
        arguments:
            $otpStorage: '@app.otp_storage'
            $entityCreator: '@app.oro_entity_creator'
            $tokenGenerator: '@app.oauth2_token_generator'
            $twilioAccountSid: '%env(TWILIO_ACCOUNT_SID)%'
            $twilioAuthToken: '%env(TWILIO_AUTH_TOKEN)%'
            $twilioPhoneNumber: '%env(TWILIO_PHONE_NUMBER)%'
        public: true
```

### **Entités Oro Créées Automatiquement**

1. **User** : Utilisateur avec username basé sur le téléphone
2. **Account** : Compte associé à l'utilisateur
3. **Contact** : Contact lié au compte
4. **Opportunity** : Opportunité de vente
5. **Client OAuth2** : Application OAuth2 avec scopes appropriés

### **Scopes OAuth2 Configurés**

```php
$scopes = [
    'user:profile',
    'user:read',
    'user:write',
    'account:read',
    'account:write',
    'contact:read',
    'contact:write',
    'opportunity:read',
    'opportunity:write',
    'api:read',
    'api:write'
];
```

## 🔧 Installation et Configuration

### **1. Installation des dépendances**
```bash
composer require twilio/sdk
composer require snc/redis-bundle
```

### **2. Configuration Redis (optionnel)**
```yaml
# config/packages/snc_redis.yaml
snc_redis:
    clients:
        default:
            type: predis
            alias: default
            dsn: redis://localhost
```

### **3. Génération des clés OAuth2**
```bash
# Générer les clés RSA pour OAuth2
openssl genrsa -out var/oauth_private.key 2048
openssl rsa -in var/oauth_private.key -pubout -out var/oauth_public.key
```

### **4. Configuration des routes**
```yaml
# config/routing.yml
sms_auth:
    resource: ../src/Controller/SmsAuthSimplifiedController.php
    type: annotation
```

## 🧪 Tests

### **Script de test automatisé**
```bash
php test_jwt_api.php
```

### **Tests manuels avec cURL**

#### Envoi SMS
```bash
curl -X POST http://localhost:8000/api/sms/send \
  -H "Content-Type: application/json" \
  -d '{"phone_number": "+33123456789"}'
```

#### Vérification OTP
```bash
curl -X POST http://localhost:8000/api/sms/verify \
  -H "Content-Type: application/json" \
  -d '{
    "phone_number": "+33123456789",
    "otp_code": "123456",
    "user_data": {
      "first_name": "John",
      "last_name": "Doe"
    }
  }'
```

#### Test API avec JWT
```bash
curl -X GET http://localhost:8000/api/userprofile \
  -H "Authorization: Bearer YOUR_JWT_TOKEN_HERE"
```

## 🔒 Sécurité

### **Protection des codes OTP**
- Expiration automatique après 5 minutes
- Maximum 3 tentatives par code
- Suppression immédiate après utilisation réussie
- Stockage sécurisé avec Redis

### **Sécurité JWT**
- Signature RSA256 avec clés privées/publiques
- Expiration configurable (par défaut 1 heure)
- Scopes limités selon les besoins
- Validation côté serveur OroCRM

## 📊 Monitoring et Logs

### **Endpoints de monitoring**
```http
GET /api/sms/status/{phoneNumber}  # Statut OTP
POST /api/sms/validate-token       # Validation JWT
```

### **Logs recommandés**
- Envoi et réception SMS
- Tentatives de validation OTP
- Création d'entités Oro
- Génération et utilisation de tokens JWT

## 🚀 Déploiement

### **Variables d'environnement de production**
```bash
TWILIO_ACCOUNT_SID=ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
TWILIO_AUTH_TOKEN=your_production_auth_token
TWILIO_PHONE_NUMBER=+1234567890
```

### **Configuration Redis production**
```yaml
snc_redis:
    clients:
        default:
            type: predis
            alias: default
            dsn: redis://redis-server:6379
```

## 🎉 Résultat Final

Après implémentation complète :

1. ✅ L'utilisateur reçoit un SMS avec code OTP
2. ✅ Il valide le code et obtient un JWT OAuth2 valide
3. ✅ Son compte Oro est créé automatiquement avec toutes les entités
4. ✅ Il peut utiliser les APIs Oro natives avec son token JWT
5. ✅ Votre app Flutter peut appeler `/api/userprofile`, `/api/users`, etc.

Le token JWT généré est **100% compatible** avec l'écosystème OroCRM et sera reconnu par tous les endpoints API natifs.