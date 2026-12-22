<?php

declare(strict_types=1);

final class Conexion
{
    /**
     * @param array{dsn: string, usuario: string, clave: string} $db
     */
    public static function crear(array $db): PDO
    {
        return new PDO($db['dsn'], $db['usuario'], $db['clave'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
