<?php

declare(strict_types=1);

// Carga las clases de la aplicación. Lo usan public/index.php y las pruebas.
require __DIR__ . '/config/Conexion.php';
require __DIR__ . '/core/Csrf.php';
require __DIR__ . '/core/Flash.php';
require __DIR__ . '/core/Respuesta.php';
require __DIR__ . '/core/Vista.php';
require __DIR__ . '/models/DenunciaModel.php';
require __DIR__ . '/models/ValidadorDenuncia.php';
require __DIR__ . '/controllers/DenunciaController.php';
require __DIR__ . '/core/Aplicacion.php';
