<?php

declare(strict_types=1);

// Única entrada pública: el servidor web apunta a esta carpeta, así que config/,
// models/ y demás no se pueden pedir directamente por URL.
$raiz = dirname(__DIR__);
require $raiz . '/bootstrap.php';

date_default_timezone_set('America/Lima');
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

$config = require $raiz . '/config/config.php';
$aplicacion = new Aplicacion(
    require $raiz . '/routes/routes.php',
    fn (): PDO => Conexion::crear($config['db'])
);

$respuesta = $aplicacion->atender($_SERVER['REQUEST_METHOD'] ?? 'GET', $_GET, $_POST, $_SESSION);
$respuesta->enviar($raiz . '/views', ['csrf' => (new Csrf($_SESSION))->token()]);
