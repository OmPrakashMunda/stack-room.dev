<?php
// /api/files/save/index.php

require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);

$file_id = (int) ($input['file_id'] ?? 0);
$content = $input['content'] ?? '';

if (!$file_id) jsonResponse(['error' => 'file_id required.'], 422);

try {
    // Verify room membership
    $stmt = $pdo->prepare("
        SELECT cf.room_id FROM collab_files cf
        JOIN room_members rm ON rm.room_id = cf.room_id AND rm.user_id = ?
        WHERE cf.id = ?
    ");
    $stmt->execute([$user['sub'], $file_id]);
    if (!$stmt->fetch()) jsonResponse(['error' => 'Access denied.'], 403);

    $stmt = $pdo->prepare("UPDATE collab_files SET content = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$content, $file_id]);
    jsonResponse(['success' => true]);
} catch (Exception $e) {
    jsonResponse(['error' => 'Save failed.'], 500);
}
