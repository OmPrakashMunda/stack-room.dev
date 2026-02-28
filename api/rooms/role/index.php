<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);

$room_id    = (int) ($input['room_id'] ?? 0);
$target_uid = (int) ($input['user_id'] ?? 0);
$role       = $input['role'] ?? '';

if (!in_array($role, ['admin','moderator','member'])) jsonResponse(['error' => 'Invalid role.'], 422);

try {
    // Requester must be admin
    $stmt = $pdo->prepare("SELECT role FROM room_members WHERE room_id = ? AND user_id = ?");
    $stmt->execute([$room_id, $user['sub']]);
    $me = $stmt->fetch();
    if (!$me || $me['role'] !== 'admin') jsonResponse(['error' => 'Admins only.'], 403);

    $stmt = $pdo->prepare("UPDATE room_members SET role = ? WHERE room_id = ? AND user_id = ?");
    $stmt->execute([$role, $room_id, $target_uid]);

    jsonResponse(['success' => true]);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Failed to update role.'], 500);
}
