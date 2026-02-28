<?php
require_once '../../../../config/db.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(['error' => 'Method not allowed'], 405);

$user  = requireAuth();
$input = json_decode(file_get_contents('php://input'), true);
$msg_id  = (int)($input['message_id'] ?? 0);
$verdict = trim($input['verdict']     ?? '');
if (!$msg_id || !$verdict) jsonResponse(['error' => 'Missing fields.'], 422);

$stmt = $pdo->prepare("INSERT INTO ai_verdicts (message_id, verdict) VALUES (?, ?) ON DUPLICATE KEY UPDATE verdict = VALUES(verdict)");
$stmt->execute([$msg_id, $verdict]);
jsonResponse(['ok' => true]);
