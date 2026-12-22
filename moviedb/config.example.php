<?php
// Copia este archivo como config.php y completa los datos.
return [
    // MySQL (los datos los entrega tu hosting)
    'db_dsn'  => 'mysql:host=localhost;dbname=TU_BASE;charset=utf8mb4',
    'db_user' => 'TU_USUARIO',
    'db_pass' => 'TU_CLAVE',

    // TMDB: "Token de acceso de lectura de la API" (el largo, no la API key corta)
    'tmdb_token' => 'TU_TOKEN',

    // Contraseña para entrar a la app, guardada como hash. Se genera con:
    //   php -r "echo password_hash('mi-clave', PASSWORD_DEFAULT), PHP_EOL;"
    'password_hash' => '',

    'tmdb_url' => 'https://api.themoviedb.org/3',
];
