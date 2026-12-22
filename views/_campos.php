<?php
/**
 * Campos del formulario de denuncia, compartidos por "registrar" y "actualizar".
 * @var string $prefijo  para que los id no se repitan entre los dos formularios
 * @var array  $valores  lo que se muestra en cada campo
 * @var array  $errores  mensaje por campo
 */
$campos = [
    'titulo' => ['Título', 'text', 100],
    'descripcion' => ['Descripción', 'textarea', 500],
    'ubicacion' => ['Ubicación', 'text', 150],
    'ciudadano' => ['Ciudadano', 'text', 100],
    'telefono_ciudadano' => ['Teléfono', 'tel', 20],
];
?>
<?php foreach ($campos as $nombre => [$etiqueta, $tipo, $maximo]): ?>
    <?php $id = "$prefijo-$nombre"; $error = $errores[$nombre] ?? null; ?>
    <div class="form-group">
        <label for="<?= e($id) ?>"><?= e($etiqueta) ?></label>
        <?php if ($tipo === 'textarea'): ?>
            <textarea class="form-control<?= $error ? ' is-invalid' : '' ?>" name="<?= e($nombre) ?>" id="<?= e($id) ?>"
                      rows="3" maxlength="<?= $maximo ?>" required><?= e($valores[$nombre] ?? '') ?></textarea>
        <?php else: ?>
            <input type="<?= e($tipo) ?>" class="form-control<?= $error ? ' is-invalid' : '' ?>" name="<?= e($nombre) ?>"
                   id="<?= e($id) ?>" value="<?= e($valores[$nombre] ?? '') ?>" maxlength="<?= $maximo ?>" required>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="invalid-feedback"><?= e($error) ?></div>
        <?php endif; ?>
    </div>
    <?php if ($nombre === 'ubicacion'): ?>
        <?php $error = $errores['estado'] ?? null; ?>
        <div class="form-group">
            <label for="<?= e("$prefijo-estado") ?>">Estado</label>
            <select class="form-control<?= $error ? ' is-invalid' : '' ?>" name="estado" id="<?= e("$prefijo-estado") ?>" required>
                <?php foreach (DenunciaModel::ESTADOS as $valor => $texto): ?>
                    <option value="<?= e($valor) ?>"<?= ($valores['estado'] ?? 'pendiente') === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($error): ?>
                <div class="invalid-feedback"><?= e($error) ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
