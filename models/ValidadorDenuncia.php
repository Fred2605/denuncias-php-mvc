<?php

declare(strict_types=1);

/** Limpia y valida lo que llega del formulario, antes de tocar la base. */
final class ValidadorDenuncia
{
    /** campo => [nombre para el mensaje, "obligatorio" u "obligatoria", largo máximo] */
    private const TEXTOS = [
        'titulo' => ['El título', 'obligatorio', 100],
        'descripcion' => ['La descripción', 'obligatoria', 500],
        'ubicacion' => ['La ubicación', 'obligatoria', 150],
        'ciudadano' => ['El nombre del ciudadano', 'obligatorio', 100],
    ];

    /**
     * @return array{datos: array<string, string>, errores: array<string, string>}
     */
    public static function validar(array $entrada): array
    {
        $datos = [];
        $errores = [];

        foreach (self::TEXTOS as $campo => [$nombre, $obligatorio, $maximo]) {
            $valor = $entrada[$campo] ?? '';
            $datos[$campo] = self::texto($valor);
            if (is_string($valor) && !mb_check_encoding($valor, 'UTF-8')) {
                $errores[$campo] = "$nombre tiene caracteres no válidos";
            } elseif ($datos[$campo] === '') {
                $errores[$campo] = "$nombre es $obligatorio";
            } elseif (mb_strlen($datos[$campo]) > $maximo) {
                $errores[$campo] = "$nombre admite hasta $maximo caracteres";
            }
        }

        $datos['estado'] = self::texto($entrada['estado'] ?? '');
        if (!array_key_exists($datos['estado'], DenunciaModel::ESTADOS)) {
            $errores['estado'] = 'Elige un estado de la lista';
        }

        // Se aceptan espacios y guiones al escribirlo, pero se guarda solo con dígitos.
        $datos['telefono_ciudadano'] = str_replace([' ', '-'], '', self::texto($entrada['telefono_ciudadano'] ?? ''));
        if (!preg_match('/^\+?\d{7,15}$/', $datos['telefono_ciudadano'])) {
            $errores['telefono_ciudadano'] = 'El teléfono debe tener entre 7 y 15 dígitos';
        }

        return ['datos' => $datos, 'errores' => $errores];
    }

    /** Quita espacios de los extremos y junta los repetidos. Un texto que no es UTF-8 queda vacío. */
    private static function texto(mixed $valor): string
    {
        return is_string($valor) ? trim(preg_replace('/\s+/u', ' ', $valor) ?? '') : '';
    }
}
