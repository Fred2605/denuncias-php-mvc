<?php

declare(strict_types=1);

/**
 * Las únicas acciones que se pueden pedir: método HTTP => [?a= => método del controlador].
 * Todo lo que modifica datos es POST (y lleva token CSRF).
 */
return [
    'GET' => [
        'index' => 'index',
    ],
    'POST' => [
        'registrar' => 'registrar',
        'actualizar' => 'actualizar',
        'eliminar' => 'eliminar',
    ],
];
