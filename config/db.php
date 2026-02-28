<?php
require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

$host   = $_ENV['DB_HOST'] ?? 'localhost';
$db     = $_ENV['DB_NAME'] ?? 'stackroom';
$user   = $_ENV['DB_USER'] ?? 'root';
$pass   = $_ENV['DB_PASS'] ?? '';
$dsn    = "mysql:host=$host;dbname=$db;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['error' => 'Database connection failed']));
}

// ── JWT ──────────────────────────────────────────


function base64url_encode(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}


function base64url_decode($data) {
    return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 3 - (3 + strlen($data)) % 4));
}

function generateJWT(array $payload, string $secret): string {
    $header    = base64url_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload   = base64url_encode(json_encode($payload));
    $signature = base64url_encode(hash_hmac('sha256', "$header.$payload", $secret, true));
    return "$header.$payload.$signature";
}

function verifyJWT(string $token, string $secret): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;

    [$header, $payload, $signature] = $parts;

    $valid = base64url_encode(hash_hmac('sha256', "$header.$payload", $secret, true));
    if (!hash_equals($valid, $signature)) return null;

    $data = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);

    if (!$data || $data['exp'] < time()) return null;

    return $data; 
}


function requireAuth(): array {
    $token = $_COOKIE['sr_token'] ?? '';

    if (!$token) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    try {
        $payload = verifyJWT($token, $_ENV['JWT_SECRET']);
        if (!$payload) {
            http_response_code(401);
            echo json_encode(['error' => 'Invalid token']);
            exit;
        }
        return $payload; // ← must return
    } catch (Exception $e) {
        http_response_code(401);
        echo json_encode(['error' => 'Token error']);
        exit;
    }
}


// ── JSON response helper ─────────────────────────

function jsonResponse($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}


function callGemini(string $prompt): string
{
    $apiKey = $_ENV['GEMINI_KEY'] ?? throw new RuntimeException('GEMINI_API_KEY is not set');

    if (empty(trim($prompt))) {
        throw new InvalidArgumentException('Prompt cannot be empty');
    }

    $url  = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-pro:generateContent?key={$apiKey}";
    $body = json_encode([
        'contents'        => [['parts' => [['text' => $prompt]]]],
        'generationConfig' => [
            'temperature'     => 0.7,
            'maxOutputTokens' => 2048,
        ],
    ]);

    if ($body === false) {
        throw new RuntimeException('Failed to encode request body: ' . json_last_error_msg());
    }

    $ch = curl_init($url);

    if ($ch === false) {
        throw new RuntimeException('Failed to initialise cURL');
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 30,
    ]);

    $response  = curl_exec($ch);
    $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException("cURL request failed: {$curlError}");
    }

    $data = json_decode($response, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException('Failed to decode Gemini response: ' . json_last_error_msg());
    }

    if ($httpCode !== 200) {
        $apiMessage = $data['error']['message'] ?? 'No error message provided';
        $apiStatus  = $data['error']['status']  ?? 'UNKNOWN';
        throw new RuntimeException("Gemini API error [{$httpCode}] {$apiStatus}: {$apiMessage}");
    }

    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

    if ($text === null) {
        $finishReason = $data['candidates'][0]['finishReason'] ?? 'UNKNOWN';
        throw new RuntimeException("Empty Gemini response. Finish reason: {$finishReason}");
    }

    return $text;
}
