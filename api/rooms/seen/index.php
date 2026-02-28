<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user    = requireAuth();
$input   = json_decode(file_get_contents('php://input'), true);
$room_id = (int) ($input['room_id'] ?? 0);

if (!$room_id) jsonResponse(['error' => 'room_id required.'], 422);

try {
    $stmt = $pdo->prepare("
        INSERT INTO user_room_settings (room_id, user_id, last_seen_at)
        VALUES (?, ?, NOW())
        ON DUPLICATE KEY UPDATE last_seen_at = NOW()
    ");
    $stmt->execute([$room_id, $user['sub']]);
    jsonResponse(['success' => true]);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Failed.'], 500);
}
