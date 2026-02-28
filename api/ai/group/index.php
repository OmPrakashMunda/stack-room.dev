<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);

$room_id = (int) ($input['room_id'] ?? 0);
$query   = trim($input['query']    ?? '');

if (!$room_id || !$query) jsonResponse(['error' => 'Missing fields.'], 422);

try {
    // Verify membership
    $stmt = $pdo->prepare("SELECT id FROM room_members WHERE room_id = ? AND user_id = ?");
    $stmt->execute([$room_id, $user['sub']]);
    if (!$stmt->fetch()) jsonResponse(['error' => 'Not a member.'], 403);

    // Get last 10 messages as context
    $stmt = $pdo->prepare("
        SELECT content FROM messages
        WHERE room_id = ? AND deleted = FALSE
        ORDER BY id DESC LIMIT 10
    ");
    $stmt->execute([$room_id]);
    $recent = array_reverse($stmt->fetchAll(PDO::FETCH_COLUMN));
    $context = implode("\n", $recent);

    $prompt = "You are Stack AI, a coding assistant embedded in a developer chat room.\n\n"
            . ($context ? "Recent chat context:\n{$context}\n\n" : '')
            . "Developer asks: {$query}\n\n"
            . "Give a concise, helpful response. Use code blocks with language tags where needed.";

    $reply = callGemini($prompt);

    // ← return 'reply' key — this is what the JS expects
    jsonResponse(['reply' => $reply]);

} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'AI request failed.'], 500);
}
