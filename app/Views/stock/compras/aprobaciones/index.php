<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Bandeja de Aprobación</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-check2-circle"></i></div>
        <div>
            <div class="help-item-title">Aprobar o rechazar</div>
            <div class="help-item-desc">Entrá al detalle de cada solicitud pendiente para aprobarla o rechazarla (el rechazo pide un motivo).</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-check2-circle me-2"></i>Bandeja de Aprobación</div>
    <div class="card-body">
        <?php if (empty($solicitudes)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            No hay solicitudes pendientes de aprobación.
        </div>
        <?php else: ?>
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <th>Solicitante</th>
                    <th>Centro de costo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($solicitudes as $s): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($s['numero']) ?></td>
                    <td><?= date('d/m/Y', strtotime($s['fecha'])) ?></td>
                    <td><?= esc(trim(($s['solicitante_nombre'] ?? '') . ' ' . ($s['solicitante_apellido'] ?? ''))) ?: '<span class="text-muted">—</span>' ?></td>
                    <td><?= esc($s['centro_costo_nombre'] ?? '—') ?></td>
                    <td>
                        <a href="<?= base_url('stock/compras/aprobaciones/ver/'.$s['id_solicitud']) ?>" class="btn btn-sm btn-outline-primary" title="Revisar">
                            <i class="bi bi-eye"></i> Revisar
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
