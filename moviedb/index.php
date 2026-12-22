<?php
require __DIR__ . '/lib.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $error = 'La página expiró, intenta de nuevo.';
    } elseif (isset($_POST['salir'])) {
        session_destroy();
        header('Location: index.php');
        exit;
    } elseif (password_verify($_POST['clave'] ?? '', $config['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['ok'] = true;
        header('Location: index.php');
        exit;
    } else {
        sleep(2); // frena intentos repetidos
        $error = 'Contraseña incorrecta.';
    }
}
$csrf = htmlspecialchars($_SESSION['csrf']);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf" content="<?= $csrf ?>">
  <title>Mi bitácora de películas</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<?php if (empty($_SESSION['ok'])): ?>
  <form method="post" class="login">
    <h1>Mi bitácora</h1>
    <input type="hidden" name="csrf" value="<?= $csrf ?>">
    <input type="password" name="clave" placeholder="Contraseña" required autofocus>
    <button>Entrar</button>
    <p class="error"><?= htmlspecialchars($error) ?></p>
  </form>
<?php else: ?>
  <header>
    <h1>Mi bitácora</h1>
    <select id="anio" aria-label="Año"></select>
    <select id="filtro" aria-label="Dónde la vi">
      <option value="">Todas</option>
      <option value="cine">Cine</option>
      <option value="home">Home Cinema</option>
    </select>
    <select id="genero" aria-label="Género"></select>
    <select id="minima" aria-label="Nota mínima">
      <option value="">Todas las notas</option>
      <option value="1">★ 1 o más</option>
      <option value="2">★ 2 o más</option>
      <option value="3">★ 3 o más</option>
      <option value="4">★ 4 o más</option>
      <option value="5">★ 5 o más</option>
      <option value="6">★ 6 o más</option>
      <option value="7">★ 7 o más</option>
      <option value="8">★ 8 o más</option>
      <option value="9">★ 9 o más</option>
    </select>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <button name="salir" class="secundario">Salir</button>
    </form>
  </header>
  <main>
    <form id="buscador">
      <input id="q" type="search" placeholder="Buscar película..." required>
      <button>Buscar</button>
    </form>
    <p id="aviso" class="error" role="alert"></p>
    <div id="resultados" class="galeria"></div>
    <h2 id="resumen"></h2>
    <p id="meses"></p>
    <div id="vistas" class="galeria"></div>
  </main>

  <dialog id="dialogo">
    <form id="ficha">
      <h3 id="ficha-titulo"></h3>
      <label>Fecha en que la viste <input type="date" name="fecha_vista" required></label>
      <label>Dónde la vi
        <select name="lugar">
          <option value="cine">Cine</option>
          <option value="home">Home Cinema</option>
        </select>
      </label>
      <label>Nota (1 a 10) <input type="number" name="nota" min="1" max="10"></label>
      <label>Comentario <textarea name="comentario" maxlength="1000" rows="3"></textarea></label>
      <p id="ficha-error" class="error"></p>
      <div class="botones">
        <button type="button" id="eliminar" class="peligro">Eliminar</button>
        <button type="button" id="cancelar" class="secundario">Cancelar</button>
        <button>Guardar</button>
      </div>
    </form>
  </dialog>
  <footer>Este producto usa la API de TMDB, pero no está avalado ni certificado por TMDB.</footer>
  <script src="app.js"></script>
<?php endif; ?>
</body>
</html>
