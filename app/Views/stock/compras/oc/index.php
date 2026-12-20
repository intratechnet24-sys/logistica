<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $estadoBadge = [
        'emitida'          => '<span class="badge bg-secondary">Emitida</span>',
        'enviada'          => '<span class="badge bg-info text-dark">Enviada</span>',
        'recibida_parcial' => '<span class="badge bg-warning text-dark">Recibida parcial</span>',
        'recibida_total'   => '<span class="badge bg-success">Recibida total</span>',
        'anulada'          => '<span class="badge bg-danger">Anulada</span>',
    ];
?>

<div class="card">
    <div class="card-header"><i class="bi bi-cart-check me-2"></i>Órdenes de Compra</div>
    <div class="card-body">
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <th>Proveedor</th>
                    <th>Centro de costo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ordenes as $o): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($o['numero']) ?></td>
                    <td><?= date('d/m/Y', strtotime($o['fecha'])) ?></td>
                    <td><?= esc($o['proveedor_nombre'] ?? '—') ?></td>
                    <td><?= esc($o['centro_costo_nombre'] ?? '—') ?></td>
                    <td><?= $estadoBadge[$o['estado']] ?? esc($o['estado']) ?></td>
                    <td>
                        <a href="<?= base_url('stock/compras/oc/ver/'.$o['id_orden_compra']) ?>" class="btn btn-sm btn-outline-primary" title="Ver">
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
