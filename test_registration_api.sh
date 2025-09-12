#!/bin/bash

# Script de test pour l'endpoint d'inscription
# Usage: ./test_registration_api.sh

BASE_URL="http://localhost"
ENDPOINT="/api/register"

echo "=== Test de l'endpoint d'inscription mobile ==="
echo "URL: ${BASE_URL}${ENDPOINT}"
echo ""

# Test 1: Inscription avec des données valides
echo "Test 1: Inscription avec des données valides"
curl -X POST "${BASE_URL}${ENDPOINT}" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test@example.com",
    "password": "password123",
    "firstName": "John",
    "lastName": "Doe"
  }' \
  -w "\nHTTP Status: %{http_code}\n" \
  -s

echo ""
echo "---"

# Test 2: Test avec email invalide
echo "Test 2: Test avec email invalide"
curl -X POST "${BASE_URL}${ENDPOINT}" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "invalid-email",
    "password": "password123",
    "firstName": "John",
    "lastName": "Doe"
  }' \
  -w "\nHTTP Status: %{http_code}\n" \
  -s

echo ""
echo "---"

# Test 3: Test avec mot de passe trop court
echo "Test 3: Test avec mot de passe trop court"
curl -X POST "${BASE_URL}${ENDPOINT}" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test2@example.com",
    "password": "123",
    "firstName": "Jane",
    "lastName": "Smith"
  }' \
  -w "\nHTTP Status: %{http_code}\n" \
  -s

echo ""
echo "---"

# Test 4: Test avec données manquantes
echo "Test 4: Test avec données manquantes"
curl -X POST "${BASE_URL}${ENDPOINT}" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test3@example.com",
    "password": "password123"
  }' \
  -w "\nHTTP Status: %{http_code}\n" \
  -s

echo ""
echo "---"

# Test 5: Test avec JSON invalide
echo "Test 5: Test avec JSON invalide"
curl -X POST "${BASE_URL}${ENDPOINT}" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "test4@example.com",
    "password": "password123",
    "firstName": "Bob",
    "lastName": "Johnson"
  ' \
  -w "\nHTTP Status: %{http_code}\n" \
  -s

echo ""
echo "=== Fin des tests ==="