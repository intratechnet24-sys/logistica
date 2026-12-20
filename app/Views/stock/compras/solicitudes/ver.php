<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $estadoBadge = [
        'borrador'   => '<span class="badge bg-secondary">Borrador</span>',
        'pendiente'  => '<span class="badge bg-warning text-dark">Pendiente</span>',
        'aprobada'   => '<span class="badge bg-success">Aprobada</span>',
        'rechazada'  => '<span class="badge bg-danger">Rechazada</span>',
        'en_compra'  => '<span class="badge bg-info text-dark">En compra</span>',
        'cumplida'   => '<span class="badge bg-dark">Cumplida</span>',
    ];
    $puedeGestionar = $esDuenoOAdmin && $solicitud['estado'] === 'borrador';
?>

<div class="mb-3">
    <a href="<?= base_url('stock/compras/solicitudes') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
</div>

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-cart-check me-2"></i><?= esc($titulo) ?> <?= $estadoBadge[$solicitud['estado']] ?? '' ?></span>
        <?php if ($puedeGestionar): ?>
        <div class="d-flex gap-2">
            <a href="<?= base_url('stock/compras/solicitudes/editar/' . $solicitud['id_solicitud']) ?>" class="btn btn-sm btn-outline-warning">
                <i class="bi bi-pencil me-1"></i>Editar
            </a>
            <form action="<?= base_url('stock/compras/solicitudes/enviar/' . $solicitud['id_solicitud']) ?>" method="post"
                  onsubmit="return confirm('¿Enviar esta solicitud a aprobación? No se va a poder editar mientras esté pendiente.');">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-send me-1"></i>Enviar a aprobación</button>
            </form>
            <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar"
               data-url="<?= base_url('stock/compras/solicitudes/eliminar/' . $solicitud['id_solicitud']) ?>"
               data-mensaje="¿Eliminar esta solicitud?">
                <i class="bi bi-trash me-1"></i>Eliminar
            </a>
        </div>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-3"><div class="text-muted small">Fecha</div><div><?= date('d/m/Y', strtotime($solicitud['fecha'])) ?></div></div>
            <div class="col-md-4"><div class="text-muted small">Solicitante</div><div><?= esc(trim(($solicitud['solicitante_nombre'] ?? '') . ' ' . ($solicitud['solicitante_apellido'] ?? ''))) ?: '—' ?></div></div>
            <div class="col-md-5"><div class="text-muted small">Centro de costo</div><div><?= esc($solicitud['centro_costo_nombre'] ?? '—') ?></div></div>
        </div>
        <div class="mb-3">
            <div class="text-muted small">Motivo</div>
            <div><?= nl2br(esc($solicitud['motivo'])) ?></div>
        </div>

        <?php if ($solicitud['estado'] === 'rechazada' && !empty($solicitud['motivo_rechazo'])): ?>
        <div class="alert alert-danger py-2" style="font-size:.85rem">
            <i class="bi bi-x-circle me-1"></i>Rechazada por <?= esc(trim(($solicitud['aprobador_nombre'] ?? '') . ' ' . ($solicitud['aprobador_apellido'] ?? ''))) ?>: <?= esc($solicitud['motivo_rechazo']) ?>
        </div>
        <?php elseif ($solicitud['estado'] === 'aprobada'): ?>
        <div class="alert alert-success py-2 d-flex justify-content-between align-items-center flex-wrap gap-2" style="font-size:.85rem">
            <span><i class="bi bi-check-circle me-1"></i>Aprobada por <?= esc(trim(($solicitud['aprobador_nombre'] ?? '') . ' ' . ($solicitud['aprobador_apellido'] ?? ''))) ?> el <?= date('d/m/Y H:i', strtotime($solicitud['fecha_aprobacion'])) ?></span>
            <span class="d-flex gap-2">
                <a href="<?= base_url('stock/compras/comparativo/' . $solicitud['id_solicitud']) ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-bar-chart-steps me-1"></i>Comparativo
                </a>
                <a href="<?= base_url('stock/compras/oc/nuevo/' . $solicitud['id_solicitud']) ?>" class="btn btn-sm btn-primary">
                    <i class="bi bi-cart-plus me-1"></i>Emitir OC
                </a>
            </span>
        </div>
        <?php endif; ?>

        <table class="table table-sm mb-0">
            <thead class="table-light">
                <tr><th>Ítem</th><th style="width:120px">Cantidad</th><th style="width:120px">Unidad</th></tr>
            </thead>
            <tbody>
                <?php foreach ($solicitud['items'] as $it): ?>
                <tr>
                    <td><?= $it['id_producto'] ? esc($it['codigo'] . ' — ' . $it['producto_nombre']) : esc($it['descripcion']) ?></td>
                    <td><?= rtrim(rtrim(number_format((float) $it['cantidad'], 4, '.', ''), '0'), '.') ?></td>
                    <td><?= esc($it['unidad'] ?: ($it['unidad_medida'] ?? '')) ?: '<span class="text-muted">—</span>' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
