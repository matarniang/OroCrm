# Guide d'API de Registration Publique - OroCommerce

## Vue d'ensemble

Cette implémentation permet de créer une API de registration publique accessible à tous les utilisateurs sans authentification préalable dans OroCommerce/OroPlatform.

## Structure des fichiers créés

```
src/Acme/Bundle/DemoBundle/
├── Api/
│   ├── Model/
│   │   └── Account.php                    # Modèle de données pour l'inscription
│   └── Processor/
│       └── RegisterAccountProcessor.php   # Processeur de logique métier
└── Resources/config/oro/
    ├── api_frontend.yml                   # Configuration de l'API
    ├── routing.yml                        # Configuration des routes
    ├── app.yml                           # Configuration d'accès public
    └── services.yml                      # Configuration des services
```

## Configuration requise

### 1. Activation de l'inscription dans l'administration

Dans le panneau d'administration OroCommerce :
- Allez dans `Système` > `Configuration` > `Commerce` > `Client` > `Utilisateurs clients`
- Activez l'option `Inscription autorisée`
- Configurez les options de confirmation par email si nécessaire

### 2. Cache et déploiement

Après avoir ajouté les fichiers, exécutez :

```bash
# Vider le cache
php bin/console cache:clear

# Mettre à jour le schéma de base de données si nécessaire
php bin/console oro:migration:load --force
```

## Utilisation de l'API

### Endpoint

```
POST /api/registeraccount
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
        "type": "registeraccounts",
        "attributes": {
            "firstName": "Jean",
            "lastName": "Dupont",
            "email": "jean.dupont@example.com",
            "password": "motdepasse123",
            "phone": "+33123456789",
            "company": "Mon Entreprise"
        }
    }
}
```

### Exemple de réponse (succès)

```json
{
    "data": {
        "type": "registeraccounts",
        "id": "1",
        "attributes": {
            "firstName": "Jean",
            "lastName": "Dupont",
            "email": "jean.dupont@example.com",
            "phone": "+33123456789",
            "company": "Mon Entreprise"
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
            "detail": "Un utilisateur avec cet email existe déjà.",
            "status": "400"
        }
    ]
}
```

## Champs requis et optionnels

### Champs requis
- `firstName` : Prénom (2-50 caractères)
- `lastName` : Nom de famille (2-50 caractères)
- `email` : Adresse email (format email valide)
- `password` : Mot de passe (8-128 caractères)

### Champs optionnels
- `phone` : Numéro de téléphone (max 20 caractères)
- `company` : Nom de l'entreprise (max 100 caractères)

## Sécurité

### Fonctionnalités de sécurité implémentées

1. **Validation des données** : Tous les champs sont validés selon les contraintes définies
2. **Vérification d'unicité** : L'email doit être unique
3. **Hachage du mot de passe** : Utilisation du système de hachage Symfony
4. **Logging** : Toutes les inscriptions sont loggées
5. **Gestion d'erreurs** : Messages d'erreur appropriés sans exposition d'informations sensibles

### Accès public

L'API est configurée pour être accessible sans authentification via la configuration dans `app.yml` :

```yaml
oro_customer:
    frontend_api:
        non_authenticated_visitors_api_resources:
            - Acme\Bundle\DemoBundle\Api\Model\Account
```

## Tests

### Test avec cURL

```bash
curl -X POST http://votre-domaine.com/api/registeraccount \
  -H "Content-Type: application/vnd.api+json" \
  -H "Accept: application/vnd.api+json" \
  -d '{
    "data": {
      "type": "registeraccounts",
      "attributes": {
        "firstName": "Test",
        "lastName": "User",
        "email": "test@example.com",
        "password": "password123"
      }
    }
  }'
```

### Test avec JavaScript

```javascript
const response = await fetch('/api/registeraccount', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/vnd.api+json',
        'Accept': 'application/vnd.api+json'
    },
    body: JSON.stringify({
        data: {
            type: 'registeraccounts',
            attributes: {
                firstName: 'Jean',
                lastName: 'Dupont',
                email: 'jean.dupont@example.com',
                password: 'motdepasse123',
                phone: '+33123456789',
                company: 'Mon Entreprise'
            }
        }
    })
});

const result = await response.json();
console.log(result);
```

## Personnalisation

### Ajouter des champs supplémentaires

1. Modifiez le modèle `Account.php` pour ajouter les nouveaux champs
2. Mettez à jour la configuration dans `api_frontend.yml`
3. Adaptez le processeur `RegisterAccountProcessor.php` si nécessaire

### Modifier la logique d'inscription

Éditez le fichier `RegisterAccountProcessor.php` pour personnaliser :
- La création du customer
- L'assignation des rôles
- La validation des données
- Les notifications par email

## Dépannage

### Problèmes courants

1. **Erreur 404** : Vérifiez que les routes sont bien configurées et que le cache est vidé
2. **Erreur 403** : Vérifiez la configuration d'accès public dans `app.yml`
3. **Erreur de validation** : Vérifiez les contraintes dans `api_frontend.yml`
4. **Erreur de base de données** : Vérifiez que les entités Customer et CustomerUser existent

### Logs

Consultez les logs pour diagnostiquer les problèmes :
```bash
tail -f var/logs/prod.log
```

## Support

Pour plus d'informations, consultez la documentation officielle d'OroCommerce :
- [API Developer Guide](https://doc.oroinc.com/backend/api/)
- [Storefront API](https://doc.oroinc.com/4.1/backend/api/storefront/)