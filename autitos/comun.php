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
        '<title>', h($titulo), '</title><link rel="stylesheet" href="estilo.css?v=6"></head><body><main><h1>', h($titulo), '</h1>';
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

// Reescribe la imagen con GD: valida que sea una foto y la reduce
function guardar_foto(string $campo): ?string {
    $f = $_FILES[$campo] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('La foto no subió (quizás supera el límite del hosting).');
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) throw new RuntimeException('Usa fotos JPG, PNG o WebP.');
    if ($info[0] * $info[1] > 16000000) throw new RuntimeException('La foto es demasiado grande.');
    $img = imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$img) throw new RuntimeException('No pude leer la foto.');
    $escala = min(1, 1600 / max($info[0], $info[1]));
    if ($escala < 1) $img = imagescale($img, (int) round($info[0] * $escala), (int) round($info[1] * $escala));
    $ruta = 'uploads/' . bin2hex(random_bytes(12)) . '.jpg';
    if (!imagejpeg($img, __DIR__ . '/' . $ruta, 85)) throw new RuntimeException('No pude guardar la foto; revisa permisos de uploads.');
    return $ruta;
}

// Historial: si fallara (por ejemplo, falta la tabla) la app sigue funcionando y queda en el error_log
function registrar(int $autoId, string $accion, ?string $detalle = null): void {
    try {
        db()->prepare('INSERT INTO autitos_log (auto_id, accion, detalle) VALUES (?,?,?)')
            ->execute([$autoId, $accion, $detalle === null ? null : mb_substr($detalle, 0, 500)]);
    } catch (PDOException $e) {
        error_log('autitos_log: ' . $e->getMessage());
    }
}

// Entradas de un auto, de la más nueva a la más antigua, en hora de Chile
function historial(int $autoId): array {
    try {
        $st = db()->prepare('SELECT accion, detalle, UNIX_TIMESTAMP(creado_en) AS momento FROM autitos_log WHERE auto_id = ? ORDER BY id DESC');
        $st->execute([$autoId]);
        $filas = $st->fetchAll();
    } catch (PDOException $e) {
        error_log('autitos_log: ' . $e->getMessage());
        return [];
    }
    foreach ($filas as &$f) {
        $f['fecha'] = (new DateTime('@' . $f['momento']))->setTimezone(new DateTimeZone('America/Santiago'))->format('d-m-Y H:i');
    }
    return $filas;
}
