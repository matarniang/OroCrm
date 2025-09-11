#!/bin/bash

# Script de test pour les endpoints d'authentification publique
# Ce script teste tous les endpoints d'authentification publique

set -e

# Couleurs pour les messages
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuration
BASE_URL="http://localhost:8000"  # Modifiez selon votre configuration
API_BASE_URL="${BASE_URL}/api"
PUBLIC_AUTH_URL="${API_BASE_URL}/public/auth"

# Variables pour stocker les tokens
ACCESS_TOKEN=""
REFRESH_TOKEN=""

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

# Fonction pour faire une requête HTTP
make_request() {
    local method=$1
    local url=$2
    local data=$3
    local headers=$4
    
    if [ -n "$data" ]; then
        if [ -n "$headers" ]; then
            curl -s -X "$method" "$url" -H "$headers" -d "$data"
        else
            curl -s -X "$method" "$url" -H "Content-Type: application/json" -d "$data"
        fi
    else
        if [ -n "$headers" ]; then
            curl -s -X "$method" "$url" -H "$headers"
        else
            curl -s -X "$method" "$url"
        fi
    fi
}

# Test 1: Vérifier que les endpoints sont accessibles
test_endpoints_accessibility() {
    log_info "Test 1: Vérification de l'accessibilité des endpoints"
    
    # Test de l'endpoint de connexion
    response=$(make_request "POST" "${PUBLIC_AUTH_URL}/login" '{"email":"test@example.com","password":"test123"}')
    
    if echo "$response" | grep -q "success"; then
        log_success "Endpoint de connexion accessible"
    else
        log_warning "Endpoint de connexion non accessible ou erreur: $response"
    fi
    
    # Test de l'endpoint de rafraîchissement
    response=$(make_request "POST" "${PUBLIC_AUTH_URL}/refresh" '{"refresh_token":"test"}')
    
    if echo "$response" | grep -q "success\|error"; then
        log_success "Endpoint de rafraîchissement accessible"
    else
        log_warning "Endpoint de rafraîchissement non accessible"
    fi
    
    # Test de l'endpoint de vérification
    response=$(make_request "POST" "${PUBLIC_AUTH_URL}/verify" '{"access_token":"test"}')
    
    if echo "$response" | grep -q "success\|error"; then
        log_success "Endpoint de vérification accessible"
    else
        log_warning "Endpoint de vérification non accessible"
    fi
}

# Test 2: Test de validation des données
test_data_validation() {
    log_info "Test 2: Test de validation des données"
    
    # Test avec des données manquantes
    response=$(make_request "POST" "${PUBLIC_AUTH_URL}/login" '{}')
    
    if echo "$response" | grep -q "Données invalides\|Données JSON invalides"; then
        log_success "Validation des données manquantes fonctionne"
    else
        log_warning "Validation des données manquantes ne fonctionne pas: $response"
    fi
    
    # Test avec un email invalide
    response=$(make_request "POST" "${PUBLIC_AUTH_URL}/login" '{"email":"email-invalide","password":"test123"}')
    
    if echo "$response" | grep -q "Format d'\''email invalide\|Données invalides"; then
        log_success "Validation de l'email fonctionne"
    else
        log_warning "Validation de l'email ne fonctionne pas: $response"
    fi
    
    # Test avec un mot de passe trop court
    response=$(make_request "POST" "${PUBLIC_AUTH_URL}/login" '{"email":"test@example.com","password":"123"}')
    
    if echo "$response" | grep -q "6 caractères\|Données invalides"; then
        log_success "Validation du mot de passe fonctionne"
    else
        log_warning "Validation du mot de passe ne fonctionne pas: $response"
    fi
}

# Test 3: Test de connexion avec des credentials valides
test_valid_login() {
    log_info "Test 3: Test de connexion avec des credentials valides"
    
    # Remplacez par des credentials valides pour votre instance OroCRM
    local email="admin@example.com"  # Modifiez selon votre configuration
    local password="admin123"        # Modifiez selon votre configuration
    
    log_warning "Utilisation des credentials: $email / $password"
    log_warning "Modifiez ces credentials dans le script pour vos tests"
    
    response=$(make_request "POST" "${PUBLIC_AUTH_URL}/login" "{\"email\":\"$email\",\"password\":\"$password\"}")
    
    if echo "$response" | grep -q '"success":true'; then
        log_success "Connexion réussie"
        
        # Extraire les tokens
        ACCESS_TOKEN=$(echo "$response" | grep -o '"access_token":"[^"]*"' | cut -d'"' -f4)
        REFRESH_TOKEN=$(echo "$response" | grep -o '"refresh_token":"[^"]*"' | cut -d'"' -f4)
        
        if [ -n "$ACCESS_TOKEN" ] && [ -n "$REFRESH_TOKEN" ]; then
            log_success "Tokens extraits avec succès"
        else
            log_warning "Impossible d'extraire les tokens"
        fi
    else
        log_warning "Connexion échouée: $response"
    fi
}

# Test 4: Test de vérification du token
test_token_verification() {
    log_info "Test 4: Test de vérification du token"
    
    if [ -z "$ACCESS_TOKEN" ]; then
        log_warning "Aucun token d'accès disponible, test ignoré"
        return
    fi
    
    response=$(make_request "POST" "${PUBLIC_AUTH_URL}/verify" "{\"access_token\":\"$ACCESS_TOKEN\"}")
    
    if echo "$response" | grep -q '"valid":true'; then
        log_success "Vérification du token réussie"
    else
        log_warning "Vérification du token échouée: $response"
    fi
}

# Test 5: Test de rafraîchissement du token
test_token_refresh() {
    log_info "Test 5: Test de rafraîchissement du token"
    
    if [ -z "$REFRESH_TOKEN" ]; then
        log_warning "Aucun token de rafraîchissement disponible, test ignoré"
        return
    fi
    
    response=$(make_request "POST" "${PUBLIC_AUTH_URL}/refresh" "{\"refresh_token\":\"$REFRESH_TOKEN\"}")
    
    if echo "$response" | grep -q '"success":true'; then
        log_success "Rafraîchissement du token réussi"
        
        # Extraire le nouveau token d'accès
        NEW_ACCESS_TOKEN=$(echo "$response" | grep -o '"access_token":"[^"]*"' | cut -d'"' -f4)
        if [ -n "$NEW_ACCESS_TOKEN" ]; then
            ACCESS_TOKEN="$NEW_ACCESS_TOKEN"
            log_success "Nouveau token d'accès extrait"
        fi
    else
        log_warning "Rafraîchissement du token échoué: $response"
    fi
}

# Test 6: Test d'accès à l'API protégée
test_protected_api_access() {
    log_info "Test 6: Test d'accès à l'API protégée"
    
    if [ -z "$ACCESS_TOKEN" ]; then
        log_warning "Aucun token d'accès disponible, test ignoré"
        return
    fi
    
    # Test d'accès à l'endpoint des contacts
    response=$(make_request "GET" "${API_BASE_URL}/contacts" "" "Authorization: Bearer $ACCESS_TOKEN")
    
    if echo "$response" | grep -q '"data"\|"errors"'; then
        log_success "Accès à l'API protégée réussi"
    else
        log_warning "Accès à l'API protégée échoué: $response"
    fi
}

# Test 7: Test avec un token invalide
test_invalid_token() {
    log_info "Test 7: Test avec un token invalide"
    
    # Test de vérification avec un token invalide
    response=$(make_request "POST" "${PUBLIC_AUTH_URL}/verify" '{"access_token":"token_invalide"}')
    
    if echo "$response" | grep -q '"success":false'; then
        log_success "Rejet du token invalide fonctionne"
    else
        log_warning "Rejet du token invalide ne fonctionne pas: $response"
    fi
    
    # Test d'accès à l'API avec un token invalide
    response=$(make_request "GET" "${API_BASE_URL}/contacts" "" "Authorization: Bearer token_invalide")
    
    if echo "$response" | grep -q '"success":false\|"error"'; then
        log_success "Rejet de l'accès API avec token invalide fonctionne"
    else
        log_warning "Rejet de l'accès API avec token invalide ne fonctionne pas: $response"
    fi
}

# Fonction principale
main() {
    log_info "Début des tests des endpoints d'authentification publique"
    log_info "URL de base: $BASE_URL"
    echo ""
    
    # Exécuter tous les tests
    test_endpoints_accessibility
    echo ""
    
    test_data_validation
    echo ""
    
    test_valid_login
    echo ""
    
    test_token_verification
    echo ""
    
    test_token_refresh
    echo ""
    
    test_protected_api_access
    echo ""
    
    test_invalid_token
    echo ""
    
    log_info "Tests terminés"
    echo ""
    log_info "Résumé:"
    log_info "- Vérifiez les messages de succès (vert) et d'avertissement (jaune)"
    log_info "- Les tests de connexion nécessitent des credentials valides"
    log_info "- Modifiez les variables BASE_URL et credentials selon votre configuration"
}

# Vérifier que curl est disponible
if ! command -v curl &> /dev/null; then
    log_error "curl n'est pas installé. Veuillez l'installer pour exécuter les tests."
    exit 1
fi

# Exécuter les tests
main