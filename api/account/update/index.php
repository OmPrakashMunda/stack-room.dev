<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);

$name           = trim($input['name']           ?? '');
$about          = trim($input['about']          ?? '');
$website        = trim($input['website']        ?? '');
$github_username = trim($input['github_username'] ?? '');

if (!$name) jsonResponse(['error' => 'Name is required.'], 422);
if (strlen($name) > 100) jsonResponse(['error' => 'Name too long.'], 422);
if (strlen($about) > 300) jsonResponse(['error' => 'About too long.'], 422);
if ($website && !filter_var($website, FILTER_VALIDATE_URL)) {
    jsonResponse(['error' => 'Invalid website URL.'], 422);
}

try {
    $stmt = $pdo->prepare("
        UPDATE users
        SET name = ?, about = ?, website = ?, github_username = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $name,
        $about   ?: null,
        $website ?: null,
        $github_username ?: null,
        $user['sub']
    ]);
    jsonResponse(['success' => true, 'name' => $name]);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Update failed.'], 500);
}
