<?php
// Copia este archivo como config.php y completa los datos.
return [
    // MySQL (los datos los entrega tu hosting)
    'db_dsn'  => 'mysql:host=localhost;dbname=ryamxcl_moviedb;charset=utf8mb4',
    'db_user' => 'ryamxcl_moviedb',
    'db_pass' => 'Clavitode0l0r5.',

    // TMDB: "Token de acceso de lectura de la API" (el largo, no la API key corta)
    'tmdb_token' => 'eyJhbGciOiJIUzI1NiJ9.eyJhdWQiOiI4YjE3YjM3YTAzOTA0NjE5MjUzZGYyN2E5YTU0YTc5NCIsIm5iZiI6MTc5NzkwNTQwMC42OTkwMDAxLCJzdWIiOiI2YjI5ZGJmODVmNzRhMDE2ZjM3NDVlMWIiLCJzY29wZXMiOlsiYXBpX3JlYWQiXSwidmVyc2lvbiI6MX0.YQJPFeUB937V9W0Q8o6I6F8zbDHAQW5ZGTXQ3q1YxSM',

    // Contraseña para entrar a la app, guardada como hash. Se genera con:
    //   php -r "echo password_hash('mi-clave', PASSWORD_DEFAULT), PHP_EOL;"
    'password_hash' => '$2y$12$zGzbaFw37ZXvUUs1IZ/GA.oijUqCEx8xTMEPRf5E8ZOTlDvWvbuLG',

    'tmdb_url' => 'https://api.themoviedb.org/3',
];
