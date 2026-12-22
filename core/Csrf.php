<?php

declare(strict_types=1);

/** Token por sesión: un formulario de otro sitio no puede enviar acciones en nombre del usuario. */
final class Csrf
{
    private array $sesion;

    public function __construct(array &$sesion)
    {
        $this->sesion = &$sesion;
    }

    public function token(): string
    {
        return $this->sesion['csrf'] ??= bin2hex(random_bytes(32));
    }

    public function esValido(mixed $token): bool
    {
        return is_string($token)
            && isset($this->sesion['csrf'])
            && hash_equals($this->sesion['csrf'], $token);
    }
}
