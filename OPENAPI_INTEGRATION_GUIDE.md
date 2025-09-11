# Guide d'intégration OpenAPI - OroCRM

Ce guide explique comment exposer votre API publique dans la gestion des spécifications OpenAPI d'OroCRM.

## ✅ Configuration effectuée

### 1. Annotations OpenAPI ajoutées
- ✅ **@OA\Tag** : Tag "Public Client Registration" pour grouper les endpoints
- ✅ **@OA\Post** : Documentation complète pour chaque endpoint
- ✅ **@OA\RequestBody** : Schéma des données d'entrée
- ✅ **@OA\Response** : Documentation des réponses (succès et erreurs)
- ✅ **@OA\Property** : Détail de chaque propriété avec exemples

### 2. Fichiers de configuration créés
- ✅ **config/api_platform.yml** : Configuration API Platform
- ✅ **config/oro_api.yml** : Configuration spécifique OroCRM
- ✅ **Intégration dans config.yml** : Import des configurations

## 🎯 Comment accéder à l'API dans l'interface OroCRM

### Étape 1 : Vider le cache
```bash
php bin/console cache:clear
```

### Étape 2 : Accéder à l'interface d'administration
1. Connectez-vous à l'interface d'administration OroCRM
2. Allez dans **Configuration** → **API** → **Gestion des spécifications OpenAPI**
3. Vous devriez voir votre API "Public Client Registration"

### Étape 3 : Visualiser la documentation
- L'API sera listée avec le tag "Public Client Registration"
- Vous pourrez voir les endpoints :
  - `POST /api/public/client/register`
  - `POST /api/public/client/check-email`

## 📋 Endpoints exposés

### 1. Inscription d'un client
```
POST /api/public/client/register
```
**Description** : Permet à un nouveau client de s'inscrire publiquement

**Paramètres requis** :
- email (string, format email)
- password (string, min 6 caractères)
- firstName (string, 2-50 caractères)
- lastName (string, 2-50 caractères)
- phone (string, 8-20 caractères)
- companyName (string, 2-100 caractères)
- address (string, 10-200 caractères)
- city (string, 2-50 caractères)
- postalCode (string, 4-10 caractères)
- country (string, code ISO 2 lettres)

### 2. Vérification d'email
```
POST /api/public/client/check-email
```
**Description** : Vérifie la disponibilité d'un email

**Paramètres requis** :
- email (string, format email)

## 🔧 Configuration avancée

### Personnaliser l'URL de base
Modifiez dans `config/config.yml` :
```yaml
env(ORO_API_BASE_URL): 'https://votre-domaine.com'
```

### Ajouter des tags supplémentaires
Dans le contrôleur, ajoutez d'autres tags :
```php
@OA\Tag(name="Public Client Registration", description="API publique pour l'inscription des clients")
@OA\Tag(name="Mobile API", description="APIs pour l'application mobile")
```

### Configurer l'authentification
Si vous voulez ajouter une authentification API Key :
```yaml
# Dans config/api_platform.yml
swagger:
    api_keys:
        apiKey:
            type: 'apiKey'
            name: 'X-API-Key'
            in: 'header'
```

## 🚀 Test de l'intégration

### 1. Vérifier que l'API est exposée
```bash
# Accéder à la documentation Swagger
curl http://votre-serveur.com/api/doc
```

### 2. Tester un endpoint
```bash
curl -X POST http://votre-serveur.com/api/public/client/check-email \
  -H "Content-Type: application/json" \
  -d '{"email": "test@example.com"}'
```

### 3. Vérifier dans l'interface OroCRM
- Allez dans **Configuration** → **API** → **Gestion des spécifications OpenAPI**
- Vérifiez que votre API apparaît dans la liste
- Cliquez pour voir la documentation complète

## 📝 Notes importantes

1. **Cache** : N'oubliez pas de vider le cache après les modifications
2. **Permissions** : Vérifiez que l'utilisateur a les permissions pour voir les APIs
3. **Environnement** : La configuration peut varier selon l'environnement (dev/prod)
4. **Versioning** : Vous pouvez versionner votre API en modifiant le tag

## 🔍 Dépannage

### L'API n'apparaît pas dans l'interface
1. Vérifiez que le cache est vidé
2. Vérifiez les logs d'erreur
3. Vérifiez que les fichiers de configuration sont bien importés

### Erreurs de syntaxe OpenAPI
1. Vérifiez la syntaxe des annotations
2. Utilisez un validateur OpenAPI en ligne
3. Vérifiez que tous les imports sont corrects

### Problèmes de permissions
1. Vérifiez les rôles de l'utilisateur
2. Vérifiez les permissions API dans OroCRM
3. Contactez l'administrateur système