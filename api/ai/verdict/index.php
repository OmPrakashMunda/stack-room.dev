<?php
require_once '../../../config/db.php';
header('Content-Type: application/json');

$user = requireAuth();

// GET — fetch cached verdict
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $msg_id = (int) ($_GET['message_id'] ?? 0);
    if (!$msg_id) jsonResponse(['error' => 'message_id required.'], 422);

    $stmt = $pdo->prepare("SELECT verdict FROM ai_verdicts WHERE message_id = ?");
    $stmt->execute([$msg_id]);
    $row = $stmt->fetch();

    if (!$row) jsonResponse(['error' => 'No verdict yet.'], 404);
    jsonResponse(['verdict' => $row['verdict']]);
}

// POST — generate new verdict
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input    = json_decode(file_get_contents('php://input'), true);
    $msg_id   = (int) ($input['message_id'] ?? 0);
    $code     = trim($input['code']         ?? '');
    $language = trim($input['language']     ?? 'plaintext');

    if (!$msg_id || !$code) jsonResponse(['error' => 'Missing fields.'], 422);

    $prompt = "You are an expert code reviewer. Review the following {$language} code:\n\n"
            . "```{$language}\n{$code}\n```\n\n"
            . "Provide a verdict with:\n"
            . "1. **Summary** — what the code does\n"
            . "2. **Issues** — bugs, bad practices, security problems\n"
            . "3. **Suggestions** — improvements with corrected code snippets\n"
            . "4. **Rating** — score out of 10\n\n"
            . "Be concise and direct. Use markdown.";

    try {
        $verdict = callGemini($prompt);

        // Cache verdict
        $stmt = $pdo->prepare("
            INSERT INTO ai_verdicts (message_id, verdict, created_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE verdict = VALUES(verdict)
        ");
        $stmt->execute([$msg_id, $verdict]);

        jsonResponse(['verdict' => $verdict]);
    } catch (Exception $e) {
        error_log($e->getMessage());
        jsonResponse(['error' => 'AI verdict failed.'], 500);
    }
}

jsonResponse(['error' => 'Method not allowed'], 405);
