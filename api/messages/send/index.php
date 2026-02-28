<?php
// /api/messages/send/index.php

require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);

$room_id  = (int) ($input['room_id']  ?? 0);
$content  = trim($input['content']    ?? '');
$type     = $input['type']            ?? 'text';
$language = $input['language']        ?? null;
$reply_to = $input['reply_to']        ?? null;

if (!$room_id) jsonResponse(['error' => 'room_id required.'], 422);
if (!$content) jsonResponse(['error' => 'Content is required.'], 422);
if (strlen($content) > 10000) jsonResponse(['error' => 'Message too long.'], 422);

$allowed_types = ['text', 'code', 'attachment', 'ai'];
if (!in_array($type, $allowed_types)) $type = 'text';

try {
    // Verify membership
    $stmt = $pdo->prepare("SELECT id FROM room_members WHERE room_id = ? AND user_id = ?");
    $stmt->execute([$room_id, $user['sub']]);
    if (!$stmt->fetch()) jsonResponse(['error' => 'Not a member.'], 403);

    $stmt = $pdo->prepare("
        INSERT INTO messages (room_id, user_id, content, type, language, reply_to, is_ai_response)
        VALUES (?, ?, ?, ?, ?, ?, FALSE)
    ");
    $stmt->execute([
        $room_id,
        $user['sub'],
        $content,
        $type,
        $language ?: null,
        $reply_to ?: null
    ]);
    $msg_id = $pdo->lastInsertId();

    // Fetch full message with user info
    $stmt = $pdo->prepare("
        SELECT m.*, u.name AS user_name, u.avatar_url,
               ru.name AS reply_to_name,
               rm2.content AS reply_to_content
        FROM messages m
        LEFT JOIN users u ON u.id = m.user_id
        LEFT JOIN messages rm2 ON rm2.id = m.reply_to
        LEFT JOIN users ru ON ru.id = rm2.user_id
        WHERE m.id = ?
    ");
    $stmt->execute([$msg_id]);
    $msg = $stmt->fetch();

    jsonResponse($msg, 201);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Failed to send message.'], 500);
}
