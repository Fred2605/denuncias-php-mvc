<?php

declare(strict_types=1);

/** Acceso a la tabla denuncias. Todas las consultas usan parámetros preparados. */
final class DenunciaModel
{
    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'en_proceso' => 'En proceso',
        'resuelta' => 'Resuelta',
    ];

    private const CAMPOS = ['titulo', 'descripcion', 'ubicacion', 'estado', 'ciudadano', 'telefono_ciudadano'];

    public function __construct(private readonly PDO $db)
    {
    }

    /** De la más reciente a la más antigua; opcionalmente solo las de un estado. */
    public function listar(?string $estado = null): array
    {
        $sql = 'SELECT * FROM denuncias';
        $parametros = [];
        if ($estado !== null) {
            $sql .= ' WHERE estado = :estado';
            $parametros['estado'] = $estado;
        }
        $consulta = $this->db->prepare($sql . ' ORDER BY fecha_registro DESC, id DESC');
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    public function buscar(int $id): ?array
    {
        $consulta = $this->db->prepare('SELECT * FROM denuncias WHERE id = :id');
        $consulta->execute(['id' => $id]);
        return $consulta->fetch() ?: null;
    }

    /** @return array<string, int> cantidad por estado, con todos los estados aunque tengan 0 */
    public function contarPorEstado(): array
    {
        $conteo = array_fill_keys(array_keys(self::ESTADOS), 0);
        foreach ($this->db->query('SELECT estado, COUNT(*) AS total FROM denuncias GROUP BY estado') as $fila) {
            if (isset($conteo[$fila['estado']])) {
                $conteo[$fila['estado']] = (int) $fila['total'];
            }
        }
        return $conteo;
    }

    /** @return int el id de la denuncia nueva */
    public function registrar(array $datos): int
    {
        $consulta = $this->db->prepare(
            'INSERT INTO denuncias (titulo, descripcion, ubicacion, estado, ciudadano, telefono_ciudadano)
             VALUES (:titulo, :descripcion, :ubicacion, :estado, :ciudadano, :telefono_ciudadano)'
        );
        $consulta->execute($this->soloCampos($datos));
        return (int) $this->db->lastInsertId();
    }

    /** @return bool false si la denuncia ya no existe */
    public function actualizar(int $id, array $datos): bool
    {
        // MySQL informa 0 filas afectadas si los datos no cambiaron: se comprueba la existencia aparte.
        if ($this->buscar($id) === null) {
            return false;
        }
        $consulta = $this->db->prepare(
            'UPDATE denuncias SET titulo = :titulo, descripcion = :descripcion, ubicacion = :ubicacion,
                estado = :estado, ciudadano = :ciudadano, telefono_ciudadano = :telefono_ciudadano
             WHERE id = :id'
        );
        $consulta->execute($this->soloCampos($datos) + ['id' => $id]);
        return true;
    }

    /** @return bool false si la denuncia ya no existe */
    public function eliminar(int $id): bool
    {
        $consulta = $this->db->prepare('DELETE FROM denuncias WHERE id = :id');
        $consulta->execute(['id' => $id]);
        return $consulta->rowCount() > 0;
    }

    private function soloCampos(array $datos): array
    {
        return array_intersect_key($datos, array_flip(self::CAMPOS));
    }
}
