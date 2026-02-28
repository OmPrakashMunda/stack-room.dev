<?php

require_once '../../config/db.php';
require_once '../../vendor/autoload.php';

session_start();
if (isset($_GET['redirect'])) {
    $_SESSION['post_login_redirect'] = $_GET['redirect'];
}

$client = new Google_Client();
$client->setClientId($_ENV['GOOGLE_CLIENT_ID']);
$client->setClientSecret($_ENV['GOOGLE_CLIENT_SECRET']);
$client->setRedirectUri($_ENV['GOOGLE_REDIRECT_URI']);
$client->addScope('email');
$client->addScope('profile');
$client->setAccessType('offline');

$authUrl = $client->createAuthUrl();
header('Location: ' . $authUrl);
exit;
