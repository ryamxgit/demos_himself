# Bitácora de películas

Requisitos: PHP 8.1 o superior (con curl, mbstring y pdo_mysql), MySQL y HTTPS.

## Instalación
1. Crea la base MySQL y su usuario en el panel de tu hosting.
2. Importa `schema.sql` (por ejemplo con phpMyAdmin).
3. Crea una cuenta en themoviedb.org y pide acceso en Ajustes > API.
   Copia el "Token de acceso de lectura de la API".
4. Copia `config.example.php` como `config.php` y completa los datos.
5. Genera el hash de tu contraseña y pégalo en `password_hash`:

       php -r "echo password_hash('mi-clave', PASSWORD_DEFAULT), PHP_EOL;"

6. Sube todo a una carpeta de tu hosting, incluido `.htaccess` (es un archivo oculto).
7. Abre `https://tudominio.cl/bitacora/`.

Si tu hosting no usa Apache o LiteSpeed, `.htaccess` no se aplica: bloquea desde
el servidor el acceso a `config.example.php`, `schema.sql` y `README.md`.

TMDB es gratuita para uso no comercial y pide atribución (está en el pie de página).
