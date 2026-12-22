<?php

declare(strict_types=1);

/**
 * Configuración leída de variables de entorno: el código no guarda claves.
 * DB_DSN permite otra base (por ejemplo, sqlite:/ruta/denuncias.db).
 */
return [
    'db' => [
        'dsn' => getenv('DB_DSN') ?: sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            getenv('DB_HOST') ?: 'localhost',
            getenv('DB_PORT') ?: '3306',
            getenv('DB_NAME') ?: 'denuncias'
        ),
        'usuario' => getenv('DB_USER') ?: 'denuncias',
        'clave' => getenv('DB_PASSWORD') ?: '',
    ],
];
