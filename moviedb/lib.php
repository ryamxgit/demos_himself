<?php
if (!is_file(__DIR__ . '/config.php')) {
    http_response_code(500);
    exit('Falta config.php (copia config.example.php).');
}
$config = require __DIR__ . '/config.php';
date_default_timezone_set('America/Santiago');

session_set_cookie_params([
    'lifetime' => 0,
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function db(): PDO
{
    global $config;
    static $pdo;
    return $pdo ??= new PDO($config['db_dsn'], $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}
