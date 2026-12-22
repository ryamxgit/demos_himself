<?php
require __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');

function responder($data, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function tmdb(string $ruta, array $params, bool $opcional = false): ?array
{
    global $config;
    $ch = curl_init($config['tmdb_url'] . $ruta . '?' . http_build_query($params));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $config['tmdb_token'], 'Accept: application/json'],
    ]);
    $body   = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($body === false || $status !== 200) {
        if ($opcional) {
            return null;
        }
        responder(['error' => "No se pudo consultar TMDB (HTTP $status). Revisa el token."], 502);
    }
    return json_decode($body, true) ?: [];
}

// Los dos primeros géneros, separados por coma; null si TMDB no responde (se reintenta al listar)
function generos(int $tmdbId): ?string
{
    $p = tmdb("/movie/$tmdbId", ['language' => 'es'], true);
    return $p === null ? null : mb_substr(implode(', ', array_slice(array_column($p['genres'] ?? [], 'name'), 0, 2)), 0, 255);
}

// Valida fecha, lugar, nota y comentario (comunes a agregar y editar)
function datosVista(array $in): array
{
    $fecha = (string)($in['fecha_vista'] ?? '');
    $d = DateTime::createFromFormat('!Y-m-d', $fecha);
    if (!$d || $d->format('Y-m-d') !== $fecha || $fecha < '1900-01-01' || $fecha > date('Y-m-d')) {
        responder(['error' => 'La fecha no es válida o es futura.'], 422);
    }
    $lugar = $in['lugar'] ?? '';
    if (!in_array($lugar, ['cine', 'home'], true)) {
        responder(['error' => 'Indica dónde la viste.'], 422);
    }
    $nota = $in['nota'] ?? '';
    if ($nota === '' || $nota === null) {
        $nota = null;
    } elseif (filter_var($nota, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]) === false) {
        responder(['error' => 'La nota va de 1 a 10.'], 422);
    }
    $comentario = mb_substr(trim((string)($in['comentario'] ?? '')), 0, 1000);
    return [$fecha, $lugar, $nota === null ? null : (int)$nota, $comentario];
}

if (empty($_SESSION['ok'])) {
    responder(['error' => 'Sesión expirada. Recarga la página.'], 401);
}

$accion = $_GET['accion'] ?? '';
$in = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
        responder(['error' => 'Token inválido. Recarga la página.'], 403);
    }
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
} elseif (!in_array($accion, ['buscar', 'listar'], true)) {
    responder(['error' => 'Método no permitido.'], 405);
}

try {
    switch ($accion) {
        case 'buscar':
            $q = trim((string)($_GET['q'] ?? ''));
            if ($q === '') {
                responder([]);
            }
            $res = tmdb('/search/movie', ['query' => $q, 'language' => 'es-CL', 'include_adult' => 'false']);
            responder(array_map(fn($p) => [
                'tmdb_id'     => $p['id'],
                'titulo'      => $p['title'],
                'anio'        => substr($p['release_date'] ?? '', 0, 4) ?: null,
                'poster_path' => $p['poster_path'] ?? null,
            ], array_slice($res['results'] ?? [], 0, 12)));

        case 'listar':
            $anio = (int)($_GET['anio'] ?? date('Y'));
            $st = db()->prepare('SELECT * FROM peliculas WHERE fecha_vista BETWEEN ? AND ? ORDER BY fecha_vista DESC, id DESC');
            $st->execute(["$anio-01-01", "$anio-12-31"]);
            $peliculas = $st->fetchAll();
            // Completa los géneros que falten (películas cargadas antes de este cambio)
            $guardar = db()->prepare('UPDATE peliculas SET generos = ? WHERE id = ?');
            $pendientes = 10; // máximo de consultas a TMDB por carga
            foreach ($peliculas as &$p) {
                if ($p['generos'] === null && $pendientes-- > 0) {
                    $p['generos'] = generos((int)$p['tmdb_id']);
                    if ($p['generos'] !== null) {
                        $guardar->execute([$p['generos'], $p['id']]);
                    }
                }
            }
            unset($p);
            $anios = db()->query('SELECT DISTINCT YEAR(fecha_vista) FROM peliculas')->fetchAll(PDO::FETCH_COLUMN);
            $anios = array_unique(array_merge([(int)date('Y')], array_map('intval', $anios)));
            rsort($anios);
            responder(['peliculas' => $peliculas, 'anios' => $anios]);

        case 'agregar':
            $titulo = mb_substr(trim((string)($in['titulo'] ?? '')), 0, 255);
            $tmdbId = (int)($in['tmdb_id'] ?? 0);
            if ($titulo === '' || $tmdbId <= 0) {
                responder(['error' => 'Elige una película de la búsqueda.'], 422);
            }
            $poster = (string)($in['poster_path'] ?? '');
            $poster = preg_match('#^/[A-Za-z0-9_-]+\.(jpg|png)$#', $poster) ? $poster : null;
            [$fecha, $lugar, $nota, $comentario] = datosVista($in);
            db()->prepare('INSERT INTO peliculas (tmdb_id, titulo, anio, poster_path, generos, fecha_vista, lugar, nota, comentario) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$tmdbId, $titulo, (int)($in['anio'] ?? 0) ?: null, $poster, generos($tmdbId), $fecha, $lugar, $nota, $comentario]);
            responder(['ok' => true]);

        case 'editar':
            [$fecha, $lugar, $nota, $comentario] = datosVista($in);
            db()->prepare('UPDATE peliculas SET fecha_vista = ?, lugar = ?, nota = ?, comentario = ? WHERE id = ?')
                ->execute([$fecha, $lugar, $nota, $comentario, (int)($in['id'] ?? 0)]);
            responder(['ok' => true]);

        case 'eliminar':
            db()->prepare('DELETE FROM peliculas WHERE id = ?')->execute([(int)($in['id'] ?? 0)]);
            responder(['ok' => true]);

        default:
            responder(['error' => 'Acción desconocida.'], 404);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    responder(['error' => 'Error de base de datos. Revisa config.php y schema.sql.'], 500);
}
