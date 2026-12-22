<?php
/** @var array $denuncias */
/** @var array<string, int> $conteo */
/** @var string|null $estadoFiltro */
/** @var array|null $flash */
/** @var string $csrf */

$colores = ['pendiente' => 'warning', 'en_proceso' => 'info', 'resuelta' => 'success'];
$iconos = ['pendiente' => 'fa-hourglass-half', 'en_proceso' => 'fa-person-digging', 'resuelta' => 'fa-circle-check'];
$plurales = ['pendiente' => 'Pendientes', 'en_proceso' => 'En proceso', 'resuelta' => 'Resueltas'];

// Si un formulario volvió con errores, solo ese se reabre, con lo que se había escrito.
$formularioConErrores = $flash['formulario'] ?? null;
$delFormulario = fn (string $formulario, string $clave): array =>
    $formularioConErrores === $formulario ? ($flash[$clave] ?? []) : [];
$valoresActualizar = $delFormulario('actualizar', 'datos');
?>
<div class="content-header">
    <div class="container-fluid d-flex flex-wrap align-items-center justify-content-between">
        <h1 class="m-0">Gestión de denuncias</h1>
        <button class="btn btn-primary" data-toggle="modal" data-target="#modal-registrar">
            <i class="fas fa-plus mr-1"></i> Registrar denuncia
        </button>
    </div>
</div>

<div class="content">
    <div class="container-fluid">
        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['tipo'] === 'exito' ? 'success' : 'danger' ?> alert-dismissible" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
                <?= e($flash['mensaje']) ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-6 col-lg-3">
                <a href="index.php" class="small-box bg-primary d-block<?= $estadoFiltro === null ? ' filtro-activo' : '' ?>">
                    <div class="inner">
                        <h3><?= array_sum($conteo) ?></h3>
                        <p>Todas</p>
                    </div>
                    <div class="icon"><i class="fas fa-flag"></i></div>
                </a>
            </div>
            <?php foreach (DenunciaModel::ESTADOS as $estado => $texto): ?>
                <div class="col-6 col-lg-3">
                    <a href="index.php?estado=<?= e($estado) ?>"
                       class="small-box bg-<?= $colores[$estado] ?> d-block<?= $estadoFiltro === $estado ? ' filtro-activo' : '' ?>">
                        <div class="inner">
                            <h3><?= $conteo[$estado] ?></h3>
                            <p><?= e($plurales[$estado]) ?></p>
                        </div>
                        <div class="icon"><i class="fas <?= $iconos[$estado] ?>"></i></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <?= $estadoFiltro === null ? 'Todas las denuncias' : 'Denuncias: ' . e(mb_strtolower($plurales[$estadoFiltro])) ?>
                </h2>
                <?php if ($estadoFiltro !== null): ?>
                    <a href="index.php" class="float-right small">Ver todas</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <!-- data-priority: en pantallas angostas se ocultan primero las columnas con número mayor
                     y se ven al tocar la fila. -->
                <table id="tabla-denuncias" class="table table-hover table-striped w-100">
                    <thead>
                    <tr>
                        <th class="text-nowrap" data-priority="3">N.°</th>
                        <th data-priority="1">Título</th>
                        <th data-priority="8">Descripción</th>
                        <th data-priority="4">Ubicación</th>
                        <th data-priority="2">Estado</th>
                        <th data-priority="6">Ciudadano</th>
                        <th data-priority="7">Teléfono</th>
                        <th data-priority="5">Registrada</th>
                        <th class="text-right" data-priority="1">Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($denuncias as $d): ?>
                        <tr>
                            <td><?= (int) $d['id'] ?></td>
                            <td class="font-weight-bold"><?= e($d['titulo']) ?></td>
                            <td class="descripcion"><?= e($d['descripcion']) ?></td>
                            <td><?= e($d['ubicacion']) ?></td>
                            <td>
                                <span class="badge badge-<?= $colores[$d['estado']] ?? 'secondary' ?>">
                                    <?= e(DenunciaModel::ESTADOS[$d['estado']] ?? $d['estado']) ?>
                                </span>
                            </td>
                            <td><?= e($d['ciudadano']) ?></td>
                            <td><?= e($d['telefono_ciudadano']) ?></td>
                            <td data-order="<?= e($d['fecha_registro']) ?>"><?= e(date('d/m/Y H:i', strtotime((string) $d['fecha_registro']))) ?></td>
                            <td class="acciones text-right">
                                <button type="button" class="btn btn-warning btn-sm editar" title="Editar"
                                        aria-label="Editar la denuncia <?= (int) $d['id'] ?>"
                                        data-id="<?= (int) $d['id'] ?>"
                                        data-titulo="<?= e($d['titulo']) ?>"
                                        data-descripcion="<?= e($d['descripcion']) ?>"
                                        data-ubicacion="<?= e($d['ubicacion']) ?>"
                                        data-estado="<?= e($d['estado']) ?>"
                                        data-ciudadano="<?= e($d['ciudadano']) ?>"
                                        data-telefono="<?= e($d['telefono_ciudadano']) ?>">
                                    <i class="fas fa-pen"></i>
                                </button>
                                <button type="button" class="btn btn-danger btn-sm eliminar" title="Eliminar"
                                        aria-label="Eliminar la denuncia <?= (int) $d['id'] ?>"
                                        data-id="<?= (int) $d['id'] ?>" data-titulo="<?= e($d['titulo']) ?>">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-registrar" tabindex="-1" role="dialog" aria-labelledby="titulo-registrar" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" action="index.php?a=registrar" method="POST">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo-registrar">Registrar denuncia</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <?php
                $prefijo = 'registrar';
                $valores = $delFormulario('registrar', 'datos');
                $errores = $delFormulario('registrar', 'errores');
                require __DIR__ . '/_campos.php';
                ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Registrar</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modal-actualizar" tabindex="-1" role="dialog" aria-labelledby="titulo-actualizar" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" action="index.php?a=actualizar" method="POST">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo-actualizar">Editar denuncia</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" id="actualizar-id" value="<?= e($valoresActualizar['id'] ?? '') ?>">
                <?php
                $prefijo = 'actualizar';
                $valores = $valoresActualizar;
                $errores = $delFormulario('actualizar', 'errores');
                require __DIR__ . '/_campos.php';
                ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modal-eliminar" tabindex="-1" role="dialog" aria-labelledby="titulo-eliminar" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form class="modal-content" action="index.php?a=eliminar" method="POST">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo-eliminar">Eliminar denuncia</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">&times;</button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" id="eliminar-id">
                <p class="mb-0">¿Eliminar la denuncia «<strong id="eliminar-titulo"></strong>»? No se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger">Eliminar</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Se ejecuta cuando ya cargaron jQuery y las demás librerías (al final de la página).
    document.addEventListener('DOMContentLoaded', function () {
        $('#tabla-denuncias').DataTable({
            order: [[7, 'desc']],
            responsive: true,
            columnDefs: [{ orderable: false, targets: 8 }],
            language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' }
        });

        // Los datos van en atributos data-* ya escapados; jQuery los lee como texto.
        $(document).on('click', '.editar', function () {
            const d = $(this).data();
            $('#actualizar-id').val(d.id);
            ['titulo', 'descripcion', 'ubicacion', 'estado', 'ciudadano'].forEach(function (campo) {
                $('#actualizar-' + campo).val(String(d[campo])).removeClass('is-invalid');
            });
            $('#actualizar-telefono_ciudadano').val(String(d.telefono)).removeClass('is-invalid');
            $('#modal-actualizar .invalid-feedback').remove();
            $('#modal-actualizar').modal('show');
        });

        $(document).on('click', '.eliminar', function () {
            $('#eliminar-id').val($(this).data('id'));
            $('#eliminar-titulo').text(String($(this).data('titulo')));
            $('#modal-eliminar').modal('show');
        });

        <?php if ($formularioConErrores === 'registrar' || $formularioConErrores === 'actualizar'): ?>
        $('#modal-<?= $formularioConErrores ?>').modal('show');
        <?php endif; ?>
    });
</script>
