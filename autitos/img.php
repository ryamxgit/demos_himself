<?php
// Entrega la imagen de una versión del catálogo desde nuestro hosting (la copia la primera vez).
// Solo recibe un id: nadie puede usar este script para descargar direcciones arbitrarias.
require __DIR__ . '/comun.php';
session_write_close(); // si no, las imágenes de una página se descargarían de a una

$st = db()->prepare('SELECT imagen_url FROM catalogo WHERE id = ?');
$st->execute([(int) p($_GET, 'id')]);
$url = (string) $st->fetchColumn();
$ruta = $url !== '' ? copiar_imagen_catalogo($url) : null;
if (!$ruta) { http_response_code(404); exit; }

header('Content-Type: image/jpeg');
header('Cache-Control: private, max-age=2592000');
header_remove('Pragma');
header_remove('Expires');
readfile(__DIR__ . '/' . $ruta);
