<?php
require_once '../../config/db.php';
require_once '../../vendor/autoload.php';

session_start();

if (!isset($_GET['code'])) {
    header('Location: /');
    exit;
}

$client = new Google_Client();
$client->setClientId($_ENV['GOOGLE_CLIENT_ID']);
$client->setClientSecret($_ENV['GOOGLE_CLIENT_SECRET']);
$client->setRedirectUri($_ENV['GOOGLE_REDIRECT_URI']);

try {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);

    if (isset($token['error'])) {
        header('Location: /?auth_error=1');
        exit;
    }

    $client->setAccessToken($token);
    $oauth      = new Google_Service_Oauth2($client);
    $googleUser = $oauth->userinfo->get();

    $google_id  = $googleUser->id;
    $name       = $googleUser->name;
    $email      = $googleUser->email;
    $avatar_url = $googleUser->picture;

    // Upsert user
    $stmt = $pdo->prepare("
        INSERT INTO users (google_id, name, email, avatar_url)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            name       = VALUES(name),
            avatar_url = VALUES(avatar_url),
            last_login = NOW()
    ");
    $stmt->execute([$google_id, $name, $email, $avatar_url]);

    // Fetch user id
    $stmt = $pdo->prepare("SELECT id FROM users WHERE google_id = ?");
    $stmt->execute([$google_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Create JWT
    $payload = [
        'sub'    => $user['id'],
        'name'   => $name,
        'email'  => $email,
        'avatar' => $avatar_url,
        'iat'    => time(),
        'exp'    => time() + (60 * 60 * 24 * 7)
    ];

    $jwt = generateJWT($payload, $_ENV['JWT_SECRET']);

    // Set httpOnly cookie
    setcookie('sr_token', $jwt, [
        'expires'  => time() + (60 * 60 * 24 * 7),
        'path'     => '/',
        'secure'   => true,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    // Redirect to original destination or lobby
    $redirect = $_SESSION['post_login_redirect'] ?? '/lobby/';
    unset($_SESSION['post_login_redirect']);
    header('Location: ' . $redirect);
    exit;

} catch (Exception $e) {
    error_log($e->getMessage()); 
    header('Location: /?auth_error=1');
    exit;
}
