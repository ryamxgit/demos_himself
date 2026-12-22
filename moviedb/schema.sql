CREATE TABLE IF NOT EXISTS peliculas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tmdb_id     INT UNSIGNED NOT NULL,
    titulo      VARCHAR(255) NOT NULL,
    anio        SMALLINT UNSIGNED NULL,
    poster_path VARCHAR(100) NULL,
    fecha_vista DATE NOT NULL,
    nota        TINYINT UNSIGNED NULL,
    comentario  VARCHAR(1000) NOT NULL DEFAULT '',
    creado_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fecha (fecha_vista)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
