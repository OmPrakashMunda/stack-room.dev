<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user = requireAuth();

if (!isset($_FILES['avatar'])) jsonResponse(['error' => 'No file uploaded.'], 422);

$file    = $_FILES['avatar'];
$maxSize = 2 * 1024 * 1024; // 2MB
$allowed = ['image/jpeg', 'image/png', 'image/webp'];

if ($file['size'] > $maxSize)           jsonResponse(['error' => 'File too large. Max 2MB.'], 422);
if (!in_array($file['type'], $allowed)) jsonResponse(['error' => 'Invalid file type.'], 422);

$ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'avatar_' . $user['sub'] . '_' . time() . '.' . $ext;
$uploadDir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/';

if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
    jsonResponse(['error' => 'Upload failed.'], 500);
}

$avatar_url = '/uploads/avatars/' . $filename;

try {
    $stmt = $pdo->prepare("UPDATE users SET avatar_url = ? WHERE id = ?");
    $stmt->execute([$avatar_url, $user['sub']]);
    jsonResponse(['success' => true, 'avatar_url' => $avatar_url]);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Failed to save avatar.'], 500);
}
