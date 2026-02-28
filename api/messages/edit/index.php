<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);

$msg_id  = (int) ($input['message_id'] ?? 0);
$content = trim($input['content']      ?? '');

if (!$msg_id)  jsonResponse(['error' => 'message_id required.'], 422);
if (!$content) jsonResponse(['error' => 'Content required.'], 422);

try {
    $stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ? AND deleted = FALSE");
    $stmt->execute([$msg_id]);
    $msg = $stmt->fetch();

    if (!$msg) jsonResponse(['error' => 'Message not found.'], 404);
    if ((int)$msg['user_id'] !== (int)$user['sub']) jsonResponse(['error' => 'Not your message.'], 403);

    // 15 min edit window
    $age = time() - strtotime($msg['created_at']);
    if ($age > 900) jsonResponse(['error' => 'Edit window expired (15 mins).'], 403);

    $stmt = $pdo->prepare("
        UPDATE messages SET content = ?, edited = TRUE, edited_at = NOW() WHERE id = ?
    ");
    $stmt->execute([$content, $msg_id]);

    jsonResponse(['success' => true, 'id' => $msg_id, 'content' => $content]);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Edit failed.'], 500);
}
