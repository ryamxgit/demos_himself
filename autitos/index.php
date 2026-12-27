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
// Celular: 16 casillas por página; escritorio: 40. Una la ocupa "+ Agregar auto"
$porPagina = (preg_match('/Mobi/i', $_SERVER['HTTP_USER_AGENT'] ?? '') ? 16 : 40) - 1;
$st = db()->prepare(str_replace('SELECT *', 'SELECT COUNT(*)', $sql));
$st->execute($args);
$total = (int) $st->fetchColumn();
$paginas = max(1, (int) ceil($total / $porPagina));
$pag = min(max(1, (int) p($_GET, 'pag')), $paginas);
$st = db()->prepare($sql . ' ORDER BY nombre, id LIMIT ' . $porPagina . ' OFFSET ' . (($pag - 1) * $porPagina));
$st->execute($args);
$autos = $st->fetchAll();
$filtros = array_filter(['q' => $q, 'marca' => $marca], fn($v) => $v !== '');
$_SESSION['lista'] = http_build_query($filtros + ['pag' => $pag]); // para volver desde la ficha
$marcas = db()->query('SELECT nombre FROM marcas ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);

cabecera('Mi colección');
echo '<p>', $total, $total === 1 ? ' auto</p>' : ' autos</p>';
echo '<form class="filtros"><input type="search" name="q" value="', h($q), '" placeholder="Buscar por nombre"><select name="marca"><option value="">Todas las marcas</option>';
foreach ($marcas as $m) echo '<option', $m === $marca ? ' selected' : '', '>', h($m), '</option>';
echo '</select><button>Filtrar</button></form><div class="grilla">';
echo '<a class="nuevo" href="agregar.php">+ Agregar auto</a>';
foreach ($autos as $a) {
    echo '<a class="tarjeta" href="ficha.php?id=', (int) $a['id'], '"><img loading="lazy" referrerpolicy="no-referrer" class="', $a['miniatura'] === $a['foto_diagonal'] ? 'propia' : 'catalogo', '" src="', h($a['miniatura']), '" data-propia="', h($a['foto_diagonal']), '" onerror="this.onerror=null;this.src=this.dataset.propia" alt=""><div><b>', h($a['nombre']),
        '</b><small>', h($a['marca'] . ($a['anio'] ? ' · ' . $a['anio'] : '')), '</small></div></a>';
}
echo '</div>';
if ($paginas > 1) {
    echo '<nav class="paginas">';
    echo $pag > 1 ? '<a href="?' . h(http_build_query($filtros + ['pag' => $pag - 1])) . '">← Anterior</a>' : '<span></span>';
    echo '<span>Página ', $pag, ' de ', $paginas, '</span>';
    echo $pag < $paginas ? '<a href="?' . h(http_build_query($filtros + ['pag' => $pag + 1])) . '">Siguiente →</a>' : '<span></span>';
    echo '</nav>';
}
pie();
