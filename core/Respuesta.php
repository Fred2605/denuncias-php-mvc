<?php

declare(strict_types=1);

/**
 * Lo que devuelve un controlador: una vista o una redirección. El controlador
 * no imprime ni envía cabeceras, así se puede probar sin servidor web.
 */
final class Respuesta
{
    private function __construct(
        public readonly ?string $vista,
        public readonly array $datos,
        public readonly int $estado,
        public readonly ?string $destino,
    ) {
    }

    public static function vista(string $vista, array $datos = [], int $estado = 200): self
    {
        return new self($vista, $datos, $estado, null);
    }

    /** 303: después de un POST, el navegador vuelve con GET y recargar no reenvía el formulario. */
    public static function redireccion(string $destino): self
    {
        return new self(null, [], 303, $destino);
    }

    public function enviar(string $carpetaVistas, array $comunes = []): void
    {
        http_response_code($this->estado);
        if ($this->destino !== null) {
            header('Location: ' . $this->destino);
            return;
        }
        echo Vista::renderizar($carpetaVistas, $this->vista, $this->datos + $comunes);
    }
}
