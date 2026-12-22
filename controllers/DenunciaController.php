<?php

declare(strict_types=1);

final class DenunciaController
{
    public function __construct(
        private readonly DenunciaModel $modelo,
        private readonly Flash $flash,
    ) {
    }

    public function index(array $consulta): Respuesta
    {
        $estado = $consulta['estado'] ?? null;
        if (!is_string($estado) || !array_key_exists($estado, DenunciaModel::ESTADOS)) {
            $estado = null;
        }

        return Respuesta::vista('denuncias', [
            'denuncias' => $this->modelo->listar($estado),
            'conteo' => $this->modelo->contarPorEstado(),
            'estadoFiltro' => $estado,
            'flash' => $this->flash->tomar(),
        ]);
    }

    public function registrar(array $formulario): Respuesta
    {
        ['datos' => $datos, 'errores' => $errores] = ValidadorDenuncia::validar($formulario);
        if ($errores) {
            $this->flash->error('Revisa los datos de la denuncia.', $errores, $datos, 'registrar');
            return Respuesta::redireccion('index.php');
        }

        $id = $this->modelo->registrar($datos);
        $this->flash->exito("Denuncia #$id registrada.");
        return Respuesta::redireccion('index.php');
    }

    public function actualizar(array $formulario): Respuesta
    {
        $id = self::id($formulario);
        if ($id === null) {
            return self::solicitudInvalida();
        }

        ['datos' => $datos, 'errores' => $errores] = ValidadorDenuncia::validar($formulario);
        if ($errores) {
            $this->flash->error('Revisa los datos de la denuncia.', $errores, $datos + ['id' => $id], 'actualizar');
        } elseif ($this->modelo->actualizar($id, $datos)) {
            $this->flash->exito("Denuncia #$id actualizada.");
        } else {
            $this->flash->error("La denuncia #$id ya no existe.");
        }
        return Respuesta::redireccion('index.php');
    }

    public function eliminar(array $formulario): Respuesta
    {
        $id = self::id($formulario);
        if ($id === null) {
            return self::solicitudInvalida();
        }

        if ($this->modelo->eliminar($id)) {
            $this->flash->exito("Denuncia #$id eliminada.");
        } else {
            $this->flash->error("La denuncia #$id ya no existe.");
        }
        return Respuesta::redireccion('index.php');
    }

    private static function id(array $formulario): ?int
    {
        $id = filter_var($formulario['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }

    private static function solicitudInvalida(): Respuesta
    {
        return Respuesta::vista('error', [
            'titulo' => 'Solicitud inválida',
            'mensaje' => 'Falta el número de la denuncia o no es válido.',
        ], 400);
    }
}
