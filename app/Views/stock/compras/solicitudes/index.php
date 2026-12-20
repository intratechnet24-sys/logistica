<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Solicitudes de Pedido</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Nueva solicitud</div>
            <div class="help-item-desc">Se guarda como borrador. Agregá los ítems (de catálogo o descripción libre) y un centro de costo, y después enviala a aprobación desde el detalle.</div>
        </div>
    </div>
</div>

<?php
    $estadoBadge = [
        'borrador'   => '<span class="badge bg-secondary">Borrador</span>',
        'pendiente'  => '<span class="badge bg-warning text-dark">Pendiente</span>',
        'aprobada'   => '<span class="badge bg-success">Aprobada</span>',
        'rechazada'  => '<span class="badge bg-danger">Rechazada</span>',
        'en_compra'  => '<span class="badge bg-info text-dark">En compra</span>',
        'cumplida'   => '<span class="badge bg-dark">Cumplida</span>',
    ];
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-cart-check me-2"></i>Solicitudes de Pedido</span>
        <a href="<?= base_url('stock/compras/solicitudes/nuevo') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Nueva Solicitud
        </a>
    </div>
    <div class="card-body">
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <th>Solicitante</th>
                    <th>Centro de costo</th>
                    <th>Estado</th>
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
                    <td><?= $estadoBadge[$s['estado']] ?? esc($s['estado']) ?></td>
                    <td>
                        <a href="<?= base_url('stock/compras/solicitudes/ver/'.$s['id_solicitud']) ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
