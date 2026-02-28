<?php
// /api/messages/index.php

require_once '../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonResponse(['error' => 'Method not allowed'], 405);

$user    = requireAuth();
$room_id = (int) ($_GET['room_id'] ?? 0);
$limit   = min((int) ($_GET['limit'] ?? 50), 100);
$before  = $_GET['before'] ?? null; // for pagination

if (!$room_id) jsonResponse(['error' => 'room_id required.'], 422);

// Verify membership
try {
    $stmt = $pdo->prepare("SELECT id FROM room_members WHERE room_id = ? AND user_id = ?");
    $stmt->execute([$room_id, $user['sub']]);
    if (!$stmt->fetch()) jsonResponse(['error' => 'Not a member.'], 403);

    $params = [$room_id];
    $beforeSql = '';
    if ($before) {
        $beforeSql = 'AND m.id < ?';
        $params[]  = (int) $before;
    }
    $params[] = $limit;

    $stmt = $pdo->prepare("
        SELECT
            m.id,
            m.room_id,
            m.user_id,
            m.content,
            m.type,
            m.language,
            m.reply_to,
            m.attachment_url,
            m.attachment_type,
            m.attachment_name,
            m.attachment_size,
            m.is_ai_response,
            m.edited,
            m.edited_at,
            m.created_at,
            u.name       AS user_name,
            u.avatar_url AS avatar_url,
            -- Reply info
            ru.name      AS reply_to_name,
            rm2.content  AS reply_to_content
        FROM messages m
        LEFT JOIN users u   ON u.id = m.user_id
        LEFT JOIN messages rm2 ON rm2.id = m.reply_to
        LEFT JOIN users ru  ON ru.id = rm2.user_id
        WHERE m.room_id = ?
          AND m.deleted = FALSE
          {$beforeSql}
        ORDER BY m.id DESC
        LIMIT ?
    ");
    $stmt->execute($params);
    $msgs = array_reverse($stmt->fetchAll());

    jsonResponse($msgs);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Failed to load messages.'], 500);
}
