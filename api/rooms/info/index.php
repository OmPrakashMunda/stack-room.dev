<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonResponse(['error' => 'Method not allowed'], 405);

$user = requireAuth();

$uri   = trim($_SERVER['REQUEST_URI'], '/');
$parts = explode('/', $uri);
$invite_code = strtok($parts[3] ?? '', '?');

if (!$invite_code) jsonResponse(['error' => 'Room code required.'], 422);

try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.name AS created_by_name,
               rm.role,
               COUNT(rm2.user_id) AS member_count
        FROM rooms r
        LEFT JOIN users u ON u.id = r.created_by
        LEFT JOIN room_members rm ON rm.room_id = r.id AND rm.user_id = ?
        LEFT JOIN room_members rm2 ON rm2.room_id = r.id
        WHERE r.invite_code = ?
        GROUP BY r.id
    ");
    $stmt->execute([$user['sub'], $invite_code]);
    $room = $stmt->fetch();

    if (!$room)           jsonResponse(['error' => 'Room not found.'], 404);
    if (!$room['role'])   jsonResponse(['error' => 'You are not a member of this room.'], 403);

    jsonResponse([
        'id'           => (int) $room['id'],
        'name'         => $room['name'],
        'description'  => $room['description'],
        'github_repo'  => $room['github_repo'],
        'invite_code'  => $room['invite_code'],
        'role'         => $room['role'],
        'member_count' => (int) $room['member_count'],
        'created_by'   => (int) $room['created_by'],
        'created_at'   => $room['created_at'],
    ]);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Failed to load room.'], 500);
}
