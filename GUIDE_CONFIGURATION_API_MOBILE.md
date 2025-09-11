# Guide de Configuration API OroCRM pour Application Mobile

## Vue d'ensemble

Ce guide vous accompagne dans la configuration de l'API OroCRM pour votre application mobile. Il couvre l'authentification, la configuration des endpoints, et les bonnes pratiques de sécurité.

## 📋 Prérequis

- OroCRM 6.1+ installé et fonctionnel
- Accès administrateur à l'instance OroCRM
- Compréhension des concepts OAuth2
- Connaissance des APIs REST

## 🚀 Étapes de Configuration

### 1. Installation des Dépendances

#### Bundle CORS (NelmioCorsBundle)
```bash
composer require nelmio/cors-bundle
```

#### Bundle OAuth2 (déjà inclus dans OroCRM 6.1)
Le bundle `oro/oauth2-server` est déjà inclus dans votre installation.

### 2. Configuration des Fichiers

#### A. Intégrer les configurations dans config.yml

Ajoutez ces imports dans votre `config/config.yml` :

```yaml
imports:
    - { resource: parameters.yml, ignore_errors: not_found }
    - { resource: security.yml }
    - { resource: doctrine.yml }
    - { resource: api_config.yml }
    - { resource: oauth2_config.yml }
    - { resource: security_api.yml }
    - { resource: cors_config.yml }
```

#### B. Variables d'environnement

Ajoutez ces variables dans votre fichier `.env` ou `.env.local` :

```env
# Configuration OAuth2
ORO_OAUTH_ENCRYPTION_KEY=your_encryption_key_here_change_in_production
ORO_OAUTH_PUBLIC_KEY_PATH=%kernel.project_dir%/var/oauth_public.key
ORO_OAUTH_PRIVATE_KEY_PATH=%kernel.project_dir%/var/oauth_private.key

# Configuration API
ORO_API_ENABLED=true
```

### 3. Génération des Clés OAuth2

```bash
# Générer les clés publiques et privées pour OAuth2
php bin/console trikoder:oauth2:generate-keys

# Ou manuellement :
openssl genrsa -out var/oauth_private.key 2048
openssl rsa -in var/oauth_private.key -pubout -out var/oauth_public.key
```

### 4. Configuration de la Base de Données

```bash
# Mettre à jour le schéma de base de données
php bin/console doctrine:schema:update --force

# Vider le cache
php bin/console cache:clear
```

### 5. Création du Client OAuth2

```bash
# Créer un client OAuth2 pour l'application mobile
php bin/console trikoder:oauth2:create-client \
    --identifier=mobile_app_client \
    --secret=mobile_app_secret_key_change_in_production \
    --grant-type=password \
    --grant-type=refresh_token \
    --grant-type=client_credentials \
    --scope=api
```

### 6. Configuration des Permissions

#### A. Créer un rôle API
```bash
php bin/console oro:user:role:create ROLE_API_USER "API User for Mobile App"
```

#### B. Assigner les permissions
```bash
php bin/console oro:user:role:permission:set ROLE_API_USER --permissions=oro_contact_view,oro_contact_create,oro_contact_edit,oro_contact_delete
```

## 🔐 Authentification

### Types d'Authentification Supportés

1. **OAuth2 Password Grant** (Recommandé pour les apps mobiles)
2. **OAuth2 Client Credentials** (Pour les services)
3. **OAuth2 Refresh Token** (Pour le renouvellement automatique)

### Flux d'Authentification

```mermaid
sequenceDiagram
    participant App as Application Mobile
    participant API as OroCRM API
    participant Auth as OAuth2 Server
    
    App->>Auth: POST /oauth/v2/token (username, password)
    Auth->>API: Vérifier les credentials
    API->>Auth: Credentials valides
    Auth->>App: Access Token + Refresh Token
    
    App->>API: GET /api/contacts (Authorization: Bearer token)
    API->>App: Données des contacts
    
    Note over App: Token expiré
    App->>Auth: POST /oauth/v2/token (refresh_token)
    Auth->>App: Nouveau Access Token
```

## 📱 Configuration pour l'Application Mobile

### Variables d'Environnement Recommandées

```env
# Configuration OroCRM
ORO_BASE_URL=https://votre-oro-instance.com
ORO_CLIENT_ID=mobile_app_client
ORO_CLIENT_SECRET=mobile_app_secret_key_change_in_production

# Configuration des tokens
ORO_ACCESS_TOKEN_LIFETIME=3600
ORO_REFRESH_TOKEN_LIFETIME=2592000

# Configuration de l'application
APP_NAME=MonAppCRM
APP_VERSION=1.0.0
```

### Gestion des Tokens

#### Stockage Sécurisé
- **iOS** : Utilisez le Keychain
- **Android** : Utilisez le Keystore
- **React Native** : Utilisez react-native-keychain
- **Flutter** : Utilisez flutter_secure_storage

#### Renouvellement Automatique
```javascript
// Exemple de gestion des tokens
class TokenManager {
  async refreshTokenIfNeeded() {
    const token = await this.getStoredToken();
    if (this.isTokenExpired(token)) {
      const newToken = await this.refreshToken();
      await this.storeToken(newToken);
    }
  }
  
  isTokenExpired(token) {
    const now = Date.now() / 1000;
    return token.expires_at < now;
  }
}
```

## 🛡️ Sécurité

### Bonnes Pratiques

1. **HTTPS Obligatoire** : Utilisez toujours HTTPS en production
2. **Validation des Certificats** : Vérifiez les certificats SSL
3. **Stockage Sécurisé** : Ne stockez jamais les tokens en plain text
4. **Rotation des Secrets** : Changez régulièrement les clés secrètes
5. **Logs de Sécurité** : Surveillez les tentatives d'accès

### Configuration CORS Sécurisée

#### Développement
```yaml
allow_origin: 
  - '^https?://localhost:[0-9]+'
  - '^capacitor://localhost'
```

#### Production
```yaml
allow_origin: 
  - 'https://votre-app-mobile.com'
  - 'https://app.votre-domaine.com'
```

## 📊 Monitoring et Logs

### Logs API
```bash
# Surveiller les logs API
tail -f var/logs/prod.log | grep "API"

# Logs d'authentification
tail -f var/logs/prod.log | grep "OAuth2"
```

### Métriques Recommandées
- Nombre de requêtes API par minute
- Taux d'erreur d'authentification
- Temps de réponse des endpoints
- Utilisation des tokens

## 🔧 Dépannage

### Problèmes Courants

#### 1. Erreur CORS
```
Access to fetch at 'https://oro-instance.com/api/contacts' from origin 'capacitor://localhost' has been blocked by CORS policy
```
**Solution** : Vérifiez la configuration CORS dans `cors_config.yml`

#### 2. Token Expiré
```json
{
  "error": "invalid_token",
  "error_description": "The access token provided has expired"
}
```
**Solution** : Implémentez le renouvellement automatique des tokens

#### 3. Permissions Insuffisantes
```json
{
  "errors": [
    {
      "status": "403",
      "title": "Access Denied"
    }
  ]
}
```
**Solution** : Vérifiez les permissions du rôle utilisateur

### Commandes de Diagnostic

```bash
# Vérifier la configuration OAuth2
php bin/console debug:config trikoder_oauth2_server

# Lister les clients OAuth2
php bin/console trikoder:oauth2:list-clients

# Vérifier les routes API
php bin/console debug:router | grep api

# Tester l'API
curl -X GET "https://votre-instance.com/api/contacts" \
  -H "Authorization: Bearer votre_token"
```

## 📚 Ressources Supplémentaires

### Documentation Officielle
- [OroCRM API Documentation](https://doc.oroinc.com/api/)
- [OAuth2 Server Bundle](https://github.com/trikoder/oauth2-bundle)
- [Nelmio CORS Bundle](https://github.com/nelmio/NelmioCorsBundle)

### Outils de Test
- **Postman** : Collection d'API pour tester les endpoints
- **Insomnia** : Alternative à Postman
- **curl** : Tests en ligne de commande

### Exemples de Code
- Voir le fichier `api_examples.md` pour des exemples détaillés
- Consultez les tests unitaires dans `tests/`

## 🚀 Déploiement

### Checklist de Déploiement

- [ ] Configuration CORS mise à jour pour la production
- [ ] Clés OAuth2 générées et sécurisées
- [ ] Variables d'environnement configurées
- [ ] Permissions utilisateur vérifiées
- [ ] Tests d'intégration passés
- [ ] Monitoring configuré
- [ ] Documentation mise à jour

### Variables d'Environnement de Production

```env
# Production
APP_ENV=prod
APP_DEBUG=false

# Base de données
DATABASE_URL=postgresql://user:password@host:port/database

# OAuth2
ORO_OAUTH_ENCRYPTION_KEY=your_production_encryption_key
ORO_OAUTH_PUBLIC_KEY_PATH=/path/to/oauth_public.key
ORO_OAUTH_PRIVATE_KEY_PATH=/path/to/oauth_private.key

# CORS (domaines de production)
CORS_ALLOWED_ORIGINS=https://votre-app-mobile.com,https://app.votre-domaine.com
```

## 📞 Support

Pour toute question ou problème :
1. Consultez les logs d'erreur
2. Vérifiez la configuration
3. Testez avec les outils de diagnostic
4. Contactez l'équipe de développement

---

**Note** : Ce guide est spécifique à OroCRM 6.1. Pour d'autres versions, consultez la documentation officielle correspondante.