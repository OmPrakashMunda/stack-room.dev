<?php
// /api/files/index.php

require_once '../../config/db.php';
header('Content-Type: application/json');

$user = requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $room_id = (int) ($_GET['room_id'] ?? 0);
    if (!$room_id) jsonResponse(['error' => 'room_id required.'], 422);

    $stmt = $pdo->prepare("
        SELECT id, room_id, filename, language, content, created_at, updated_at
        FROM collab_files WHERE room_id = ?
        ORDER BY filename ASC
    ");
    $stmt->execute([$room_id]);
    jsonResponse($stmt->fetchAll());
}

jsonResponse(['error' => 'Method not allowed'], 405);
