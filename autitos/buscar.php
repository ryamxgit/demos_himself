<?php
// Búsqueda en el catálogo, compartida por agregar.php y ficha.php

// Color en español => texto que usa el catálogo (en inglés)
const COLORES = ['Amarillo'=>'yellow','Azul'=>'blue','Blanco'=>'white','Café'=>'brown','Celeste'=>'light blue','Dorado'=>'gold',
    'Gris'=>'gr_y','Morado'=>'purple','Naranja'=>'orange','Negro'=>'black','Plateado'=>'silver','Rojo'=>'red','Rosado'=>'pink','Verde'=>'green'];
const POR_PAGINA = 24;

function buscar_catalogo(string $q, string $color, int $anioBase, int $pag): array {
    if (normalizar($q) === '') return [0, []];
    $where = 'nombre_busqueda LIKE ?';
    $args = ['%' . normalizar($q) . '%'];
    if (isset(COLORES[$color])) { $where .= ' AND color LIKE ?'; $args[] = '%' . COLORES[$color] . '%'; }
    // Una versión no puede haberse vendido antes del año grabado en el molde (margen de 1)
    if ($anioBase > 1900) { $where .= ' AND (anio IS NULL OR anio >= ?)'; $args[] = $anioBase - 1; }
    $st = db()->prepare("SELECT COUNT(*) FROM catalogo WHERE $where");
    $st->execute($args);
    $total = (int) $st->fetchColumn();
    $st = db()->prepare("SELECT * FROM catalogo WHERE $where ORDER BY anio, color, id LIMIT " . POR_PAGINA . ' OFFSET ' . ((max(1, $pag) - 1) * POR_PAGINA));
    $st->execute($args);
    return [$total, $st->fetchAll()];
}

function formulario_busqueda(string $q, string $color, int $anioBase, array $ocultos = []): void {
    echo '<form class="filtros">';
    foreach ($ocultos as $k => $v) echo '<input type="hidden" name="', h($k), '" value="', h($v), '">';
    echo '<input name="q" value="', h($q), '" placeholder="Nombre en la base" required><input name="anio_base" type="number" value="', $anioBase ?: '',
        '" placeholder="Año de la base"><select name="color"><option value="">Cualquier color</option>';
    foreach (array_keys(COLORES) as $c) echo '<option', $c === $color ? ' selected' : '', '>', $c, '</option>';
    echo '</select><button>Buscar</button></form>';
}

function tarjeta_version(array $r, string $extra = ''): void {
    echo '<label class="tarjeta"><input type="radio" name="catalogo_id" value="', (int) $r['id'], '" ', $extra, '>',
        $r['imagen_url'] ? '<img loading="lazy" referrerpolicy="no-referrer" src="' . h($r['imagen_url']) . '" alt="">' : '',
        '<div><b>', h($r['nombre']), '</b><small>', h(implode(' · ', array_filter([$r['anio'], $r['color']]))), '</small><small>',
        h(implode(' · ', array_filter([$r['serie'], $r['toy_number'], $r['ruedas']]))), '</small></div></label>';
}

function paginacion(array $params, int $pag, int $total): void {
    echo '<p>';
    if ($pag > 1) echo '<a href="?', h(http_build_query($params + ['pag' => $pag - 1])), '">← Anteriores</a> ';
    if ($pag * POR_PAGINA < $total) echo '<a href="?', h(http_build_query($params + ['pag' => $pag + 1])), '">Siguientes →</a>';
    echo '</p>';
}
