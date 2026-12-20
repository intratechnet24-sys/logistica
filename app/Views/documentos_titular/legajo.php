<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $estadoBadge = [
        'vigente'       => '<span class="badge bg-success">Vigente</span>',
        'por_vencer'    => '<span class="badge bg-warning text-dark">Por vencer</span>',
        'vencido'       => '<span class="badge bg-danger">Vencido</span>',
        'deshabilitado' => '<span class="badge bg-secondary">Deshabilitado</span>',
    ];
    $rutaVolver = match ($titularTipo) {
        'personal'  => 'personal',
        'proveedor' => 'proveedores',
        default     => 'empresas',
    };
    $colTitular = match ($titularTipo) {
        'personal'  => 'id_personal',
        'proveedor' => 'id_proveedor',
        default     => 'id_empresa',
    };
?>

<div class="mb-3">
    <a href="<?= base_url($rutaVolver) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
</div>

<?php $hayAlgo = !empty($documentos) || !empty($carpetasRaiz) || !empty($archivosRaiz); ?>
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-folder2-open me-2"></i><?= esc($titulo) ?></span>
        <div class="d-flex gap-2">
            <a href="<?= base_url($rutaVolver . '/' . $titular[$colTitular] . '/documentos/nuevo') ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Cargar documento
            </a>
            <?php if (!empty($documentos)): ?>
            <a href="<?= base_url($rutaVolver . '/' . $titular[$colTitular] . '/legajo')  ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-file-earmark-zip me-1"></i>Descargar legajo
            </a>
            <?php endif; ?>
            <?php if ($titularTipo === 'empresa'): ?>
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevaCarpetaRaiz">
                <i class="bi bi-folder-plus me-1"></i>Nueva carpeta
            </button>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSubirArchivoRaiz">
                <i class="bi bi-upload me-1"></i>Subir archivo
            </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (!$hayAlgo): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-folder-x fs-1 d-block mb-2"></i>
            Sin documentos ni carpetas cargados todavía.
        </div>
        <?php else: ?>
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Nombre</th>
                    <th>Vencimiento</th>
                    <th>Estado</th>
                    <th class="d-none d-md-table-cell">Modificado</th>
                    <th class="d-none d-md-table-cell text-end">Tamaño</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documentos as $d): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-file-earmark-text text-primary fs-5"></i>
                            <div>
                                <div class="fw-semibold"><?= esc($d['tipo_descripcion']) ?></div>
                                <?php if (!empty($d['valoresCampos'])): ?>
                                <div class="text-muted" style="font-size:0.75rem">
                                    <?= implode(' · ', array_map(fn($vc) => esc($vc['etiqueta']) . ': ' . esc($vc['valor']), $d['valoresCampos'])) ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><?= $d['fecha_vencimiento'] ? date('d/m/Y', strtotime($d['fecha_vencimiento'])) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= $estadoBadge[$d['estado']] ?? esc($d['estado']) ?></td>
                    <td class="d-none d-md-table-cell text-muted small">—</td>
                    <td class="d-none d-md-table-cell text-end text-muted small">—</td>
                    <td class="text-end text-nowrap">
                        <a href="<?= base_url('documentos-titular/archivos/' . $d['iddocumentacion']) ?>" class="btn btn-sm btn-link text-muted p-0 me-2" title="Archivos adjuntos">
                            <i class="bi bi-paperclip"></i> <?= (int) $d['archivos_count'] ?>
                        </a>
                        <a href="<?= base_url('documentos-titular/renovar/' . $d['iddocumentacion']) ?>" class="btn btn-sm btn-outline-primary" title="Renovar">
                            <i class="bi bi-arrow-repeat"></i>
                        </a>
                        <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                           data-url="<?= base_url('documentos-titular/eliminar/' . $d['iddocumentacion']) ?>"
                           data-mensaje="¿Eliminar este documento (<?= esc($d['tipo_descripcion']) ?>)?">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php foreach ($carpetasRaiz as $c): ?>
                <tr>
                    <td>
                        <a href="<?= base_url('empresas/' . $titular[$colTitular] . '/carpetas/' . $c['id_carpeta']) ?>"
                           class="text-decoration-none text-reset d-flex align-items-center gap-2">
                            <i class="bi bi-folder-fill text-warning fs-5"></i>
                            <span><?= esc($c['nombre']) ?></span>
                        </a>
                    </td>
                    <td class="text-muted">—</td>
                    <td class="text-muted">—</td>
                    <td class="d-none d-md-table-cell text-muted small"><?= $c['created_at'] ? date('d/m/Y', strtotime($c['created_at'])) : '—' ?></td>
                    <td class="d-none d-md-table-cell text-end text-muted small">—</td>
                    <td class="text-end">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-link text-muted p-0" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modalRenombrarRaiz<?= $c['id_carpeta'] ?>">
                                        <i class="bi bi-pencil me-2"></i>Renombrar
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item text-danger btn-eliminar" href="#"
                                       data-url="<?= base_url('carpetas-empresa/eliminar/' . $c['id_carpeta']) ?>"
                                       data-mensaje="¿Eliminar la carpeta &quot;<?= esc($c['nombre']) ?>&quot;? Si tiene subcarpetas o archivos, se borran todos.">
                                        <i class="bi bi-trash me-2"></i>Eliminar
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php foreach ($archivosRaiz as $a):
                    $esImagen = in_array($a['tipo_mime'], ['image/jpeg', 'image/png', 'image/jpg'], true);
                    $icono    = $esImagen ? 'bi-file-image text-info' : 'bi-file-earmark-pdf text-danger';
                    $kb       = round($a['tamanio'] / 1024, 1);
                ?>
                <tr>
                    <td>
                        <a href="<?= base_url('carpetas-empresa/ver-archivo/' . $a['idarchivo']) ?>" target="_blank"
                           class="text-decoration-none text-reset d-flex align-items-center gap-2">
                            <i class="bi <?= $icono ?> fs-5"></i>
                            <span><?= esc($a['nombre_original']) ?></span>
                        </a>
                    </td>
                    <td class="text-muted">—</td>
                    <td class="text-muted">—</td>
                    <td class="d-none d-md-table-cell text-muted small"><?= date('d/m/Y', strtotime($a['created_at'])) ?></td>
                    <td class="d-none d-md-table-cell text-end text-muted small"><?= $kb ?> KB</td>
                    <td class="text-end">
                        <a href="<?= base_url('carpetas-empresa/ver-archivo/' . $a['idarchivo']) ?>" target="_blank" class="btn btn-sm btn-link text-muted p-0 me-2" title="Ver">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="#" class="btn btn-sm btn-link text-danger p-0 btn-eliminar" title="Eliminar"
                           data-url="<?= base_url('carpetas-empresa/eliminar-archivo/' . $a['idarchivo']) ?>"
                           data-mensaje="¿Eliminar archivo?">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php if ($titularTipo === 'empresa'): ?>
<?php foreach ($carpetasRaiz as $c): ?>
<div class="modal fade" id="modalRenombrarRaiz<?= $c['id_carpeta'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= base_url('carpetas-empresa/renombrar/' . $c['id_carpeta']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h6 class="modal-title">Renombrar carpeta</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="text" name="nombre" class="form-control" value="<?= esc($c['nombre']) ?>" maxlength="100" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<div class="modal fade" id="modalNuevaCarpetaRaiz" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= base_url('carpetas-empresa/crear/' . $titular[$colTitular]) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h6 class="modal-title"><i class="bi bi-folder-plus me-2"></i>Nueva carpeta</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-semibold">Nombre</label>
                    <input type="text" name="nombre" class="form-control" maxlength="100" required autofocus>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Crear</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalSubirArchivoRaiz" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= base_url('carpetas-empresa/subir-archivo-raiz/' . $titular[$colTitular]) ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h6 class="modal-title"><i class="bi bi-upload me-2"></i>Subir archivo</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="file" name="archivo" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    <div class="form-text">JPG, PNG o PDF · máx. <?= \App\Controllers\CarpetasEmpresa::MAX_ARCHIVO_MB ?> MB</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Subir</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
