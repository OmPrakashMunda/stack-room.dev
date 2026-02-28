<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);
$msg_id = (int) ($input['message_id'] ?? 0);

if (!$msg_id) jsonResponse(['error' => 'message_id required.'], 422);

try {
    $stmt = $pdo->prepare("SELECT m.*, rm.role FROM messages m
        LEFT JOIN room_members rm ON rm.room_id = m.room_id AND rm.user_id = ?
        WHERE m.id = ? AND m.deleted = FALSE");
    $stmt->execute([$user['sub'], $msg_id]);
    $msg = $stmt->fetch();

    if (!$msg) jsonResponse(['error' => 'Message not found.'], 404);

    $isOwn  = (int)$msg['user_id'] === (int)$user['sub'];
    $isMod  = in_array($msg['role'], ['admin', 'moderator']);
    if (!$isOwn && !$isMod) jsonResponse(['error' => 'Permission denied.'], 403);

    $stmt = $pdo->prepare("UPDATE messages SET deleted = TRUE WHERE id = ?");
    $stmt->execute([$msg_id]);

    jsonResponse(['success' => true, 'id' => $msg_id]);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Delete failed.'], 500);
}
