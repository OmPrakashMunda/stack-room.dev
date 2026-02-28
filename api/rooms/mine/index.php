<?php
require_once '../../../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . $_ENV['APP_URL']);
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

// ── Auth check ───────────────────────────────────
$user = requireAuth();

// ── Fetch all rooms user belongs to ──────────────
try {
    $stmt = $pdo->prepare("
        SELECT
            r.id,
            r.name,
            r.description,
            r.github_repo,
            r.invite_code,
            r.created_by,
            r.created_at,
            rm.role,
            rm.joined_at,
            (
                SELECT COUNT(*)
                FROM room_members mem
                WHERE mem.room_id = r.id
            ) AS member_count,
            (
                SELECT COUNT(*)
                FROM messages m
                WHERE m.room_id = r.id
                AND m.deleted = FALSE
                AND m.created_at > COALESCE(
                    (
                        SELECT urs.last_seen_at
                        FROM user_room_settings urs
                        WHERE urs.room_id = r.id
                        AND urs.user_id = :uid2
                    ),
                    '1970-01-01'
                )
            ) AS unread_count,
            (
                SELECT m2.content
                FROM messages m2
                WHERE m2.room_id = r.id
                AND m2.deleted = FALSE
                ORDER BY m2.created_at DESC
                LIMIT 1
            ) AS last_message,
            (
                SELECT m3.created_at
                FROM messages m3
                WHERE m3.room_id = r.id
                AND m3.deleted = FALSE
                ORDER BY m3.created_at DESC
                LIMIT 1
            ) AS last_message_at
        FROM rooms r
        JOIN room_members rm
            ON rm.room_id = r.id
            AND rm.user_id = :uid1
        ORDER BY last_message_at DESC, r.created_at DESC
    ");

    $stmt->execute([
        ':uid1' => $user['sub'],
        ':uid2' => $user['sub'],
    ]);

    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ── Format output ─────────────────────────────
    $formatted = array_map(function ($room) use ($user) {
        // Truncate last message for preview
        $lastMsg = $room['last_message'];
        if ($lastMsg && strlen($lastMsg) > 60) {
            $lastMsg = substr($lastMsg, 0, 60) . '...';
        }

        return [
            'id'              => (int) $room['id'],
            'name'            => $room['name'],
            'description'     => $room['description'],
            'github_repo'     => $room['github_repo'],
            'invite_code'     => $room['invite_code'],
            'invite_link'     => $_ENV['APP_URL'] . '/join/' . $room['invite_code'] . '/',
            'role'            => $room['role'],
            'member_count'    => (int) $room['member_count'],
            'unread_count'    => (int) $room['unread_count'],
            'last_message'    => $lastMsg,
            'last_message_at' => $room['last_message_at'],
            'joined_at'       => $room['joined_at'],
            'created_at'      => $room['created_at'],
            'is_owner'        => (int) $room['created_by'] === (int) $user['sub'],
        ];
    }, $rooms);

    jsonResponse($formatted, 200);

} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Failed to fetch rooms.'], 500);
}
