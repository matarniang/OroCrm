#!/bin/bash

# Script de configuration de l'API OroCRM pour l'application mobile
# Ce script automatise la configuration de l'API mobile

set -e

echo "🚀 Configuration de l'API OroCRM pour l'application mobile..."

# Couleurs pour les messages
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Fonction pour afficher les messages
log_info() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

log_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

log_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Vérifier que nous sommes dans le bon répertoire
if [ ! -f "composer.json" ]; then
    log_error "Ce script doit être exécuté depuis la racine du projet OroCRM"
    exit 1
fi

# Vérifier que PHP est disponible
if ! command -v php &> /dev/null; then
    log_error "PHP n'est pas installé ou n'est pas dans le PATH"
    exit 1
fi

log_info "Vérification des prérequis..."

# 1. Installer les dépendances si nécessaire
log_info "Installation des dépendances..."
if [ ! -d "vendor/nelmio/cors-bundle" ]; then
    log_info "Installation du bundle CORS..."
    composer require nelmio/cors-bundle
    log_success "Bundle CORS installé"
else
    log_success "Bundle CORS déjà installé"
fi

# 2. Générer les clés OAuth2
log_info "Génération des clés OAuth2..."
if [ ! -f "var/oauth_private.key" ] || [ ! -f "var/oauth_public.key" ]; then
    log_info "Génération des nouvelles clés OAuth2..."
    
    # Créer le répertoire var s'il n'existe pas
    mkdir -p var
    
    # Générer la clé privée
    openssl genrsa -out var/oauth_private.key 2048
    
    # Générer la clé publique
    openssl rsa -in var/oauth_private.key -pubout -out var/oauth_public.key
    
    # Définir les permissions appropriées
    chmod 600 var/oauth_private.key
    chmod 644 var/oauth_public.key
    
    log_success "Clés OAuth2 générées"
else
    log_success "Clés OAuth2 déjà présentes"
fi

# 3. Mettre à jour la configuration
log_info "Mise à jour de la configuration..."

# Vérifier si les imports sont déjà présents dans config.yml
if ! grep -q "config_mobile_api.yml" config/config.yml; then
    log_info "Ajout de la configuration mobile API..."
    
    # Créer une sauvegarde
    cp config/config.yml config/config.yml.backup
    
    # Ajouter l'import
    sed -i '/imports:/a\    - { resource: config_mobile_api.yml }' config/config.yml
    
    log_success "Configuration mobile API ajoutée"
else
    log_success "Configuration mobile API déjà présente"
fi

# 4. Mettre à jour la base de données
log_info "Mise à jour du schéma de base de données..."
php bin/console doctrine:schema:update --force --no-interaction
log_success "Schéma de base de données mis à jour"

# 5. Créer le client OAuth2
log_info "Création du client OAuth2 pour l'application mobile..."

# Vérifier si le client existe déjà
if ! php bin/console trikoder:oauth2:list-clients | grep -q "mobile_app_client"; then
    log_info "Création du client OAuth2..."
    php bin/console trikoder:oauth2:create-client \
        --identifier=mobile_app_client \
        --secret=mobile_app_secret_key_change_in_production \
        --grant-type=password \
        --grant-type=refresh_token \
        --grant-type=client_credentials \
        --scope=api \
        --no-interaction
    
    log_success "Client OAuth2 créé"
else
    log_success "Client OAuth2 déjà présent"
fi

# 6. Créer le rôle API
log_info "Création du rôle API..."

if ! php bin/console oro:user:role:list | grep -q "ROLE_API_USER"; then
    log_info "Création du rôle ROLE_API_USER..."
    php bin/console oro:user:role:create ROLE_API_USER "API User for Mobile App" --no-interaction
    
    log_info "Configuration des permissions du rôle API..."
    php bin/console oro:user:role:permission:set ROLE_API_USER \
        --permissions=oro_contact_view,oro_contact_create,oro_contact_edit,oro_contact_delete,oro_account_view,oro_account_create,oro_account_edit,oro_account_delete,oro_lead_view,oro_lead_create,oro_lead_edit,oro_lead_delete,oro_opportunity_view,oro_opportunity_create,oro_opportunity_edit,oro_opportunity_delete \
        --no-interaction
    
    log_success "Rôle API créé et configuré"
else
    log_success "Rôle API déjà présent"
fi

# 7. Vider le cache
log_info "Vidage du cache..."
php bin/console cache:clear --no-interaction
log_success "Cache vidé"

# 8. Vérifier la configuration
log_info "Vérification de la configuration..."

# Vérifier les routes API
if php bin/console debug:router | grep -q "api/"; then
    log_success "Routes API configurées"
else
    log_warning "Aucune route API trouvée"
fi

# Vérifier les clients OAuth2
if php bin/console trikoder:oauth2:list-clients | grep -q "mobile_app_client"; then
    log_success "Client OAuth2 configuré"
else
    log_error "Client OAuth2 non trouvé"
fi

# 9. Afficher les informations de configuration
log_info "Configuration terminée !"
echo ""
echo "📋 Informations de configuration :"
echo "=================================="
echo ""
echo "🔑 Client OAuth2 :"
echo "   - ID: mobile_app_client"
echo "   - Secret: mobile_app_secret_key_change_in_production"
echo "   - Grants: password, refresh_token, client_credentials"
echo "   - Scope: api"
echo ""
echo "🌐 Endpoints API :"
echo "   - Base URL: https://votre-domaine.com/api/"
echo "   - Token: https://votre-domaine.com/oauth/v2/token"
echo "   - Documentation: https://votre-domaine.com/api/doc"
echo ""
echo "👤 Rôle créé :"
echo "   - ROLE_API_USER (avec permissions CRM complètes)"
echo ""
echo "📁 Fichiers de configuration créés :"
echo "   - config/api_config.yml"
echo "   - config/oauth2_config.yml"
echo "   - config/security_api.yml"
echo "   - config/cors_config.yml"
echo "   - config/cors_production.yml"
echo "   - config/config_mobile_api.yml"
echo ""
echo "📚 Documentation :"
echo "   - GUIDE_CONFIGURATION_API_MOBILE.md"
echo "   - api_examples.md"
echo ""
echo "⚠️  Actions requises :"
echo "   1. Modifiez le secret OAuth2 en production"
echo "   2. Configurez les domaines CORS pour la production"
echo "   3. Testez l'API avec les exemples fournis"
echo "   4. Configurez le monitoring et les logs"
echo ""
log_success "Configuration de l'API mobile terminée avec succès !"