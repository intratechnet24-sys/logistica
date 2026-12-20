<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="mb-3">
    <a href="<?= base_url('novedades') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
</div>

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-calendar-event me-2"></i><?= esc($novedad['apellido'] . ', ' . $novedad['nombre']) ?> — <?= esc($novedad['tipo_descripcion']) ?></span>
        <?php if ($esAdmin): ?>
        <div class="d-flex gap-2">
            <a href="<?= base_url('novedades/editar/' . $novedad['id_novedad']) ?>" class="btn btn-sm btn-outline-warning">
                <i class="bi bi-pencil me-1"></i>Editar
            </a>
            <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar"
               data-url="<?= base_url('novedades/eliminar/' . $novedad['id_novedad']) ?>"
               data-mensaje="¿Eliminar esta novedad?">
                <i class="bi bi-trash me-1"></i>Eliminar
            </a>
        </div>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-4"><div class="text-muted small">Desde</div><div><?= date('d/m/Y', strtotime($novedad['fecha_desde'])) ?></div></div>
            <div class="col-md-4"><div class="text-muted small">Hasta</div><div><?= date('d/m/Y', strtotime($novedad['fecha_hasta'])) ?></div></div>
            <div class="col-md-4"><div class="text-muted small">Tipo</div><div><?= esc($novedad['tipo_codigo']) ?> — <?= esc($novedad['tipo_descripcion']) ?></div></div>
        </div>
        <div class="mb-0">
            <div class="text-muted small">Observaciones</div>
            <div><?= $novedad['observaciones'] ? nl2br(esc($novedad['observaciones'])) : '<span class="text-muted">—</span>' ?></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-paperclip me-2"></i>Archivos adjuntos</div>
    <div class="card-body">
        <?php if (!empty($archivos)): ?>
        <ul class="list-group mb-3">
            <?php foreach ($archivos as $a): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <a href="<?= base_url('novedades/ver-archivo/' . $a['idarchivo']) ?>" target="_blank"><?= esc($a['nombre_original']) ?></a>
                <?php if ($esAdmin): ?>
                <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar"
                   data-url="<?= base_url('novedades/eliminar-archivo/' . $a['idarchivo']) ?>"
                   data-mensaje="¿Eliminar este archivo?"><i class="bi bi-trash"></i></a>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="text-muted small mb-3">Sin archivos adjuntos.</p>
        <?php endif; ?>
        <?php if ($esAdmin): ?>
        <form action="<?= base_url('novedades/subir-archivo/' . $novedad['id_novedad']) ?>" method="post" enctype="multipart/form-data" class="d-flex gap-2">
            <?= csrf_field() ?>
            <input type="file" name="archivo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required>
            <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-upload me-1"></i>Subir</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
