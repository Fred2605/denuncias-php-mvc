<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidadorDenunciaTest extends TestCase
{
    public function testAceptaUnaDenunciaCompletaYLimpiaLosTextos(): void
    {
        $resultado = ValidadorDenuncia::validar(denunciaValida([
            'titulo' => '   Poste    caído  ',
            'telefono_ciudadano' => '987 111-222',
        ]));

        $this->assertSame([], $resultado['errores']);
        $this->assertSame('Poste caído', $resultado['datos']['titulo']);
        $this->assertSame('987111222', $resultado['datos']['telefono_ciudadano']);
    }

    public function testExigeLosCamposObligatoriosConMensajesEnEspanol(): void
    {
        $errores = ValidadorDenuncia::validar([])['errores'];

        $this->assertSame('El título es obligatorio', $errores['titulo']);
        $this->assertSame('La descripción es obligatoria', $errores['descripcion']);
        $this->assertSame('La ubicación es obligatoria', $errores['ubicacion']);
        $this->assertSame('El nombre del ciudadano es obligatorio', $errores['ciudadano']);
        $this->assertArrayHasKey('estado', $errores);
        $this->assertArrayHasKey('telefono_ciudadano', $errores);
    }

    public function testCuentaElLargoEnCaracteresNoEnBytes(): void
    {
        $this->assertSame([], ValidadorDenuncia::validar(denunciaValida(['titulo' => str_repeat('ñ', 100)]))['errores']);

        $errores = ValidadorDenuncia::validar(denunciaValida(['titulo' => str_repeat('ñ', 101)]))['errores'];
        $this->assertSame('El título admite hasta 100 caracteres', $errores['titulo']);
    }

    public function testSoloAceptaLosEstadosDeLaLista(): void
    {
        // En los datos originales había una denuncia con "Parque Central" como estado.
        $errores = ValidadorDenuncia::validar(denunciaValida(['estado' => 'Parque Central']))['errores'];

        $this->assertSame(['estado' => 'Elige un estado de la lista'], $errores);
    }

    #[DataProvider('telefonos')]
    public function testValidaElTelefono(string $telefono, bool $valido): void
    {
        $errores = ValidadorDenuncia::validar(denunciaValida(['telefono_ciudadano' => $telefono]))['errores'];

        $this->assertSame($valido, !isset($errores['telefono_ciudadano']), $telefono);
    }

    public static function telefonos(): array
    {
        return [
            'celular' => ['987654321', true],
            'con código de país' => ['+51 987 654 321', true],
            'fijo con guion' => ['074-123456', true],
            'muy corto' => ['12345', false],
            'con letras' => ['UWU', false],
        ];
    }

    public function testIgnoraValoresQueNoSonTexto(): void
    {
        $errores = ValidadorDenuncia::validar(denunciaValida(['titulo' => ['no', 'es', 'texto']]))['errores'];

        $this->assertSame('El título es obligatorio', $errores['titulo']);
    }

    public function testRechazaTextoQueNoEsUtf8(): void
    {
        // "automática" en Windows-1252: la "á" es el byte 0xE1, que no es UTF-8 válido.
        $errores = ValidadorDenuncia::validar(denunciaValida(['titulo' => "Prueba autom\xE1tica"]))['errores'];

        $this->assertSame(['titulo' => 'El título tiene caracteres no válidos'], $errores);
    }
}
