<?php
// /api/files/upload/index.php

require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user    = requireAuth();
$room_id = (int) ($_POST['room_id'] ?? 0);
if (!$room_id) jsonResponse(['error' => 'room_id required.'], 422);
if (!isset($_FILES['file'])) jsonResponse(['error' => 'No file.'], 422);

$file     = $_FILES['file'];
$filename = basename($file['name']);
$ext      = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

$langMap = [
    'js'=>'javascript','ts'=>'typescript','py'=>'python',
    'php'=>'php','html'=>'html','css'=>'css','json'=>'json',
    'md'=>'markdown','txt'=>'plaintext','jsx'=>'javascript',
    'tsx'=>'typescript','go'=>'go','rs'=>'rust',
    'cpp'=>'cpp','c'=>'c','java'=>'java'
];

$allowed = array_keys($langMap);
if (!in_array($ext, $allowed)) jsonResponse(['error' => 'File type not allowed.'], 422);
if ($file['size'] > 500 * 1024) jsonResponse(['error' => 'Max 500KB per file.'], 422);

$content  = file_get_contents($file['tmp_name']);
$language = $langMap[$ext] ?? 'plaintext';

try {
    // Verify membership
    $stmt = $pdo->prepare("SELECT id FROM room_members WHERE room_id = ? AND user_id = ?");
    $stmt->execute([$room_id, $user['sub']]);
    if (!$stmt->fetch()) jsonResponse(['error' => 'Not a member.'], 403);

    $stmt = $pdo->prepare("
        INSERT INTO collab_files (room_id, filename, language, content, uploaded_by)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE content = VALUES(content), updated_at = NOW()
    ");
    $stmt->execute([$room_id, $filename, $language, $content, $user['sub']]);

    jsonResponse(['success' => true, 'filename' => $filename]);
} catch (Exception $e) {
    jsonResponse(['error' => 'Upload failed.'], 500);
}
