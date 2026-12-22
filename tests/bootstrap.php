<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/bootstrap.php';

/** Base SQLite en memoria con la tabla de denuncias, nueva para cada prueba. */
function baseDePrueba(): PDO
{
    $pdo = Conexion::crear(['dsn' => 'sqlite::memory:', 'usuario' => '', 'clave' => '']);
    $pdo->exec((string) file_get_contents(__DIR__ . '/esquema-sqlite.sql'));
    return $pdo;
}

function denunciaValida(array $cambios = []): array
{
    return $cambios + [
        'titulo' => 'Poste caído',
        'descripcion' => 'Un poste de luz cayó sobre la vereda',
        'ubicacion' => 'Av. Balta 120, Chiclayo',
        'estado' => 'pendiente',
        'ciudadano' => 'Rosa Paredes',
        'telefono_ciudadano' => '987111222',
    ];
}
