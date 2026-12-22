-- Esquema para MySQL 8. Docker Compose lo ejecuta solo al crear la base.
-- A mano: CREATE DATABASE denuncias CHARACTER SET utf8mb4; USE denuncias; y luego este archivo.

CREATE TABLE denuncias (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo             VARCHAR(100) NOT NULL,
    descripcion        VARCHAR(500) NOT NULL,
    ubicacion          VARCHAR(150) NOT NULL,
    estado             VARCHAR(20)  NOT NULL DEFAULT 'pendiente',
    ciudadano          VARCHAR(100) NOT NULL,
    telefono_ciudadano VARCHAR(16)  NOT NULL,
    fecha_registro     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_denuncias_estado (estado),
    CONSTRAINT chk_denuncias_estado CHECK (estado IN ('pendiente', 'en_proceso', 'resuelta'))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
