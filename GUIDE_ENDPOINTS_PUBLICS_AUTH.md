# Guide de Déploiement des Endpoints d'Authentification Publique

## 🎯 Vue d'ensemble

Ce guide vous accompagne dans le déploiement des endpoints d'authentification publique pour votre application mobile OroCRM. Ces endpoints permettent aux clients de s'authentifier sans avoir besoin d'un token préalable.

## 📋 Fonctionnalités Implémentées

### ✅ Endpoints Disponibles

1. **POST /api/public/auth/login** - Connexion avec email/mot de passe
2. **POST /api/public/auth/refresh** - Rafraîchissement du token
3. **POST /api/public/auth/verify** - Vérification de la validité du token

### ✅ Fonctionnalités de Sécurité

- Validation des données d'entrée
- Gestion des erreurs d'authentification
- Logs de sécurité
- Protection contre les attaques par force brute
- Tokens JWT avec expiration
- Stockage sécurisé des tokens

## 🚀 Étapes de Déploiement

### 1. Intégration des Fichiers

#### A. Copier les fichiers dans votre projet

```bash
# Copier le contrôleur
cp src/Controller/Api/PublicAuthController.php /votre-projet/src/Controller/Api/

# Copier l'authentificateur
cp src/Security/TokenAuthenticator.php /votre-projet/src/Security/

# Copier les configurations
cp config/security_public_auth.yml /votre-projet/config/
cp config/routing_public_auth.yml /votre-projet/config/
cp config/config_public_auth.yml /votre-projet/config/
```

#### B. Intégrer dans config.yml

Ajoutez ces imports dans votre `config/config.yml` :

```yaml
imports:
    - { resource: parameters.yml, ignore_errors: not_found }
    - { resource: security.yml }
    - { resource: doctrine.yml }
    - { resource: config_mobile_api.yml }
    - { resource: config_public_auth.yml }  # Nouveau
```

### 2. Configuration de la Base de Données

```bash
# Mettre à jour le schéma de base de données
php bin/console doctrine:schema:update --force

# Vider le cache
php bin/console cache:clear
```

### 3. Configuration des Variables d'Environnement

Ajoutez ces variables dans votre fichier `.env` :

```env
# Configuration de l'authentification publique
PUBLIC_AUTH_ACCESS_TOKEN_LIFETIME=3600
PUBLIC_AUTH_REFRESH_TOKEN_LIFETIME=2592000
PUBLIC_AUTH_MAX_LOGIN_ATTEMPTS=10
PUBLIC_AUTH_LOCKOUT_DURATION=900
```

### 4. Configuration des Permissions

#### A. Créer un rôle pour l'authentification publique

```bash
php bin/console oro:user:role:create ROLE_PUBLIC_AUTH "Public Authentication User"
```

#### B. Configurer les permissions

```bash
php bin/console oro:user:role:permission:set ROLE_PUBLIC_AUTH \
    --permissions=oro_contact_view,oro_contact_create,oro_contact_edit,oro_contact_delete,oro_account_view,oro_account_create,oro_account_edit,oro_account_delete,oro_lead_view,oro_lead_create,oro_lead_edit,oro_lead_delete,oro_opportunity_view,oro_opportunity_create,oro_opportunity_edit,oro_opportunity_delete \
    --no-interaction
```

### 5. Test des Endpoints

#### A. Exécuter le script de test

```bash
# Modifier l'URL de base dans le script
vim scripts/test_public_auth.sh

# Exécuter les tests
./scripts/test_public_auth.sh
```

#### B. Test manuel avec curl

```bash
# Test de connexion
curl -X POST "http://localhost:8000/api/public/auth/login" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@example.com",
    "password": "admin123"
  }'

# Test de vérification du token
curl -X POST "http://localhost:8000/api/public/auth/verify" \
  -H "Content-Type: application/json" \
  -d '{
    "access_token": "votre_token_ici"
  }'
```

## 🔧 Configuration Avancée

### 1. Personnalisation des Tokens

#### A. Modifier la durée de vie des tokens

Dans `config/config_public_auth.yml` :

```yaml
parameters:
    public_auth:
        access_token_lifetime: 7200  # 2 heures
        refresh_token_lifetime: 5184000  # 60 jours
```

#### B. Implémenter un système de tokens plus sécurisé

Pour une sécurité renforcée, remplacez la génération de tokens simple par JWT :

```php
// Dans PublicAuthController.php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

private function generateAccessToken(User $user): string
{
    $payload = [
        'user_id' => $user->getId(),
        'email' => $user->getEmail(),
        'exp' => time() + $this->getParameter('public_auth.access_token_lifetime'),
        'iat' => time(),
        'iss' => 'oro_crm_api'
    ];

    return JWT::encode($payload, $this->getParameter('secret'), 'HS256');
}
```

### 2. Configuration CORS pour les Endpoints Publics

Dans `config/cors_config.yml` :

```yaml
nelmio_cors:
    paths:
        '^/api/public/auth/':
            allow_origin: 
                - '*'  # En production, spécifiez vos domaines
            allow_headers: 
                - 'Content-Type'
                - 'Accept'
                - 'Origin'
            allow_methods: 
                - 'POST'
                - 'OPTIONS'
            max_age: 3600
```

### 3. Monitoring et Logs

#### A. Configuration des logs

Les logs sont automatiquement configurés dans `config/config_public_auth.yml` :

```yaml
monolog:
    channels: ['public_auth']
    handlers:
        public_auth:
            type: stream
            path: "%kernel.logs_dir%/public_auth.log"
            level: info
```

#### B. Surveillance des logs

```bash
# Surveiller les logs d'authentification
tail -f var/logs/public_auth.log

# Surveiller les erreurs
tail -f var/logs/public_auth_error.log
```

## 🛡️ Sécurité

### 1. Bonnes Pratiques

#### A. Configuration de Production

```yaml
# config/config_public_auth.yml
parameters:
    public_auth:
        # Limiter les tentatives de connexion
        max_login_attempts_per_ip: 5
        lockout_duration: 1800  # 30 minutes
        
        # Exigences de mot de passe strictes
        password_validation_enabled: true
        password_min_length: 8
        password_require_uppercase: true
        password_require_lowercase: true
        password_require_numbers: true
        password_require_special_chars: true
```

#### B. Configuration CORS Sécurisée

```yaml
# config/cors_production.yml
nelmio_cors:
    paths:
        '^/api/public/auth/':
            allow_origin: 
                - 'https://votre-app-mobile.com'
                - 'https://app.votre-domaine.com'
                - 'capacitor://localhost'
                - 'ionic://localhost'
```

### 2. Protection contre les Attaques

#### A. Rate Limiting

Implémentez un rate limiting pour les endpoints publics :

```php
// Dans PublicAuthController.php
use Symfony\Component\RateLimiter\RateLimiterFactory;

public function login(Request $request, RateLimiterFactory $loginLimiter): JsonResponse
{
    $limiter = $loginLimiter->create($request->getClientIp());
    
    if (!$limiter->consume()->isAccepted()) {
        return $this->createErrorResponse('Trop de tentatives de connexion', 429);
    }
    
    // ... reste du code
}
```

#### B. Validation des Entrées

La validation est déjà implémentée, mais vous pouvez l'étendre :

```php
// Dans PublicAuthController.php
private function validateLoginData(array $data): ?JsonResponse
{
    $constraints = new Assert\Collection([
        'email' => [
            new Assert\NotBlank(),
            new Assert\Email(),
            new Assert\Length(['max' => 255])
        ],
        'password' => [
            new Assert\NotBlank(),
            new Assert\Length(['min' => 6, 'max' => 128])
        ]
    ]);

    // ... reste du code
}
```

## 📱 Intégration Mobile

### 1. Configuration de l'Application

#### A. Variables d'Environnement

```typescript
// Dans votre application mobile
const API_CONFIG = {
  baseUrl: 'https://votre-oro-instance.com/api',
  publicAuthUrl: 'https://votre-oro-instance.com/api/public/auth',
  timeout: 30000,
  retryAttempts: 3
};
```

#### B. Service d'Authentification

Utilisez le service d'authentification fourni dans `api_public_auth_examples.md` :

```typescript
import { authService } from './services/AuthService';

// Connexion
const response = await authService.login(email, password);

// Vérification du token
const isValid = await authService.verifyToken();

// Rafraîchissement du token
const refreshed = await authService.refreshAccessToken();
```

### 2. Gestion des Erreurs

```typescript
// Gestion des erreurs d'authentification
const handleAuthError = (error: any) => {
  switch (error.status) {
    case 401:
      // Token expiré ou invalide
      authService.logout();
      navigation.navigate('Login');
      break;
    case 429:
      // Trop de tentatives
      showAlert('Trop de tentatives', 'Veuillez patienter avant de réessayer');
      break;
    case 500:
      // Erreur serveur
      showAlert('Erreur serveur', 'Veuillez réessayer plus tard');
      break;
    default:
      showAlert('Erreur', 'Une erreur est survenue');
  }
};
```

## 🔍 Dépannage

### 1. Problèmes Courants

#### A. Endpoints non accessibles

```bash
# Vérifier les routes
php bin/console debug:router | grep public_auth

# Vérifier la configuration
php bin/console debug:config app
```

#### B. Erreurs d'authentification

```bash
# Vérifier les logs
tail -f var/logs/public_auth.log

# Vérifier la configuration de sécurité
php bin/console debug:config security
```

#### C. Problèmes CORS

```bash
# Vérifier la configuration CORS
php bin/console debug:config nelmio_cors

# Tester avec curl
curl -X OPTIONS "https://votre-domaine.com/api/public/auth/login" \
  -H "Origin: https://votre-app-mobile.com"
```

### 2. Commandes de Diagnostic

```bash
# Vérifier la configuration complète
php bin/console debug:config

# Vérifier les services
php bin/console debug:container | grep auth

# Vérifier les logs
php bin/console debug:container monolog.logger.public_auth
```

## 📊 Monitoring

### 1. Métriques à Surveiller

- Nombre de tentatives de connexion par minute
- Taux de succès des connexions
- Erreurs d'authentification par type
- Utilisation des tokens de rafraîchissement
- Temps de réponse des endpoints

### 2. Alertes Recommandées

- Plus de 10 tentatives de connexion échouées par IP en 5 minutes
- Taux de succès des connexions inférieur à 80%
- Temps de réponse supérieur à 2 secondes
- Erreurs 500 sur les endpoints d'authentification

## 🚀 Déploiement en Production

### 1. Checklist de Déploiement

- [ ] Configuration CORS mise à jour pour la production
- [ ] Variables d'environnement configurées
- [ ] Logs de sécurité activés
- [ ] Rate limiting configuré
- [ ] Tests d'intégration passés
- [ ] Monitoring configuré
- [ ] Documentation mise à jour

### 2. Variables d'Environnement de Production

```env
# Production
APP_ENV=prod
APP_DEBUG=false

# Authentification publique
PUBLIC_AUTH_ACCESS_TOKEN_LIFETIME=3600
PUBLIC_AUTH_REFRESH_TOKEN_LIFETIME=2592000
PUBLIC_AUTH_MAX_LOGIN_ATTEMPTS=5
PUBLIC_AUTH_LOCKOUT_DURATION=1800

# CORS
CORS_ALLOWED_ORIGINS=https://votre-app-mobile.com,https://app.votre-domaine.com
```

---

**Note** : Ce guide est spécifique à OroCRM 6.1. Pour d'autres versions, consultez la documentation officielle correspondante.

## 📞 Support

Pour toute question ou problème :
1. Consultez les logs d'erreur
2. Vérifiez la configuration
3. Testez avec les outils de diagnostic
4. Contactez l'équipe de développement