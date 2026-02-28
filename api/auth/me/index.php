<?php
require_once '../../../config/db.php';

header('Content-Type: application/json');

$user = requireAuth();

$stmt = $pdo->prepare("
    SELECT
        id,
        name,
        email,
        avatar_url,
        about,
        website,
        github_username,
        last_login,
        created_at
    FROM users
    WHERE id = ?
");
$stmt->execute([$user['sub']]);
$row = $stmt->fetch();

if (!$row) {
    jsonResponse(['error' => 'User not found'], 404);
}

jsonResponse($row);
