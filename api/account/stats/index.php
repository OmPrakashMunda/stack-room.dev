<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonResponse(['error' => 'Method not allowed'], 405);

$user = requireAuth();
$uid  = $user['sub'];

try {
    $stats = [];

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM room_members WHERE user_id = ?");
    $stmt->execute([$uid]);
    $stats['rooms_joined'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM room_members WHERE user_id = ? AND role = 'admin'");
    $stmt->execute([$uid]);
    $stats['rooms_created'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE user_id = ? AND deleted = FALSE");
    $stmt->execute([$uid]);
    $stats['messages_sent'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE user_id = ? AND type = 'code' AND deleted = FALSE");
    $stmt->execute([$uid]);
    $stats['code_snippets'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM messages
        WHERE user_id = ? AND type = 'ai' AND deleted = FALSE
    ");
    $stmt->execute([$uid]);
    $ai_group = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM private_ai_chats WHERE user_id = ? AND role = 'user'");
    $stmt->execute([$uid]);
    $ai_private = (int) $stmt->fetchColumn();

    $stats['ai_queries'] = $ai_group + $ai_private;

    jsonResponse($stats);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Failed to load stats.'], 500);
}
