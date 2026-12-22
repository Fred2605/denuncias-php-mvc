<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    public function testElTokenSeMantieneDuranteLaSesion(): void
    {
        $sesion = [];
        $csrf = new Csrf($sesion);

        $token = $csrf->token();

        $this->assertSame(64, strlen($token));
        $this->assertSame($token, $csrf->token());
        $this->assertSame($token, $sesion['csrf']);
    }

    public function testSoloAceptaElTokenDeLaSesion(): void
    {
        $sesion = [];
        $csrf = new Csrf($sesion);
        $token = $csrf->token();

        $this->assertTrue($csrf->esValido($token));
        $this->assertFalse($csrf->esValido('otro'));
        $this->assertFalse($csrf->esValido(null));
        $this->assertFalse($csrf->esValido([$token]));
    }

    public function testSinSesionNingunTokenEsValido(): void
    {
        $sesion = [];

        $this->assertFalse((new Csrf($sesion))->esValido(''));
    }
}
