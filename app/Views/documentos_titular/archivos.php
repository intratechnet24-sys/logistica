<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $titularTipo = $doc['tipo_titular_tipo'] ?? null;
    $colTitular  = match ($titularTipo) {
        'personal'  => 'id_personal',
        'proveedor' => 'id_proveedor',
        default     => 'id_empresa',
    };
    $idTitular   = $doc[$colTitular] ?? null;
    $rutaIndice  = match ($titularTipo) {
        'personal'  => 'personal',
        'proveedor' => 'proveedores',
        default     => 'empresas',
    };
    $rutaVolver  = $titularTipo && $idTitular
        ? base_url($rutaIndice . '/' . $idTitular . '/documentos')
        : base_url('personal');
?>

<div class="mb-3">
    <a href="<?= $rutaVolver ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
</div>

<!-- Header del documento -->
<div class="card mb-4">
    <div class="card-body py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="badge bg-light text-dark border me-2"><?= esc($doc['tipo_codigo']) ?></span>
                <span class="fw-bold"><?= esc($doc['tipo_descripcion']) ?></span>
            </div>
            <?php
            $badgeMap = ['vigente'=>'success','por_vencer'=>'warning','vencido'=>'danger','deshabilitado'=>'secondary'];
            $labelMap = ['vigente'=>'Vigente','por_vencer'=>'Por vencer','vencido'=>'Vencido','deshabilitado'=>'Deshabilitado'];
            $bc = $badgeMap[$doc['estado']] ?? 'secondary';
            $bl = $labelMap[$doc['estado']] ?? ucfirst($doc['estado']);
            ?>
            <span class="badge bg-<?= $bc ?>"><?= $bl ?></span>
        </div>
        <?php if ($doc['fecha_vencimiento']): ?>
        <div class="mt-1 text-muted" style="font-size:0.8rem">
            <i class="bi bi-calendar3 me-1"></i>Vence: <?= date('d/m/Y', strtotime($doc['fecha_vencimiento'])) ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($valoresCampos)): ?>
        <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-3" style="font-size:0.82rem">
            <?php foreach ($valoresCampos as $vc): ?>
            <div><span class="text-muted"><?= esc($vc['etiqueta']) ?>:</span> <strong><?= esc($vc['valor']) ?></strong></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">

    <!-- Subir archivo -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-upload me-2"></i>Subir archivo</div>
            <div class="card-body">
                <?php $total = count($archivos); ?>
                <?php if ($total >= $max): ?>
                <div class="alert alert-warning py-2 mb-0" style="font-size:0.85rem">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Límite de <?= $max ?> archivos alcanzado.
                </div>
                <?php else: ?>
                <form action="<?= base_url('documentos-titular/subir-archivo/' . $doc['iddocumentacion']) ?>"
                      method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Archivo</label>
                        <input type="file" name="archivo" class="form-control"
                               accept=".jpg,.jpeg,.png,.pdf" required>
                        <div class="form-text">JPG, PNG o PDF · máx. 10 MB</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-upload me-1"></i>Subir
                    </button>
                </form>
                <div class="mt-2 text-muted" style="font-size:0.78rem">
                    <?= $total ?> de <?= $max ?> archivos utilizados.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Listado de archivos -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-files me-2"></i>Archivos adjuntos
                <span class="badge bg-secondary ms-2"><?= $total ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($archivos)): ?>
                <div class="text-center text-muted py-4">
                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>Sin archivos adjuntos.
                </div>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($archivos as $a): ?>
                    <?php
                        $esImagen = in_array($a['tipo_mime'], ['image/jpeg','image/png','image/jpg'], true);
                        $icono    = $esImagen ? 'bi-file-image text-info' : 'bi-file-earmark-pdf text-danger';
                        $kb       = round($a['tamanio'] / 1024, 1);
                    ?>
                    <li class="list-group-item d-flex align-items-center gap-3 py-2">
                        <i class="bi <?= $icono ?> fs-4"></i>
                        <div class="flex-grow-1 overflow-hidden">
                            <div class="fw-semibold text-truncate" style="font-size:0.88rem">
                                <?= esc($a['nombre_original']) ?>
                            </div>
                            <small class="text-muted"><?= $kb ?> KB
                                · <?= date('d/m/Y', strtotime($a['created_at'])) ?>
                            </small>
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">
                            <a href="<?= base_url('documentos-titular/ver-archivo/' . $a['idarchivo']) ?>"
                               target="_blank" class="btn btn-sm btn-outline-primary" title="Ver">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="#"
                               class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                               data-url="<?= base_url('documentos-titular/eliminar-archivo/' . $a['idarchivo']) ?>"
                               data-mensaje="¿Eliminar archivo?">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?= $this->endSection() ?>
