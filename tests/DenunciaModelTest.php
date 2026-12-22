<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class DenunciaModelTest extends TestCase
{
    private PDO $db;
    private DenunciaModel $modelo;

    protected function setUp(): void
    {
        $this->db = baseDePrueba();
        $this->modelo = new DenunciaModel($this->db);
    }

    public function testRegistraYDevuelveElNuevoId(): void
    {
        $id = $this->modelo->registrar(denunciaValida());

        $guardada = $this->modelo->buscar($id);
        $this->assertSame('Poste caído', $guardada['titulo']);
        $this->assertNotEmpty($guardada['fecha_registro']);
    }

    public function testListaDeLaMasRecienteALaMasAntiguaYFiltraPorEstado(): void
    {
        $this->db->exec((string) file_get_contents(dirname(__DIR__) . '/database/02-datos-ejemplo.sql'));

        $todas = $this->modelo->listar();
        $this->assertCount(22, $todas);
        $this->assertSame('Olor a gas', $todas[0]['titulo']);

        $resueltas = $this->modelo->listar('resuelta');
        $this->assertCount(5, $resueltas);
        $this->assertSame(['resuelta'], array_unique(array_column($resueltas, 'estado')));
    }

    public function testCuentaPorEstadoIncluyendoLosQueNoTienenDenuncias(): void
    {
        $this->modelo->registrar(denunciaValida());
        $this->modelo->registrar(denunciaValida());
        $this->modelo->registrar(denunciaValida(['estado' => 'resuelta']));

        $this->assertSame(['pendiente' => 2, 'en_proceso' => 0, 'resuelta' => 1], $this->modelo->contarPorEstado());
    }

    public function testActualizaAunqueLosDatosNoCambien(): void
    {
        // Antes, guardar sin cambios mostraba "ERROR DE ACTUALIZACION".
        $id = $this->modelo->registrar(denunciaValida());

        $this->assertTrue($this->modelo->actualizar($id, denunciaValida()));
        $this->assertTrue($this->modelo->actualizar($id, denunciaValida(['estado' => 'en_proceso'])));
        $this->assertSame('en_proceso', $this->modelo->buscar($id)['estado']);
    }

    public function testNoActualizaNiEliminaUnaQueNoExiste(): void
    {
        $this->assertFalse($this->modelo->actualizar(999, denunciaValida()));
        $this->assertFalse($this->modelo->eliminar(999));
    }

    public function testElimina(): void
    {
        $id = $this->modelo->registrar(denunciaValida());

        $this->assertTrue($this->modelo->eliminar($id));
        $this->assertNull($this->modelo->buscar($id));
    }

    public function testIgnoraCamposQueNoSonDeLaTabla(): void
    {
        $id = $this->modelo->registrar(denunciaValida(['id' => 50, 'fecha_registro' => '1999-01-01 00:00:00']));

        $this->assertNotSame(50, $id);
        $this->assertStringStartsNotWith('1999', $this->modelo->buscar($id)['fecha_registro']);
    }
}
