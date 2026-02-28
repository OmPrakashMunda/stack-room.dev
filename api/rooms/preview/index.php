<?php
// /api/rooms/preview/index.php

require_once '../../../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . ($_ENV['APP_URL'] ?? '*'));
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

// ── Extract invite code from URI ──────────────────
// URI will be: /api/rooms/preview/a3f9bc12/
$uri   = trim($_SERVER['REQUEST_URI'], '/');
$parts = explode('/', $uri);

// parts: ['api', 'rooms', 'preview', 'a3f9bc12']
$invite_code = $parts[3] ?? null;

// Strip query string if present
if ($invite_code) {
    $invite_code = strtok($invite_code, '?');
}

if (!$invite_code) {
    jsonResponse(['error' => 'Invite code is required.'], 422);
}

// Sanitize — only allow alphanumeric
if (!preg_match('/^[a-zA-Z0-9]+$/', $invite_code)) {
    jsonResponse(['error' => 'Invalid invite code format.'], 422);
}

// ── Optional auth check ───────────────────────────
$currentUserId = null;
try {
    $token = $_COOKIE['sr_token'] ?? '';
    if ($token) {
        $userData = verifyJWT($token, $_ENV['JWT_SECRET']);
        if ($userData) {
            $currentUserId = (int) $userData['sub'];
        }
    }
} catch (Exception $e) {
    // Not logged in — that's fine, preview is public
}

// ── Fetch room ────────────────────────────────────
try {
    $stmt = $pdo->prepare("
        SELECT
            r.id,
            r.name,
            r.description,
            r.github_repo,
            r.invite_code,
            r.created_at,
            u.name        AS created_by_name,
            u.avatar_url  AS created_by_avatar,
            COUNT(rm.user_id) AS member_count
        FROM rooms r
        LEFT JOIN room_members rm ON rm.room_id = r.id
        LEFT JOIN users u ON u.id = r.created_by
        WHERE r.invite_code = ?
        GROUP BY r.id
    ");
    $stmt->execute([$invite_code]);
    $room = $stmt->fetch();

    if (!$room) {
        jsonResponse(['error' => 'Room not found.'], 404);
    }

    // ── Check if current user is already a member ──
    $is_member = false;
    $user_role = null;

    if ($currentUserId) {
        $stmt2 = $pdo->prepare("
            SELECT role FROM room_members
            WHERE room_id = ? AND user_id = ?
        ");
        $stmt2->execute([$room['id'], $currentUserId]);
        $membership = $stmt2->fetch();

        if ($membership) {
            $is_member = true;
            $user_role = $membership['role'];
        }
    }

    jsonResponse([
        'id'               => (int) $room['id'],
        'name'             => $room['name'],
        'description'      => $room['description'],
        'github_repo'      => $room['github_repo'],
        'invite_code'      => $room['invite_code'],
        'member_count'     => (int) $room['member_count'],
        'created_by_name'  => $room['created_by_name'],
        'created_by_avatar'=> $room['created_by_avatar'],
        'is_member'        => $is_member,
        'user_role'        => $user_role,
        'created_at'       => $room['created_at'],
    ]);

} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Failed to fetch room.'], 500);
}
