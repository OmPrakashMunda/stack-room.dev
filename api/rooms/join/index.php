<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);

$invite_code = trim($input['invite_code'] ?? '');

if (!$invite_code) jsonResponse(['error' => 'Invite code is required.'], 422);

try {
    // Find room
    $stmt = $pdo->prepare("SELECT id, name, invite_code FROM rooms WHERE invite_code = ?");
    $stmt->execute([$invite_code]);
    $room = $stmt->fetch();

    if (!$room) jsonResponse(['error' => 'Invalid or expired invite code.'], 404);

    // Check already a member
    $stmt = $pdo->prepare("
        SELECT id FROM room_members WHERE room_id = ? AND user_id = ?
    ");
    $stmt->execute([$room['id'], $user['sub']]);

    if ($stmt->fetch()) {
        // Already a member — just redirect them in
        jsonResponse([
            'id'          => (int) $room['id'],
            'name'        => $room['name'],
            'invite_code' => $room['invite_code'],
            'already_member' => true,
        ]);
    }

    // Insert as member
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO room_members (room_id, user_id, role)
        VALUES (?, ?, 'member')
    ");
    $stmt->execute([$room['id'], $user['sub']]);

    // Insert user_room_settings row
    $stmt = $pdo->prepare("
        INSERT INTO user_room_settings (room_id, user_id, last_seen_at)
        VALUES (?, ?, NOW())
    ");
    $stmt->execute([$room['id'], $user['sub']]);

    $pdo->commit();

    jsonResponse([
        'id'             => (int) $room['id'],
        'name'           => $room['name'],
        'invite_code'    => $room['invite_code'],
        'already_member' => false,
    ], 201);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log($e->getMessage());
    jsonResponse(['error' => 'Failed to join room.'], 500);
}
