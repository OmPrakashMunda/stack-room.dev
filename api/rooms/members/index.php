<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') jsonResponse(['error' => 'Method not allowed'], 405);

$user    = requireAuth();
$room_id = (int) ($_GET['room_id'] ?? 0);
if (!$room_id) jsonResponse(['error' => 'room_id required.'], 422);

try {
    // Verify membership
    $stmt = $pdo->prepare("SELECT id FROM room_members WHERE room_id = ? AND user_id = ?");
    $stmt->execute([$room_id, $user['sub']]);
    if (!$stmt->fetch()) jsonResponse(['error' => 'Not a member.'], 403);

    $stmt = $pdo->prepare("
        SELECT rm.user_id, rm.role, rm.joined_at,
               u.name, u.avatar_url, u.about
        FROM room_members rm
        JOIN users u ON u.id = rm.user_id
        WHERE rm.room_id = ?
        ORDER BY FIELD(rm.role,'admin','moderator','member'), u.name
    ");
    $stmt->execute([$room_id]);
    jsonResponse($stmt->fetchAll());
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Failed to load members.'], 500);
}
