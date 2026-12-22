-- La misma tabla que database/01-esquema.sql, en el dialecto de SQLite (para las pruebas).
CREATE TABLE denuncias (
    id                 INTEGER PRIMARY KEY AUTOINCREMENT,
    titulo             VARCHAR(100) NOT NULL,
    descripcion        VARCHAR(500) NOT NULL,
    ubicacion          VARCHAR(150) NOT NULL,
    estado             VARCHAR(20)  NOT NULL DEFAULT 'pendiente'
                       CHECK (estado IN ('pendiente', 'en_proceso', 'resuelta')),
    ciudadano          VARCHAR(100) NOT NULL,
    telefono_ciudadano VARCHAR(16)  NOT NULL,
    fecha_registro     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);
