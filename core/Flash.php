<?php

declare(strict_types=1);

/**
 * Mensaje que sobrevive a una redirección y se muestra una sola vez.
 * Si hubo errores, guarda también lo escrito para volver a mostrarlo en el formulario.
 */
final class Flash
{
    private array $sesion;

    public function __construct(array &$sesion)
    {
        $this->sesion = &$sesion;
    }

    public function exito(string $mensaje): void
    {
        $this->sesion['flash'] = ['tipo' => 'exito', 'mensaje' => $mensaje];
    }

    /**
     * @param string|null $formulario 'registrar' o 'actualizar': cuál volver a abrir
     */
    public function error(string $mensaje, array $errores = [], array $datos = [], ?string $formulario = null): void
    {
        $this->sesion['flash'] = [
            'tipo' => 'error',
            'mensaje' => $mensaje,
            'errores' => $errores,
            'datos' => $datos,
            'formulario' => $formulario,
        ];
    }

    public function tomar(): ?array
    {
        $flash = $this->sesion['flash'] ?? null;
        unset($this->sesion['flash']);
        return $flash;
    }
}
