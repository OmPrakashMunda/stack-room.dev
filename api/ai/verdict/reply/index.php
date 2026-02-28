<?php
// /api/ai/verdict/reply/index.php

require_once '../../../../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);

$msg_id  = (int) ($input['message_id'] ?? 0);
$content = trim($input['content']      ?? '');

if (!$msg_id || !$content) jsonResponse(['error' => 'Missing fields.'], 422);

try {
    // Get original verdict for context
    $stmt = $pdo->prepare("SELECT verdict FROM ai_verdicts WHERE message_id = ?");
    $stmt->execute([$msg_id]);
    $verdict = $stmt->fetchColumn();

    // Get thread history
    $stmt = $pdo->prepare("
        SELECT role, content FROM ai_verdict_threads
        WHERE message_id = ? ORDER BY id ASC LIMIT 10
    ");
    $stmt->execute([$msg_id]);
    $history = $stmt->fetchAll();

    $historyStr = implode("\n", array_map(fn($h) =>
        ($h['role'] === 'ai' ? 'AI' : 'Dev') . ': ' . $h['content'], $history));

    $prompt = "You previously reviewed code and gave this verdict:\n\n{$verdict}\n\n"
            . "Follow-up conversation:\n{$historyStr}\n\n"
            . "Developer asks: {$content}\n\n"
            . "Answer helpfully and concisely. Use markdown and code blocks where needed.";

    $reply = callGemini($prompt);

    // Save both turns
    $stmt = $pdo->prepare("
        INSERT INTO ai_verdict_threads (message_id, role, content)
        VALUES (?, 'user', ?), (?, 'ai', ?)
    ");
    $stmt->execute([$msg_id, $content, $msg_id, $reply]);

    jsonResponse(['reply' => $reply]);
} catch (Exception $e) {
    error_log($e->getMessage());
    jsonResponse(['error' => 'AI reply failed.'], 500);
}
