<?php
$config = require __DIR__ . '/config.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function normalizar(string $s): string { return preg_replace('/[^a-z0-9]/', '', strtolower($s)); }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }
function validar_csrf(): void {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Sesión expirada o archivos demasiado grandes. Recarga la página.'); }
}
// Parámetro de texto seguro (ignora arreglos)
function p(array $origen, string $k): string { return is_string($origen[$k] ?? null) ? trim($origen[$k]) : ''; }

function db(): PDO {
    global $config;
    static $pdo = null;
    return $pdo ??= new PDO("mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4",
        $config['db_user'], $config['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}

function cabecera(string $titulo): void {
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">',
        '<title>', h($titulo), '</title><link rel="stylesheet" href="estilo.css?v=3"></head><body><main><h1>', h($titulo), '</h1>';
}
function pie(): void { echo '</main></body></html>'; }

// Login de una sola clave
if (empty($_SESSION['ok'])) {
    $error = '';
    if (isset($_POST['clave'])) {
        validar_csrf();
        if (hash_equals($config['app_pass'], p($_POST, 'clave'))) {
            session_regenerate_id(true);
            $_SESSION['ok'] = true;
            header('Location: index.php'); exit;
        }
        sleep(2);
        $error = 'Clave incorrecta';
    }
    cabecera('Entrar');
    echo '<form method="post" class="filtros">', csrf(), '<input type="password" name="clave" placeholder="Clave" required><button>Entrar</button></form><p>', h($error), '</p>';
    pie(); exit;
}

// Copia la imagen de la wiki a uploads/ y devuelve la ruta local (null si no se pudo)
function copiar_imagen_catalogo(string $url): ?string {
    if (!str_starts_with($url, 'https://static.wikia.nocookie.net/') || !function_exists('curl_init')) return null;
    $ruta = 'uploads/cat_' . sha1($url) . '.jpg';
    if (is_file(__DIR__ . '/' . $ruta)) return $ruta; // ya la tenemos
    $ch = curl_init(preg_replace('#/revision/latest$#', '/revision/latest/scale-to-width-down/600', $url));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 10,
        CURLOPT_USERAGENT => 'InventarioAutitos/1.0 (uso personal)']);
    $datos = curl_exec($ch);
    $ok = curl_getinfo($ch, CURLINFO_RESPONSE_CODE) === 200;
    if (!$ok || !is_string($datos)) return null;
    $info = @getimagesizefromstring($datos);
    if (!$info || $info[0] * $info[1] > 16000000) return null;
    $img = @imagecreatefromstring($datos);
    if (!$img) return null;
    $lienzo = imagecreatetruecolor($info[0], $info[1]);
    imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255)); // fondo blanco si es transparente
    imagecopy($lienzo, $img, 0, 0, 0, 0, $info[0], $info[1]);
    // Se escribe aparte y se renombra, para que nadie lea una imagen a medias
    $temporal = __DIR__ . '/' . $ruta . '.' . bin2hex(random_bytes(4));
    return imagejpeg($lienzo, $temporal, 85) && rename($temporal, __DIR__ . '/' . $ruta) ? $ruta : null;
}
