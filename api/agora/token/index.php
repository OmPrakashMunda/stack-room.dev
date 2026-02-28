<?php
require_once '../../../config/db.php';
require_once '../../../config/agora.php';

header('Content-Type: application/json');

//if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);

$channel = trim($input['channel'] ?? '');
$uid     = (int) ($input['uid'] ?? $user['sub']);

if (!$channel) jsonResponse(['error' => 'channel required.'], 422);

$appId      = $_ENV['AGORA_APP_ID'];
$appCert    = $_ENV['AGORA_APP_CERTIFICATE'];
echo($appCert);
$expireTime = time() + 3600; // 1 hour

try {
    $token = AgoraToken::buildTokenWithUid(
        $appId,
        $appCert,
        $channel,
        $uid,
        AgoraToken::ROLE_PUBLISHER,
        $expireTime
    );

    jsonResponse([
        'token' => $token,
        'appId' => $appId,
        'uid'   => $uid,
    ]);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Token generation failed.'], 500);
}
