<?php
require __DIR__ . '/comun.php';
require __DIR__ . '/buscar.php';

$id = (int) p($_GET, 'id');
function cargar(int $id): array|false {
    $st = db()->prepare('SELECT a.*, c.imagen_url, c.serie, c.toy_number, c.ruedas, c.nombre AS nombre_cat, m.nombre AS marca
        FROM autos a JOIN marcas m ON m.id = a.marca_id LEFT JOIN catalogo c ON c.id = a.catalogo_id WHERE a.id = ?');
    $st->execute([$id]);
    return $st->fetch();
}
$a = cargar($id);
if (!$a) { http_response_code(404); cabecera('No encontrado'); echo '<p><a href="index.php">← Mi colección</a></p>'; pie(); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    if (p($_POST, 'accion') === 'foto') {
        try {
            $nueva = guardar_foto('foto_diagonal');
            if (!$nueva) throw new RuntimeException('No elegiste ninguna foto.');
            db()->prepare('UPDATE autos SET foto_diagonal=? WHERE id=?')->execute([$nueva, $id]);
            registrar($id, 'Foto reemplazada');
            // La anterior ya no la usa nadie: se borra para no ocupar espacio
            $anterior = __DIR__ . '/uploads/' . basename($a['foto_diagonal']);
            if (is_file($anterior)) unlink($anterior);
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    } elseif (p($_POST, 'accion') === 'version') {
        $st = db()->prepare('SELECT * FROM catalogo WHERE id = ?');
        $st->execute([(int) p($_POST, 'catalogo_id')]);
        if ($c = $st->fetch()) {
            $ruta = $c['imagen_url'] ? copiar_imagen_catalogo($c['imagen_url']) : null;
            db()->prepare("UPDATE autos SET catalogo_id=?, marca_id=?, nombre=?, anio=?, color=?, imagen_ref=?, identificado_por='catalogo' WHERE id=?")
                ->execute([$c['id'], $c['marca_id'], $c['nombre'], $c['anio'], $c['color'], $ruta, $id]);
            unset($_SESSION['fallidas'][$id]);
            registrar($id, 'Versión cambiada', implode(' · ', array_filter([$c['nombre'], $c['anio'], $c['color'], $c['toy_number']])));
        }
    } elseif (p($_POST, 'accion') === 'marca') {
        $st = db()->prepare('SELECT id, nombre FROM marcas WHERE id = ?');
        $st->execute([(int) p($_POST, 'marca_id')]);
        $fila = $st->fetch();
        $nueva = (int) ($fila['id'] ?? 0);
        if ($nueva && $nueva !== (int) $a['marca_id']) {
            db()->prepare('UPDATE autos SET marca_id=? WHERE id=?')->execute([$nueva, $id]);
            registrar($id, 'Marca cambiada', $a['marca'] . ' → ' . $fila['nombre']);
            // La versión del catálogo pertenece a la marca anterior: se desvincula
            if ($a['catalogo_id']) {
                db()->prepare("UPDATE autos SET catalogo_id=NULL, anio=NULL, color=NULL, imagen_ref=NULL, identificado_por='manual' WHERE id=?")->execute([$id]);
            }
        }
    } else {
        $nombre = mb_substr(p($_POST, 'nombre'), 0, 150);
        $estado = p($_POST, 'estado');
        $nombre = $nombre !== '' ? $nombre : $a['nombre'];
        $estado = in_array($estado, ['excelente','bueno','regular','malo'], true) ? $estado : null;
        $notas = p($_POST, 'notas') ?: null;
        db()->prepare('UPDATE autos SET nombre=?, estado=?, notas=? WHERE id=?')->execute([$nombre, $estado, $notas, $id]);
        // Solo se anota lo que de verdad cambió
        $cambios = [];
        if ($nombre !== $a['nombre']) $cambios[] = 'nombre: ' . $a['nombre'] . ' → ' . $nombre;
        if ($estado !== $a['estado']) $cambios[] = 'estado: ' . ($a['estado'] ?? 'sin indicar') . ' → ' . ($estado ?? 'sin indicar');
        if (str_replace("\r\n", "\n", (string) $notas) !== str_replace("\r\n", "\n", trim((string) $a['notas']))) $cambios[] = 'notas actualizadas';
        if ($cambios) registrar($id, 'Datos editados', implode('; ', $cambios));
    }
    if ($error === '') { header("Location: ficha.php?id=$id&ok=1"); exit; }
}

function figura(?string $src, string $titulo): void {
    echo '<figure>', $src ? '<a href="' . h($src) . '" target="_blank" rel="noreferrer"><img referrerpolicy="no-referrer" src="' . h($src) . '" alt="' . h($titulo) . '"></a>'
        : '<div class="vacio">Sin imagen</div>', '<figcaption>', h($titulo), '</figcaption></figure>';
}

cabecera($a['nombre']);
echo '<p><a href="index.php?', h($_SESSION['lista'] ?? ''), '">← Mi colección</a></p>';
if (isset($_GET['ok'])) echo '<p class="ok">Cambios guardados.</p>';
if ($error !== '') echo '<p class="error">', h($error), '</p>';
echo '<div class="comparar">';
figura($a['foto_diagonal'], 'Tu auto');
figura($a['imagen_ref'] ?: ($a['imagen_url'] ? 'img.php?id=' . (int) $a['catalogo_id'] : null), 'Catálogo');
echo '</div>';
// Volver a tomar la foto en diagonal
echo '<details style="margin-top:12px"', $error !== '' ? ' open' : '', '><summary style="cursor:pointer;min-height:44px;display:flex;align-items:center;gap:8px">Cambiar mi foto</summary>',
    '<form method="post" enctype="multipart/form-data">', csrf(), '<input type="hidden" name="accion" value="foto">',
    '<label class="campo">Nueva foto en diagonal<input type="file" name="foto_diagonal" accept="image/*" required></label><button>Reemplazar foto</button></form></details>';
// Marca con lápiz para cambiarla (se despliega sin JavaScript)
echo '<details style="margin-top:12px"><summary style="list-style:none;cursor:pointer;display:inline-flex;align-items:center;gap:8px;min-height:44px" aria-label="Editar marca"><b>', h($a['marca']), '</b>',
    '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg></summary>',
    '<form method="post" class="filtros">', csrf(), '<input type="hidden" name="accion" value="marca"><select name="marca_id" aria-label="Marca">';
foreach (db()->query('SELECT id, nombre FROM marcas ORDER BY id') as $m) echo '<option value="', (int) $m['id'], '"', (int) $m['id'] === (int) $a['marca_id'] ? ' selected' : '', '>', h($m['nombre']), '</option>';
echo '</select><button>Cambiar marca</button></form></details>';
echo '<p>', h(implode(' · ', array_filter([$a['anio'], $a['color'], $a['serie'], $a['toy_number'], $a['ruedas']]))), '</p>';
if ($a['foto_base']) { echo '<div class="comparar">'; figura($a['foto_base'], 'Base'); echo '</div>'; }

echo '<form method="post">', csrf(), '<label class="campo">Nombre<input name="nombre" value="', h($a['nombre']), '" required></label><label class="campo">Estado<select name="estado"><option value="">Sin indicar</option>';
foreach (['excelente','bueno','regular','malo'] as $e) echo '<option', $e === $a['estado'] ? ' selected' : '', '>', $e, '</option>';
echo '</select></label><label class="campo">Notas<textarea name="notas">', h($a['notas']), '</textarea></label><button>Guardar cambios</button></form>';

// Cambiar versión
$buscando = isset($_GET['q']);
$q = $buscando ? p($_GET, 'q') : ($a['nombre_cat'] ?? $a['nombre']);
$color = p($_GET, 'color');
$anioBase = $buscando ? (int) p($_GET, 'anio_base') : (int) $a['anio_base'];
$pag = max(1, (int) p($_GET, 'pag'));
echo '<h2 id="version">Cambiar versión</h2>';
formulario_busqueda($q, $color, $anioBase, ['id' => $id]);
if ($buscando) {
    [$total, $filas] = buscar_catalogo($q, $color, $anioBase, $pag);
    echo '<p>', $total, ' coincidencias.</p>';
    if ($filas) {
        echo '<form method="post">', csrf(), '<input type="hidden" name="accion" value="version"><div class="grilla">';
        foreach ($filas as $r) tarjeta_version($r, 'required' . ((int) $r['id'] === (int) $a['catalogo_id'] ? ' checked' : ''));
        echo '</div><button>Usar esta versión</button></form>';
    }
    paginacion(['id' => $id, 'q' => $q, 'anio_base' => $anioBase ?: '', 'color' => $color], $pag, $total);
    echo '<script>document.getElementById("version").scrollIntoView()</script>';
}
echo '<h2>Historial</h2><ul style="padding-left:18px;color:#4b5563;font-size:14px;line-height:1.6">';
foreach (historial($id) as $l) echo '<li><b>', h($l['fecha']), '</b> — ', h($l['accion']), $l['detalle'] ? ': ' . h($l['detalle']) : '', '</li>';
echo '</ul>';
echo '<script src="fotos.js?v=2"></script>';
pie();
