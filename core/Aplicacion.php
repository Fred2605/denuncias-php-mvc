<?php

declare(strict_types=1);

/** Recibe la solicitud, elige la acción permitida y devuelve la respuesta. */
final class Aplicacion
{
    /**
     * @param array<string, array<string, string>> $rutas ver routes/routes.php
     * @param Closure(): PDO $conectar la conexión se abre solo si hace falta
     */
    public function __construct(
        private readonly array $rutas,
        private readonly Closure $conectar,
    ) {
    }

    public function atender(string $metodo, array $consulta, array $formulario, array &$sesion): Respuesta
    {
        $metodo = $metodo === 'HEAD' ? 'GET' : $metodo;
        $accion = is_string($consulta['a'] ?? null) ? $consulta['a'] : 'index';
        $manejador = $this->rutas[$metodo][$accion] ?? null;

        if ($manejador === null) {
            $existeConOtroMetodo = array_filter($this->rutas, fn (array $acciones) => isset($acciones[$accion]));
            return $existeConOtroMetodo
                ? self::error(405, 'Acción no permitida', 'Esa acción solo se envía desde un formulario.')
                : self::error(404, 'Página no encontrada', 'La dirección no corresponde a ninguna página.');
        }

        if ($metodo === 'POST' && !(new Csrf($sesion))->esValido($formulario['csrf'] ?? null)) {
            return self::error(403, 'La sesión expiró', 'Vuelve a la lista de denuncias y envía el formulario otra vez.');
        }

        try {
            $conexion = ($this->conectar)();
        } catch (PDOException $e) {
            error_log('[denuncias] ' . $e->getMessage());
            return self::error(503, 'Servicio no disponible', 'No se pudo conectar con la base de datos. Intenta en unos minutos.');
        }

        $controlador = new DenunciaController(new DenunciaModel($conexion), new Flash($sesion));
        return $controlador->$manejador($metodo === 'POST' ? $formulario : $consulta);
    }

    private static function error(int $estado, string $titulo, string $mensaje): Respuesta
    {
        return Respuesta::vista('error', ['titulo' => $titulo, 'mensaje' => $mensaje], $estado);
    }
}
