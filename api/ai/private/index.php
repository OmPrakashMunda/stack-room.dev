<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);
$room_id = (int)($input['room_id'] ?? 0);
$message = trim($input['message'] ?? '');
$reply   = trim($input['reply']   ?? '');
if (!$room_id || !$message || !$reply) jsonResponse(['error' => 'Missing fields.'], 422);

$stmt = $pdo->prepare("
    INSERT INTO private_ai_chats (user_id, room_id, role, content)
    VALUES (?, ?, 'user', ?), (?, ?, 'ai', ?)
");
$stmt->execute([$user['sub'], $room_id, $message, $user['sub'], $room_id, $reply]);
jsonResponse(['ok' => true]);
