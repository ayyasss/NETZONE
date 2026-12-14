<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'domain' => '',
        'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax'
    ]);
    session_start();
}
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config/database.php';
$pdo->exec("SET time_zone = '+07:00'");
require_once __DIR__ . '/functions.php';
