<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="mb-3">
    <a href="<?= base_url('stock/compras/aprobaciones') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-check2-circle me-2"></i><?= esc($titulo) ?></div>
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

        <table class="table table-sm mb-4">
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

        <div class="d-flex gap-2 flex-wrap">
            <form action="<?= base_url('stock/compras/aprobaciones/aprobar/' . $solicitud['id_solicitud']) ?>" method="post"
                  onsubmit="return confirm('¿Aprobar esta solicitud?');">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Aprobar</button>
            </form>
            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalRechazar">
                <i class="bi bi-x-lg me-1"></i>Rechazar
            </button>
        </div>
    </div>
</div>

<div class="modal fade" id="modalRechazar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('stock/compras/aprobaciones/rechazar/' . $solicitud['id_solicitud']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h6 class="modal-title"><i class="bi bi-x-circle-fill text-danger me-2"></i>Rechazar solicitud</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-semibold">Motivo del rechazo <span class="text-danger">*</span></label>
                    <textarea name="motivo_rechazo" class="form-control" rows="3" maxlength="255" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-x-lg me-1"></i>Rechazar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
