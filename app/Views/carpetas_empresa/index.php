<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Carpetas de Empresa</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-folder"></i></div>
        <div>
            <div class="help-item-title">Qué es esto</div>
            <div class="help-item-desc">Estructura de carpetas libre (hasta 3 niveles) para subir y organizar archivos PDF/imagen de la empresa. Es independiente de la Documentación con vencimientos.</div>
        </div>
    </div>
</div>

<div class="mb-3">
    <a href="<?= base_url('empresas/' . $empresa['id_empresa'] . '/documentos') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver a Documentación
    </a>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="<?= base_url('empresas/' . $empresa['id_empresa'] . '/carpetas') ?>">
                        <i class="bi bi-building me-1"></i><?= esc($empresa['razon_social']) ?>
                    </a>
                </li>
                <?php foreach ($ruta as $r): ?>
                <li class="breadcrumb-item <?= $r['id_carpeta'] == ($carpetaActual['id_carpeta'] ?? null) ? 'active' : '' ?>">
                    <?php if ($r['id_carpeta'] == ($carpetaActual['id_carpeta'] ?? null)): ?>
                        <?= esc($r['nombre']) ?>
                    <?php else: ?>
                        <a href="<?= base_url('empresas/' . $empresa['id_empresa'] . '/carpetas/' . $r['id_carpeta']) ?>"><?= esc($r['nombre']) ?></a>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ol>
        </nav>
        <div class="d-flex gap-2">
            <?php if ($puedeCrearSub): ?>
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevaCarpeta">
                <i class="bi bi-folder-plus me-1"></i>Nueva carpeta
            </button>
            <?php endif; ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalSubirArchivo">
                <i class="bi bi-upload me-1"></i>Subir archivo
            </button>
        </div>
    </div>
    <div class="card-body p-0">

        <?php if (empty($carpetas) && empty($archivos)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            Todavía no hay nada acá. Creá una carpeta o subí un archivo.
        </div>
        <?php else: ?>
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Nombre</th>
                    <th class="d-none d-md-table-cell">Modificado</th>
                    <th class="d-none d-md-table-cell text-end">Tamaño</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($carpetas as $c): ?>
                <tr>
                    <td>
                        <a href="<?= base_url('empresas/' . $empresa['id_empresa'] . '/carpetas/' . $c['id_carpeta']) ?>"
                           class="text-decoration-none text-reset d-flex align-items-center gap-2">
                            <i class="bi bi-folder-fill text-warning fs-5"></i>
                            <span><?= esc($c['nombre']) ?></span>
                        </a>
                    </td>
                    <td class="d-none d-md-table-cell text-muted small"><?= $c['created_at'] ? date('d/m/Y', strtotime($c['created_at'])) : '—' ?></td>
                    <td class="d-none d-md-table-cell text-end text-muted small">—</td>
                    <td class="text-end">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-link text-muted p-0" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#modalRenombrar<?= $c['id_carpeta'] ?>">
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

                <?php foreach ($archivos as $a):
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

<?php foreach ($carpetas as $c): ?>
<!-- Modal renombrar -->
<div class="modal fade" id="modalRenombrar<?= $c['id_carpeta'] ?>" tabindex="-1">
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

<!-- Modal nueva carpeta -->
<div class="modal fade" id="modalNuevaCarpeta" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= base_url('carpetas-empresa/crear/' . $empresa['id_empresa']) ?>" method="post">
                <?= csrf_field() ?>
                <?php if ($carpetaActual): ?><input type="hidden" name="id_carpeta_padre" value="<?= $carpetaActual['id_carpeta'] ?>"><?php endif; ?>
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

<!-- Modal subir archivo -->
<?php
    $urlSubida = $carpetaActual
        ? base_url('carpetas-empresa/subir-archivo/' . $carpetaActual['id_carpeta'])
        : base_url('carpetas-empresa/subir-archivo-raiz/' . $empresa['id_empresa']);
?>
<div class="modal fade" id="modalSubirArchivo" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= $urlSubida ?>" method="post" enctype="multipart/form-data">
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

<?= $this->endSection() ?>
