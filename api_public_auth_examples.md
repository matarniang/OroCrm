# Exemples d'utilisation des Endpoints d'Authentification Publique

## Vue d'ensemble

Ces endpoints permettent à votre application mobile de s'authentifier sans avoir besoin d'un token préalable. Ils sont accessibles publiquement et ne nécessitent pas d'authentification.

## 🔐 Endpoints d'Authentification Publique

### Base URL
```
https://votre-oro-instance.com/api/public/auth/
```

## 1. Connexion (Login)

### Endpoint
```
POST /api/public/auth/login
```

### Description
Permet à un utilisateur de se connecter avec son email et mot de passe.

### Headers requis
```http
Content-Type: application/json
Accept: application/json
```

### Corps de la requête
```json
{
  "email": "utilisateur@example.com",
  "password": "motdepasse123"
}
```

### Exemple de requête
```bash
curl -X POST "https://votre-oro-instance.com/api/public/auth/login" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "jean.dupont@example.com",
    "password": "monmotdepasse123"
  }'
```

### Réponse de succès (200)
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ1c2VyX2lkIjoxMjMsImVtYWlsIjoiamVhbi5kdXBvbnRAZXhhbXBsZS5jb20iLCJleHAiOjE2OTk5OTk5OTksImlhdCI6MTY5OTk5NjM5OX0=",
    "refresh_token": "eyJ1c2VyX2lkIjoxMjMsInR5cGUiOiJyZWZyZXNoIiwiZXhwIjoxNzAwNTk5OTk5LCJpYXQiOjE2OTk5OTYzOTl9",
    "token_type": "Bearer",
    "expires_in": 3600,
    "user": {
      "id": 123,
      "email": "jean.dupont@example.com",
      "firstName": "Jean",
      "lastName": "Dupont",
      "roles": ["ROLE_USER", "ROLE_API_USER"]
    }
  }
}
```

### Réponse d'erreur (401)
```json
{
  "success": false,
  "error": "Email ou mot de passe incorrect"
}
```

### Réponse d'erreur de validation (400)
```json
{
  "success": false,
  "error": "Données invalides",
  "errors": {
    "email": "Format d'email invalide",
    "password": "Le mot de passe doit contenir au moins 6 caractères"
  }
}
```

## 2. Rafraîchissement du Token

### Endpoint
```
POST /api/public/auth/refresh
```

### Description
Permet de renouveler un token d'accès en utilisant un token de rafraîchissement.

### Corps de la requête
```json
{
  "refresh_token": "eyJ1c2VyX2lkIjoxMjMsInR5cGUiOiJyZWZyZXNoIiwiZXhwIjoxNzAwNTk5OTk5LCJpYXQiOjE2OTk5OTYzOTl9"
}
```

### Exemple de requête
```bash
curl -X POST "https://votre-oro-instance.com/api/public/auth/refresh" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "refresh_token": "eyJ1c2VyX2lkIjoxMjMsInR5cGUiOiJyZWZyZXNoIiwiZXhwIjoxNzAwNTk5OTk5LCJpYXQiOjE2OTk5OTYzOTl9"
  }'
```

### Réponse de succès (200)
```json
{
  "success": true,
  "data": {
    "access_token": "eyJ1c2VyX2lkIjoxMjMsImVtYWlsIjoiamVhbi5kdXBvbnRAZXhhbXBsZS5jb20iLCJleHAiOjE3MDAwMDAwMDAsImlhdCI6MTY5OTk5NjQwMH0=",
    "refresh_token": "eyJ1c2VyX2lkIjoxMjMsInR5cGUiOiJyZWZyZXNoIiwiZXhwIjoxNzAwNjAwMDAwLCJpYXQiOjE2OTk5OTY0MDB9",
    "token_type": "Bearer",
    "expires_in": 3600
  }
}
```

### Réponse d'erreur (401)
```json
{
  "success": false,
  "error": "Token de rafraîchissement invalide ou expiré"
}
```

## 3. Vérification du Token

### Endpoint
```
POST /api/public/auth/verify
```

### Description
Permet de vérifier si un token d'accès est valide et non expiré.

### Corps de la requête
```json
{
  "access_token": "eyJ1c2VyX2lkIjoxMjMsImVtYWlsIjoiamVhbi5kdXBvbnRAZXhhbXBsZS5jb20iLCJleHAiOjE2OTk5OTk5OTksImlhdCI6MTY5OTk5NjM5OX0="
}
```

### Exemple de requête
```bash
curl -X POST "https://votre-oro-instance.com/api/public/auth/verify" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "access_token": "eyJ1c2VyX2lkIjoxMjMsImVtYWlsIjoiamVhbi5kdXBvbnRAZXhhbXBsZS5jb20iLCJleHAiOjE2OTk5OTk5OTksImlhdCI6MTY5OTk5NjM5OX0="
  }'
```

### Réponse de succès (200)
```json
{
  "success": true,
  "data": {
    "valid": true,
    "user": {
      "id": 123,
      "email": "jean.dupont@example.com",
      "firstName": "Jean",
      "lastName": "Dupont"
    }
  }
}
```

### Réponse d'erreur (401)
```json
{
  "success": false,
  "error": "Token invalide ou expiré"
}
```

## 📱 Utilisation dans l'Application Mobile

### Configuration TypeScript/JavaScript

```typescript
// Configuration de l'API
const API_BASE_URL = 'https://votre-oro-instance.com/api';
const PUBLIC_AUTH_URL = `${API_BASE_URL}/public/auth`;

// Interface pour les réponses d'authentification
interface AuthResponse {
  success: boolean;
  data?: {
    access_token: string;
    refresh_token: string;
    token_type: string;
    expires_in: number;
    user: {
      id: number;
      email: string;
      firstName: string;
      lastName: string;
      roles: string[];
    };
  };
  error?: string;
  errors?: Record<string, string>;
}

// Interface pour la vérification de token
interface TokenVerifyResponse {
  success: boolean;
  data?: {
    valid: boolean;
    user: {
      id: number;
      email: string;
      firstName: string;
      lastName: string;
    };
  };
  error?: string;
}
```

### Service d'Authentification

```typescript
class AuthService {
  private accessToken: string | null = null;
  private refreshToken: string | null = null;
  private tokenExpiry: number | null = null;

  /**
   * Connexion de l'utilisateur
   */
  async login(email: string, password: string): Promise<AuthResponse> {
    try {
      const response = await fetch(`${PUBLIC_AUTH_URL}/login`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({ email, password }),
      });

      const data: AuthResponse = await response.json();

      if (data.success && data.data) {
        // Stocker les tokens
        this.accessToken = data.data.access_token;
        this.refreshToken = data.data.refresh_token;
        this.tokenExpiry = Date.now() + (data.data.expires_in * 1000);

        // Sauvegarder dans le stockage sécurisé
        await this.saveTokens();
      }

      return data;
    } catch (error) {
      console.error('Erreur lors de la connexion:', error);
      throw error;
    }
  }

  /**
   * Rafraîchir le token d'accès
   */
  async refreshAccessToken(): Promise<boolean> {
    if (!this.refreshToken) {
      return false;
    }

    try {
      const response = await fetch(`${PUBLIC_AUTH_URL}/refresh`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({ refresh_token: this.refreshToken }),
      });

      const data: AuthResponse = await response.json();

      if (data.success && data.data) {
        this.accessToken = data.data.access_token;
        this.refreshToken = data.data.refresh_token;
        this.tokenExpiry = Date.now() + (data.data.expires_in * 1000);

        await this.saveTokens();
        return true;
      }

      return false;
    } catch (error) {
      console.error('Erreur lors du rafraîchissement du token:', error);
      return false;
    }
  }

  /**
   * Vérifier la validité du token
   */
  async verifyToken(): Promise<boolean> {
    if (!this.accessToken) {
      return false;
    }

    try {
      const response = await fetch(`${PUBLIC_AUTH_URL}/verify`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: JSON.stringify({ access_token: this.accessToken }),
      });

      const data: TokenVerifyResponse = await response.json();
      return data.success && data.data?.valid === true;
    } catch (error) {
      console.error('Erreur lors de la vérification du token:', error);
      return false;
    }
  }

  /**
   * Obtenir le token d'accès valide
   */
  async getValidAccessToken(): Promise<string | null> {
    // Vérifier si le token est expiré
    if (this.tokenExpiry && Date.now() >= this.tokenExpiry) {
      // Essayer de rafraîchir le token
      const refreshed = await this.refreshAccessToken();
      if (!refreshed) {
        return null;
      }
    }

    return this.accessToken;
  }

  /**
   * Faire une requête authentifiée
   */
  async authenticatedRequest(url: string, options: RequestInit = {}): Promise<Response> {
    const token = await this.getValidAccessToken();
    
    if (!token) {
      throw new Error('Aucun token d\'accès valide disponible');
    }

    const headers = {
      ...options.headers,
      'Authorization': `Bearer ${token}`,
      'Content-Type': 'application/json',
      'Accept': 'application/json',
    };

    return fetch(url, {
      ...options,
      headers,
    });
  }

  /**
   * Sauvegarder les tokens dans le stockage sécurisé
   */
  private async saveTokens(): Promise<void> {
    // Utiliser le stockage sécurisé de votre plateforme
    // Exemple avec react-native-keychain
    if (this.accessToken && this.refreshToken) {
      await Keychain.setInternetCredentials(
        'oro_crm_tokens',
        this.accessToken,
        this.refreshToken
      );
    }
  }

  /**
   * Charger les tokens depuis le stockage sécurisé
   */
  async loadTokens(): Promise<void> {
    try {
      const credentials = await Keychain.getInternetCredentials('oro_crm_tokens');
      if (credentials) {
        this.accessToken = credentials.username;
        this.refreshToken = credentials.password;
      }
    } catch (error) {
      console.error('Erreur lors du chargement des tokens:', error);
    }
  }

  /**
   * Déconnexion
   */
  async logout(): Promise<void> {
    this.accessToken = null;
    this.refreshToken = null;
    this.tokenExpiry = null;

    // Supprimer du stockage sécurisé
    await Keychain.resetInternetCredentials('oro_crm_tokens');
  }
}

// Instance globale du service d'authentification
export const authService = new AuthService();
```

### Utilisation dans un composant React

```typescript
import React, { useState, useEffect } from 'react';
import { authService } from './services/AuthService';

const LoginScreen: React.FC = () => {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const handleLogin = async () => {
    setLoading(true);
    setError('');

    try {
      const response = await authService.login(email, password);
      
      if (response.success) {
        // Connexion réussie, naviguer vers l'écran principal
        navigation.navigate('Home');
      } else {
        setError(response.error || 'Erreur de connexion');
      }
    } catch (error) {
      setError('Erreur de connexion');
    } finally {
      setLoading(false);
    }
  };

  return (
    <View>
      <TextInput
        placeholder="Email"
        value={email}
        onChangeText={setEmail}
        keyboardType="email-address"
        autoCapitalize="none"
      />
      <TextInput
        placeholder="Mot de passe"
        value={password}
        onChangeText={setPassword}
        secureTextEntry
      />
      {error ? <Text style={{ color: 'red' }}>{error}</Text> : null}
      <Button
        title={loading ? 'Connexion...' : 'Se connecter'}
        onPress={handleLogin}
        disabled={loading}
      />
    </View>
  );
};
```

### Utilisation pour les requêtes API

```typescript
// Exemple d'utilisation pour récupérer les contacts
const fetchContacts = async () => {
  try {
    const response = await authService.authenticatedRequest(
      `${API_BASE_URL}/contacts`
    );
    
    if (response.ok) {
      const data = await response.json();
      return data;
    } else {
      throw new Error('Erreur lors de la récupération des contacts');
    }
  } catch (error) {
    console.error('Erreur:', error);
    throw error;
  }
};
```

## 🔒 Sécurité

### Bonnes Pratiques

1. **Stockage Sécurisé** : Utilisez toujours le Keychain (iOS) ou Keystore (Android)
2. **HTTPS Obligatoire** : Utilisez toujours HTTPS en production
3. **Validation des Tokens** : Vérifiez régulièrement la validité des tokens
4. **Gestion des Erreurs** : Gérez proprement les erreurs d'authentification
5. **Logs de Sécurité** : Surveillez les tentatives de connexion

### Gestion des Erreurs

```typescript
const handleAuthError = (error: any) => {
  if (error.status === 401) {
    // Token expiré ou invalide
    authService.logout();
    navigation.navigate('Login');
  } else if (error.status === 403) {
    // Accès refusé
    showAlert('Accès refusé', 'Vous n\'avez pas les permissions nécessaires');
  } else {
    // Autre erreur
    showAlert('Erreur', 'Une erreur est survenue');
  }
};
```

## 📊 Monitoring

### Logs à Surveiller

- Tentatives de connexion échouées
- Utilisation des tokens de rafraîchissement
- Erreurs d'authentification
- Activité suspecte

### Métriques Recommandées

- Taux de succès des connexions
- Durée de vie des tokens
- Fréquence des rafraîchissements
- Erreurs d'authentification par utilisateur