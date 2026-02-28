<?php
session_start();
session_destroy();

setcookie('sr_token', '', [
    'expires'  => time() - 3600,
    'path'     => '/',
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Lax'
]);

header('Location: /');
exit;
