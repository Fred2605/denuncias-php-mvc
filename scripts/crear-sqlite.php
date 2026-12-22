<?php

declare(strict_types=1);

// Crea una base SQLite con las denuncias de ejemplo, para probar el sitio sin MySQL.
// Uso: php scripts/crear-sqlite.php [archivo]   (por defecto, denuncias.sqlite en la raíz)

$raiz = dirname(__DIR__);
$archivo = $argv[1] ?? $raiz . '/denuncias.sqlite';
if (file_exists($archivo)) {
    fwrite(STDERR, "Ya existe $archivo. Bórralo si quieres empezar de nuevo.\n");
    exit(1);
}

$pdo = new PDO('sqlite:' . $archivo, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec(file_get_contents($raiz . '/tests/esquema-sqlite.sql'));
$pdo->exec(file_get_contents($raiz . '/database/02-datos-ejemplo.sql'));

$total = $pdo->query('SELECT COUNT(*) FROM denuncias')->fetchColumn();
echo "Listo: $archivo con $total denuncias.\n";
echo 'Ahora levanta el sitio con DB_DSN="sqlite:' . realpath($archivo) . '" php -S localhost:8000 -t public' . "\n";
