# Guide d'API de Registration Utilisateur Système - OroPlatform

## Vue d'ensemble

Cette implémentation permet de créer une API de registration publique pour les **utilisateurs système** (User) dans OroPlatform, accessible à tous sans authentification préalable.

## Différence entre Customer User et User

- **Customer User** : Utilisateurs clients (frontend) pour les applications e-commerce
- **User** : Utilisateurs système (backend) pour l'administration et les opérations internes

## Structure des fichiers créés

```
src/Acme/Bundle/DemoBundle/
├── Api/
│   ├── Model/
│   │   ├── Account.php                    # Modèle pour Customer User
│   │   └── User.php                       # Modèle pour User système
│   └── Processor/
│       ├── RegisterAccountProcessor.php   # Processeur Customer User
│       └── RegisterUserProcessor.php      # Processeur User système
└── Resources/config/oro/
    ├── api.yml                           # Configuration API User
    ├── api_frontend.yml                  # Configuration API Customer User
    ├── routing.yml                       # Configuration des routes
    ├── app.yml                          # Configuration d'accès public
    └── services.yml                     # Configuration des services
```

## Configuration requise

### 1. Activation de l'inscription dans l'administration

Dans le panneau d'administration OroPlatform :
- Allez dans `Système` > `Configuration` > `Utilisateurs` > `Utilisateurs`
- Vérifiez que l'inscription d'utilisateurs est autorisée
- Configurez les rôles par défaut si nécessaire

### 2. Cache et déploiement

Après avoir ajouté les fichiers, exécutez :

```bash
# Vider le cache
php bin/console cache:clear

# Mettre à jour le schéma de base de données si nécessaire
php bin/console oro:migration:load --force
```

## Utilisation de l'API User

### Endpoint

```
POST /api/registeruser
```

### Headers requis

```
Content-Type: application/vnd.api+json
Accept: application/vnd.api+json
```

### Exemple de requête

```json
{
    "data": {
        "type": "registerusers",
        "attributes": {
            "username": "jdupont",
            "email": "jean.dupont@example.com",
            "firstName": "Jean",
            "lastName": "Dupont",
            "password": "motdepasse123",
            "phone": "+33123456789",
            "jobTitle": "Développeur",
            "department": "IT",
            "enabled": true
        }
    }
}
```

### Exemple de réponse (succès)

```json
{
    "data": {
        "type": "registerusers",
        "id": "1",
        "attributes": {
            "username": "jdupont",
            "email": "jean.dupont@example.com",
            "firstName": "Jean",
            "lastName": "Dupont",
            "phone": "+33123456789",
            "jobTitle": "Développeur",
            "department": "IT",
            "enabled": true
        }
    }
}
```

### Exemple de réponse (erreur)

```json
{
    "errors": [
        {
            "title": "Validation Error",
            "detail": "Un utilisateur avec ce nom d'utilisateur existe déjà.",
            "status": "400"
        }
    ]
}
```

## Champs requis et optionnels

### Champs requis
- `username` : Nom d'utilisateur unique (3-50 caractères, lettres, chiffres, underscores uniquement)
- `email` : Adresse email (format email valide)
- `firstName` : Prénom (2-50 caractères)
- `lastName` : Nom de famille (2-50 caractères)
- `password` : Mot de passe (8-128 caractères)

### Champs optionnels
- `phone` : Numéro de téléphone (max 20 caractères)
- `jobTitle` : Titre du poste (max 100 caractères)
- `department` : Département (max 100 caractères)
- `enabled` : Statut d'activation (boolean, défaut: true)

## Sécurité

### Fonctionnalités de sécurité implémentées

1. **Validation des données** : Tous les champs sont validés selon les contraintes définies
2. **Vérification d'unicité** : L'username et l'email doivent être uniques
3. **Hachage du mot de passe** : Utilisation du système de hachage Symfony
4. **Logging** : Toutes les inscriptions sont loggées
5. **Gestion d'erreurs** : Messages d'erreur appropriés sans exposition d'informations sensibles
6. **Rôle par défaut** : Attribution automatique du rôle ROLE_USER

### Accès public

L'API est configurée pour être accessible sans authentification via la configuration dans `app.yml` :

```yaml
oro_api:
    api:
        non_authenticated_visitors_api_resources:
            - Acme\Bundle\DemoBundle\Api\Model\User
```

## Tests

### Test avec cURL

```bash
curl -X POST http://votre-domaine.com/api/registeruser \
  -H "Content-Type: application/vnd.api+json" \
  -H "Accept: application/vnd.api+json" \
  -d '{
    "data": {
      "type": "registerusers",
      "attributes": {
        "username": "testuser",
        "email": "test@example.com",
        "firstName": "Test",
        "lastName": "User",
        "password": "password123",
        "jobTitle": "Testeur",
        "department": "QA"
      }
    }
  }'
```

### Test avec JavaScript

```javascript
const response = await fetch('/api/registeruser', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/vnd.api+json',
        'Accept': 'application/vnd.api+json'
    },
    body: JSON.stringify({
        data: {
            type: 'registerusers',
            attributes: {
                username: 'jdupont',
                email: 'jean.dupont@example.com',
                firstName: 'Jean',
                lastName: 'Dupont',
                password: 'motdepasse123',
                phone: '+33123456789',
                jobTitle: 'Développeur',
                department: 'IT',
                enabled: true
            }
        }
    })
});

const result = await response.json();
console.log(result);
```

## Comparaison des deux APIs

| Aspect | Customer User API | User API |
|--------|------------------|----------|
| **Endpoint** | `/api/registeraccount` | `/api/registeruser` |
| **Type** | `registeraccounts` | `registerusers` |
| **Entité** | CustomerUser | User |
| **Usage** | E-commerce, clients | Administration, système |
| **Rôles** | ROLE_FRONTEND_USER | ROLE_USER |
| **Configuration** | `api_frontend.yml` | `api.yml` |
| **Contrôleur** | FrontendRestApiController | RestApiController |

## Personnalisation

### Ajouter des champs supplémentaires

1. Modifiez le modèle `User.php` pour ajouter les nouveaux champs
2. Mettez à jour la configuration dans `api.yml`
3. Adaptez le processeur `RegisterUserProcessor.php` si nécessaire

### Modifier la logique d'inscription

Éditez le fichier `RegisterUserProcessor.php` pour personnaliser :
- L'assignation des rôles
- La validation des données
- Les notifications par email
- La création de profils utilisateur

### Changer le rôle par défaut

Dans `RegisterUserProcessor.php`, modifiez la ligne :
```php
$defaultRole = $this->entityManager->getRepository(Role::class)
    ->findOneBy(['role' => 'ROLE_USER']); // Changez ici le rôle
```

## Dépannage

### Problèmes courants

1. **Erreur 404** : Vérifiez que les routes sont bien configurées et que le cache est vidé
2. **Erreur 403** : Vérifiez la configuration d'accès public dans `app.yml`
3. **Erreur de validation** : Vérifiez les contraintes dans `api.yml`
4. **Erreur de base de données** : Vérifiez que l'entité User existe et que les rôles sont configurés

### Logs

Consultez les logs pour diagnostiquer les problèmes :
```bash
tail -f var/logs/prod.log
```

## Support

Pour plus d'informations, consultez la documentation officielle d'OroPlatform :
- [API Developer Guide](https://doc.oroinc.com/backend/api/)
- [User Management](https://doc.oroinc.com/backend/entities/users/)