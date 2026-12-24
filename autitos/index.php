<?php
require __DIR__ . '/comun.php';

// Copia las imágenes de catálogo pendientes (máximo 5 por visita)
$pendientes = db()->query('SELECT a.id, c.imagen_url FROM autos a JOIN catalogo c ON c.id = a.catalogo_id
    WHERE a.imagen_ref IS NULL AND c.imagen_url IS NOT NULL')->fetchAll();
$intentos = 0;
foreach ($pendientes as $x) {
    if (isset($_SESSION['fallidas'][$x['id']]) || $intentos >= 5) continue;
    $intentos++;
    $ruta = copiar_imagen_catalogo($x['imagen_url']);
    if ($ruta) db()->prepare('UPDATE autos SET imagen_ref = ? WHERE id = ?')->execute([$ruta, $x['id']]);
    else $_SESSION['fallidas'][$x['id']] = true;
}

$q = p($_GET, 'q');
$marca = p($_GET, 'marca');
$sql = 'SELECT * FROM v_grilla WHERE 1=1';
$args = [];
if ($q !== '') { $sql .= ' AND nombre LIKE ?'; $args[] = "%$q%"; }
if ($marca !== '') { $sql .= ' AND marca = ?'; $args[] = $marca; }
$st = db()->prepare($sql . ' ORDER BY nombre');
$st->execute($args);
$autos = $st->fetchAll();
$marcas = db()->query('SELECT nombre FROM marcas ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);

cabecera('Mi colección');
echo '<p>', count($autos), ' autos · <a href="agregar.php">+ Agregar auto</a></p>';
echo '<form class="filtros"><input type="search" name="q" value="', h($q), '" placeholder="Buscar por nombre"><select name="marca"><option value="">Todas las marcas</option>';
foreach ($marcas as $m) echo '<option', $m === $marca ? ' selected' : '', '>', h($m), '</option>';
echo '</select><button>Filtrar</button></form><div class="grilla">';
foreach ($autos as $a) {
    echo '<div class="tarjeta"><img loading="lazy" referrerpolicy="no-referrer" src="', h($a['miniatura']), '" data-propia="', h($a['foto_diagonal']), '" onerror="this.onerror=null;this.src=this.dataset.propia" alt=""><div><b>', h($a['nombre']),
        '</b><small>', h($a['marca'] . ($a['anio'] ? ' · ' . $a['anio'] : '')), '</small></div></div>';
}
echo '</div>';
pie();
