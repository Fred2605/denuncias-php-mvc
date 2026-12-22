<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/** La aplicación completa sin servidor web: rutas, CSRF, controlador, modelo y vistas. */
final class AplicacionTest extends TestCase
{
    private PDO $db;
    private Aplicacion $aplicacion;
    private array $sesion = [];
    private string $token;

    protected function setUp(): void
    {
        $this->db = baseDePrueba();
        $this->aplicacion = new Aplicacion(
            require dirname(__DIR__) . '/routes/routes.php',
            fn (): PDO => $this->db
        );
        $this->token = (new Csrf($this->sesion))->token();
    }

    private function get(array $consulta = []): Respuesta
    {
        return $this->aplicacion->atender('GET', $consulta, [], $this->sesion);
    }

    private function post(string $accion, array $formulario, bool $conToken = true): Respuesta
    {
        if ($conToken) {
            $formulario['csrf'] = $this->token;
        }
        return $this->aplicacion->atender('POST', ['a' => $accion], $formulario, $this->sesion);
    }

    private function html(Respuesta $respuesta): string
    {
        return Vista::renderizar(dirname(__DIR__) . '/views', $respuesta->vista, $respuesta->datos + ['csrf' => $this->token]);
    }

    public function testRegistraYMuestraElMensajeUnaSolaVez(): void
    {
        $respuesta = $this->post('registrar', denunciaValida());

        $this->assertSame(303, $respuesta->estado);
        $this->assertSame('index.php', $respuesta->destino);

        $pagina = $this->html($this->get());
        $this->assertStringContainsString('Denuncia #1 registrada.', $pagina);
        $this->assertStringContainsString('Poste caído', $pagina);

        $this->assertStringNotContainsString('Denuncia #1 registrada.', $this->html($this->get()));
    }

    public function testConErroresReabreElFormularioConLoEscrito(): void
    {
        $this->post('registrar', denunciaValida(['titulo' => 'Bache profundo', 'telefono_ciudadano' => 'abc']));

        $pagina = $this->html($this->get());
        $this->assertStringContainsString('Revisa los datos de la denuncia.', $pagina);
        $this->assertStringContainsString('El teléfono debe tener entre 7 y 15 dígitos', $pagina);
        $this->assertStringContainsString('value="Bache profundo"', $pagina);
        $this->assertStringContainsString("$('#modal-registrar').modal('show')", $pagina);
        $this->assertSame(0, (int) $this->db->query('SELECT COUNT(*) FROM denuncias')->fetchColumn());
    }

    public function testEscapaLoQueEscribeElUsuario(): void
    {
        $this->post('registrar', denunciaValida([
            'titulo' => '<script>alert("xss")</script>',
            'ciudadano' => '"><img src=x onerror=alert(1)>',
        ]));

        $pagina = $this->html($this->get());
        $this->assertStringNotContainsString('<script>alert', $pagina);
        $this->assertStringNotContainsString('<img src=x', $pagina);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', $pagina);
    }

    public function testRechazaEnviosSinTokenCsrf(): void
    {
        $respuesta = $this->post('registrar', denunciaValida(), conToken: false);

        $this->assertSame(403, $respuesta->estado);
        $this->assertSame(0, (int) $this->db->query('SELECT COUNT(*) FROM denuncias')->fetchColumn());

        $respuesta = $this->post('eliminar', ['id' => 1, 'csrf' => 'otro-token'], conToken: false);
        $this->assertSame(403, $respuesta->estado);
    }

    public function testSoloAtiendeAccionesDeLaLista(): void
    {
        // Antes, ?c= y ?a= elegían cualquier archivo y cualquier método.
        $this->assertSame(404, $this->get(['a' => '../config/config'])->estado);
        $this->assertSame(404, $this->get(['a' => '__construct'])->estado);
        $this->assertSame(405, $this->get(['a' => 'eliminar', 'id' => '1'])->estado);
    }

    public function testActualizaYElimina(): void
    {
        $this->post('registrar', denunciaValida());

        $this->post('actualizar', denunciaValida(['id' => '1', 'estado' => 'resuelta']));
        $this->assertStringContainsString('Denuncia #1 actualizada.', $this->html($this->get()));

        $this->post('eliminar', ['id' => '1']);
        $pagina = $this->html($this->get());
        $this->assertStringContainsString('Denuncia #1 eliminada.', $pagina);
        $this->assertStringNotContainsString('Poste caído', $pagina);
    }

    public function testAvisaSiLaDenunciaYaNoExiste(): void
    {
        $this->post('eliminar', ['id' => '7']);

        $this->assertStringContainsString('La denuncia #7 ya no existe.', $this->html($this->get()));
    }

    public function testRechazaUnIdInvalido(): void
    {
        $this->assertSame(400, $this->post('eliminar', ['id' => 'abc'])->estado);
        $this->assertSame(400, $this->post('actualizar', denunciaValida(['id' => '-3']))->estado);
    }

    public function testFiltraPorEstado(): void
    {
        $this->post('registrar', denunciaValida(['titulo' => 'Ya resuelta', 'estado' => 'resuelta']));
        $this->post('registrar', denunciaValida(['titulo' => 'Todavía pendiente']));

        $pagina = $this->html($this->get(['estado' => 'resuelta']));
        $this->assertStringContainsString('Ya resuelta', $pagina);
        $this->assertStringNotContainsString('Todavía pendiente', $pagina);
    }

    public function testSiNoHayBaseMuestraUnErrorSinDetallesTecnicos(): void
    {
        $sinBase = new Aplicacion(
            require dirname(__DIR__) . '/routes/routes.php',
            fn (): PDO => throw new PDOException('SQLSTATE[HY000] [2002] Connection refused')
        );
        $registro = ini_set('error_log', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null');

        $respuesta = $sinBase->atender('GET', [], [], $this->sesion);
        ini_set('error_log', (string) $registro);

        $this->assertSame(503, $respuesta->estado);
        $this->assertStringNotContainsString('SQLSTATE', $this->html($respuesta));
    }
}
