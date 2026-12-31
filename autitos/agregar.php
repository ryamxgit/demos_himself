<?php
require __DIR__ . '/comun.php';
require __DIR__ . '/buscar.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    try {
        $cat = null;
        if ((int) p($_POST, 'catalogo_id') > 0) {
            $st = db()->prepare('SELECT * FROM catalogo WHERE id = ?');
            $st->execute([(int) p($_POST, 'catalogo_id')]);
            $cat = $st->fetch() ?: null;
        }
        $nombre = $cat['nombre'] ?? mb_substr(p($_POST, 'nombre'), 0, 150);
        if ($nombre === '') throw new RuntimeException('Elige un candidato o escribe el nombre.');
        $diagonal = guardar_foto('foto_diagonal');
        if (!$diagonal) throw new RuntimeException('Falta la foto en diagonal.');
        $base = guardar_foto('foto_base');
        $anioBase = (int) p($_POST, 'anio_base');
        db()->prepare('INSERT INTO autos (catalogo_id, marca_id, nombre, anio, anio_base, color, estado, foto_diagonal, foto_base, identificado_por, notas) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                $cat['id'] ?? null,
                $cat['marca_id'] ?? (int) p($_POST, 'marca_id'),
                $nombre,
                $cat['anio'] ?? null,
                ($anioBase >= 1900 && $anioBase <= 2100) ? $anioBase : null,
                $cat['color'] ?? null,
                in_array(p($_POST, 'estado'), ['excelente','bueno','regular','malo'], true) ? p($_POST, 'estado') : null,
                $diagonal, $base,
                $cat ? 'catalogo' : 'manual',
                p($_POST, 'notas') ?: null,
            ]);
        registrar((int) db()->lastInsertId(), 'Agregado', $cat ? 'Versión del catálogo' : 'Datos a mano');
        header('Location: index.php'); exit;
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

$q = p($_GET, 'q');
$color = p($_GET, 'color');
$anioBase = (int) p($_GET, 'anio_base');
$pag = max(1, (int) p($_GET, 'pag'));
[$total, $filas] = buscar_catalogo($q, $color, $anioBase, $pag);

cabecera('Agregar auto');
echo '<p><a href="index.php">← Mi colección</a></p><p class="error">', h($error), '</p>';
formulario_busqueda($q, $color, $anioBase);

if ($q !== '') {
    echo '<p>', $total, ' coincidencias. Toca la que se parezca a tu auto.</p>';
    echo '<form method="post" enctype="multipart/form-data">', csrf(), '<input type="hidden" name="anio_base" value="', $anioBase ?: '', '"><div class="grilla">';
    echo '<label class="tarjeta"><input type="radio" name="catalogo_id" value="0" checked><div><b>Ninguno calza</b><small>Guardar con datos a mano</small></div></label>';
    foreach ($filas as $r) tarjeta_version($r);
    echo '</div>';
    paginacion(['q' => $q, 'anio_base' => $anioBase ?: '', 'color' => $color], $pag, $total);
    echo '<fieldset><legend>Solo si ninguno calza</legend><input name="nombre" value="', h($q), '"><select name="marca_id">';
    foreach (db()->query('SELECT id, nombre FROM marcas ORDER BY id') as $m) echo '<option value="', (int) $m['id'], '">', h($m['nombre']), '</option>';
    echo '</select></fieldset>';
    echo '<label class="campo">Foto en diagonal<input type="file" name="foto_diagonal" accept="image/*" required></label>',
        '<label class="campo">Foto de la base (opcional)<input type="file" name="foto_base" accept="image/*"></label>',
        '<label class="campo">Estado<select name="estado"><option value="">Sin indicar</option><option>excelente</option><option>bueno</option><option>regular</option><option>malo</option></select></label>',
        '<label class="campo">Notas<textarea name="notas"></textarea></label><button>Guardar en mi colección</button></form><script src="fotos.js?v=2"></script>';
}
pie();
