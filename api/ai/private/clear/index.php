<?php
// /api/ai/private/clear/index.php

require_once '../../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);
$room_id = (int) ($input['room_id'] ?? 0);
if (!$room_id) jsonResponse(['error' => 'room_id required.'], 422);

try {
    $stmt = $pdo->prepare("DELETE FROM private_ai_chats WHERE user_id = ? AND room_id = ?");
    $stmt->execute([$user['sub'], $room_id]);
    jsonResponse(['success' => true]);
} catch (Exception $e) {
    jsonResponse(['error' => 'Failed to clear.'], 500);
}
