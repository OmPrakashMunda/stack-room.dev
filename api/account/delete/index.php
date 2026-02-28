<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user = requireAuth();

try {
    // CASCADE on foreign keys handles rooms, messages, etc.
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$user['sub']]);
    jsonResponse(['success' => true]);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'Deletion failed.'], 500);
}
