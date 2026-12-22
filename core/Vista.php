<?php

declare(strict_types=1);

final class Vista
{
    /** Ejecuta la plantilla con sus datos y la envuelve en el diseño común. */
    public static function renderizar(string $carpeta, string $vista, array $datos): string
    {
        $contenido = self::incluir("$carpeta/$vista.php", $datos);
        return self::incluir("$carpeta/diseno.php", $datos + ['contenido' => $contenido]);
    }

    private static function incluir(string $archivo, array $datos): string
    {
        extract($datos, EXTR_SKIP);
        ob_start();
        require $archivo;
        return (string) ob_get_clean();
    }
}

/** Escapa texto para HTML. Todo lo que viene de la base o del usuario pasa por aquí. */
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
