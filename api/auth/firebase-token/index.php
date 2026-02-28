<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonResponse(['error' => 'Method not allowed'], 405);

$user = requireAuth();

try {
    $credentials = json_decode(
        file_get_contents("../../../config/firebase-credentials.json"),
        true
    );

    $serviceAccountEmail = $credentials['client_email'];
    $privateKey          = $credentials['private_key'];

    $now = time();

    $header = base64url_encode(json_encode([
        'alg' => 'RS256',
        'typ' => 'JWT',
    ]));

    $payload = base64url_encode(json_encode([
        'iss' => $serviceAccountEmail,
        'sub' => $serviceAccountEmail,
        'aud' => 'https://identitytoolkit.googleapis.com/google.identity.identitytoolkit.v1.IdentityToolkit',
        'iat' => $now,
        'exp' => $now + 3600,
        'uid' => (string) $user['sub'],
    ]));

    $toSign    = "$header.$payload";
    $signature = '';
    $pkeyId    = openssl_pkey_get_private($privateKey);

    if (!$pkeyId) jsonResponse(['error' => 'Invalid private key.'], 500);

    openssl_sign($toSign, $signature, $pkeyId, 'SHA256');

    $token = "$toSign." . base64url_encode($signature);

    jsonResponse(['token' => $token]);

} catch (Exception $e) {
    error_log('Firebase token error: ' . $e->getMessage());
    jsonResponse(['error' => 'Failed to generate Firebase token.'], 500);
}

// ❌ REMOVE THIS — already in config/db.php
// function base64url_encode(string $data): string { ... }
