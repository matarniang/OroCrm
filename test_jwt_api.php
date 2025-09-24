<?php

/**
 * Script de test pour valider que le JWT généré fonctionne avec les APIs Oro
 */

// Configuration
$baseUrl = 'http://localhost:8000'; // URL de votre instance OroCRM
$phoneNumber = '+33123456789';
$otpCode = '123456';

echo "🧪 Test du workflow SMS → OTP → JWT → API OroCRM\n";
echo "================================================\n\n";

// Étape 1: Envoyer SMS
echo "📱 Étape 1: Envoi du SMS...\n";
$smsResponse = sendSms($baseUrl, $phoneNumber);
if (!$smsResponse['success']) {
    echo "❌ Erreur envoi SMS: " . $smsResponse['error'] . "\n";
    exit(1);
}
echo "✅ SMS envoyé: " . $smsResponse['message_id'] . "\n\n";

// Attendre que l'utilisateur entre le code (simulation)
echo "⏳ Veuillez entrer le code OTP reçu par SMS...\n";
echo "Code OTP: " . $otpCode . "\n\n";

// Étape 2: Vérifier OTP et créer compte
echo "🔐 Étape 2: Vérification OTP et création du compte...\n";
$verifyResponse = verifyOtp($baseUrl, $phoneNumber, $otpCode);
if (!$verifyResponse['success']) {
    echo "❌ Erreur vérification OTP: " . $verifyResponse['error'] . "\n";
    exit(1);
}

$accessToken = $verifyResponse['access_token'];
echo "✅ Compte créé et JWT généré\n";
echo "   - User ID: " . $verifyResponse['user']['id'] . "\n";
echo "   - Account ID: " . $verifyResponse['account']['id'] . "\n";
echo "   - Contact ID: " . $verifyResponse['contact']['id'] . "\n";
echo "   - Opportunity ID: " . $verifyResponse['opportunity']['id'] . "\n";
echo "   - Token: " . substr($accessToken, 0, 50) . "...\n\n";

// Étape 3: Tester les APIs Oro avec le JWT
echo "🔗 Étape 3: Test des APIs Oro avec le JWT...\n";

// Test 1: /api/userprofile
echo "📊 Test API /api/userprofile...\n";
$profileResponse = testApiEndpoint($baseUrl . '/api/userprofile', $accessToken);
if ($profileResponse['success']) {
    echo "✅ /api/userprofile: OK\n";
    echo "   - Username: " . ($profileResponse['data']['username'] ?? 'N/A') . "\n";
    echo "   - Email: " . ($profileResponse['data']['email'] ?? 'N/A') . "\n";
} else {
    echo "❌ /api/userprofile: " . $profileResponse['error'] . "\n";
}

// Test 2: /api/users (liste des utilisateurs)
echo "👥 Test API /api/users...\n";
$usersResponse = testApiEndpoint($baseUrl . '/api/users', $accessToken);
if ($usersResponse['success']) {
    echo "✅ /api/users: OK\n";
    echo "   - Nombre d'utilisateurs: " . count($usersResponse['data'] ?? []) . "\n";
} else {
    echo "❌ /api/users: " . $usersResponse['error'] . "\n";
}

// Test 3: /api/accounts
echo "🏢 Test API /api/accounts...\n";
$accountsResponse = testApiEndpoint($baseUrl . '/api/accounts', $accessToken);
if ($accountsResponse['success']) {
    echo "✅ /api/accounts: OK\n";
    echo "   - Nombre d'accounts: " . count($accountsResponse['data'] ?? []) . "\n";
} else {
    echo "❌ /api/accounts: " . $accountsResponse['error'] . "\n";
}

// Test 4: /api/contacts
echo "📞 Test API /api/contacts...\n";
$contactsResponse = testApiEndpoint($baseUrl . '/api/contacts', $accessToken);
if ($contactsResponse['success']) {
    echo "✅ /api/contacts: OK\n";
    echo "   - Nombre de contacts: " . count($contactsResponse['data'] ?? []) . "\n";
} else {
    echo "❌ /api/contacts: " . $contactsResponse['error'] . "\n";
}

echo "\n🎉 Test terminé!\n";
echo "================================================\n";

/**
 * Fonctions utilitaires
 */

function sendSms($baseUrl, $phoneNumber) {
    $url = $baseUrl . '/api/sms/send';
    $data = ['phone_number' => $phoneNumber];
    
    $response = makeHttpRequest($url, 'POST', $data);
    return json_decode($response, true);
}

function verifyOtp($baseUrl, $phoneNumber, $otpCode) {
    $url = $baseUrl . '/api/sms/verify';
    $data = [
        'phone_number' => $phoneNumber,
        'otp_code' => $otpCode,
        'user_data' => [
            'first_name' => 'Test',
            'last_name' => 'User',
            'account_name' => 'Test Account',
            'opportunity_name' => 'Test Opportunity'
        ]
    ];
    
    $response = makeHttpRequest($url, 'POST', $data);
    return json_decode($response, true);
}

function testApiEndpoint($url, $accessToken) {
    $response = makeHttpRequest($url, 'GET', null, [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json'
    ]);
    
    $data = json_decode($response, true);
    
    if ($data === null) {
        return ['success' => false, 'error' => 'Invalid JSON response'];
    }
    
    // Vérifier si c'est une erreur
    if (isset($data['error']) || isset($data['message'])) {
        return ['success' => false, 'error' => $data['error'] ?? $data['message']];
    }
    
    return ['success' => true, 'data' => $data];
}

function makeHttpRequest($url, $method = 'GET', $data = null, $headers = []) {
    $ch = curl_init();
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => array_merge([
            'Content-Type: application/json',
            'Accept: application/json'
        ], $headers),
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    
    if ($data && in_array($method, ['POST', 'PUT', 'PATCH'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    curl_close($ch);
    
    if ($error) {
        throw new Exception("cURL Error: " . $error);
    }
    
    if ($httpCode >= 400) {
        throw new Exception("HTTP Error: " . $httpCode . " - " . $response);
    }
    
    return $response;
}

echo "Pour exécuter ce test, utilisez: php test_jwt_api.php\n";