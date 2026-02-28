<?php
require_once '../../../../config/db.php';
header('Content-Type: application/json');

$user = requireAuth();

// GET thread
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $msg_id = (int) ($_GET['message_id'] ?? 0);
    if (!$msg_id) jsonResponse(['error' => 'message_id required.'], 422);

    $stmt = $pdo->prepare("
        SELECT role, content, created_at
        FROM ai_verdict_threads
        WHERE message_id = ?
        ORDER BY id ASC
    ");
    $stmt->execute([$msg_id]);
    jsonResponse($stmt->fetchAll());
}

jsonResponse(['error' => 'Method not allowed'], 405);
