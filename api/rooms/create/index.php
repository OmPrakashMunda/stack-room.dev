<?php
require_once '../../../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . $_ENV['APP_URL']);
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

// ── Auth check ───────────────────────────────────
$user = requireAuth();

// ── Parse input ──────────────────────────────────
$input = json_decode(file_get_contents('php://input'), true);

// Support both JSON body and form-data
$name        = trim($input['name']        ?? $_POST['name']        ?? '');
$description = trim($input['description'] ?? $_POST['description'] ?? '');
$github_repo = trim($input['github_repo'] ?? $_POST['github_repo'] ?? '');

// ── Validate ─────────────────────────────────────
$errors = [];

if (empty($name)) {
    $errors['name'] = 'Room name is required.';
} elseif (strlen($name) > 100) {
    $errors['name'] = 'Room name cannot exceed 100 characters.';
}

if (!empty($description) && strlen($description) > 300) {
    $errors['description'] = 'Description cannot exceed 300 characters.';
}

if (!empty($github_repo)) {
    $pattern = '/^https:\/\/(www\.)?github\.com\/[a-zA-Z0-9_\-\.]+\/[a-zA-Z0-9_\-\.]+/';
    if (!preg_match($pattern, $github_repo)) {
        $errors['github_repo'] = 'Please enter a valid GitHub repository URL.';
    }
}

if (!empty($errors)) {
    jsonResponse(['error' => reset($errors), 'errors' => $errors], 422);
}

// ── Check room limit per user (optional: max 20 rooms) ──
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM room_members
    WHERE user_id = ? AND role = 'admin'
");
$stmt->execute([$user['sub']]);
$count = $stmt->fetch()['total'];

if ($count >= 20) {
    jsonResponse(['error' => 'You can only create up to 20 rooms.'], 403);
}

// ── Generate unique invite code ───────────────────
function generateInviteCode(PDO $pdo): string {
    do {
        $code = bin2hex(random_bytes(4)); // 8 char hex e.g. "a3f9bc12"
        $stmt = $pdo->prepare("SELECT id FROM rooms WHERE invite_code = ?");
        $stmt->execute([$code]);
    } while ($stmt->fetch()); // retry if collision (extremely rare)
    return $code;
}

$invite_code = generateInviteCode($pdo);

// ── Insert room + creator as admin (transaction) ──
try {
    $pdo->beginTransaction();

    // Insert room
    $stmt = $pdo->prepare("
        INSERT INTO rooms (name, description, github_repo, invite_code, created_by)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $name,
        $description ?: null,
        $github_repo ?: null,
        $invite_code,
        $user['sub']
    ]);

    $room_id = $pdo->lastInsertId();

    // Insert creator as admin in room_members
    $stmt = $pdo->prepare("
        INSERT INTO room_members (room_id, user_id, role)
        VALUES (?, ?, 'admin')
    ");
    $stmt->execute([$room_id, $user['sub']]);

    // Insert default user_room_settings row
    $stmt = $pdo->prepare("
        INSERT INTO user_room_settings (room_id, user_id, last_seen_at)
        VALUES (?, ?, NOW())
    ");
    $stmt->execute([$room_id, $user['sub']]);

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(['error' => 'Failed to create room. Please try again.'."$e"], 500);
}

// ── Return response ───────────────────────────────
jsonResponse([
    'id'          => (int) $room_id,
    'name'        => $name,
    'description' => $description ?: null,
    'github_repo' => $github_repo ?: null,
    'invite_code' => $invite_code,
    'invite_link' => $_ENV['APP_URL'] . '/join/' . $invite_code . '/',
    'role'        => 'admin',
    'created_at'  => date('Y-m-d H:i:s'),
], 201);
