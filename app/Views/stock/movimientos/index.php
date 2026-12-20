<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $iconos = ['entrada' => 'box-arrow-in-down', 'salida' => 'box-arrow-up', 'transferencia' => 'arrow-left-right'];
    $badgesEstado = [
        'borrador'   => 'secondary',
        'confirmado' => 'success',
        'anulado'    => 'danger',
    ];
    $ayudaAccion = [
        'entrada'       => 'suma stock al almacén de destino',
        'salida'        => 'resta stock del almacén de origen',
        'transferencia' => 'resta stock del origen y lo suma al destino',
    ][$tipo];
?>

<div id="pageHelpTitle" class="d-none"><?= esc($titulo) ?></div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Nuevo <?= strtolower(esc($titulo)) ?></div>
            <div class="help-item-desc">Se crea como <strong>borrador</strong> y todavía no modifica el stock. Elegí el/los almacén(es), cargá los productos y las cantidades, y guardá.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-check-lg"></i></div>
        <div>
            <div class="help-item-title">Confirmar</div>
            <div class="help-item-desc">Al confirmar un borrador, el movimiento <?= $ayudaAccion ?>. Si no hay stock suficiente, la confirmación se rechaza.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-x-lg"></i></div>
        <div>
            <div class="help-item-title">Anular</div>
            <div class="help-item-desc">Anular un movimiento ya confirmado revierte el stock que había movido. Un borrador se puede anular sin ningún efecto sobre el stock.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-eye"></i></div>
        <div>
            <div class="help-item-title">Ver detalle</div>
            <div class="help-item-desc">Muestra los productos y cantidades cargados en ese movimiento.</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-<?= $iconos[$tipo] ?> me-2"></i><?= esc($titulo) ?></span>
        <a href="<?= base_url('stock/'.$tipo.'s') ?>/nuevo" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Nuevo
        </a>
    </div>
    <div class="card-body">
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>Número</th>
                    <th>Fecha</th>
                    <?php if ($tipo === 'entrada'): ?>
                        <th>Destino</th>
                        <th>Proveedor</th>
                    <?php elseif ($tipo === 'salida'): ?>
                        <th>Origen</th>
                        <th>Cliente</th>
                    <?php else: ?>
                        <th>Origen</th>
                        <th>Destino</th>
                    <?php endif; ?>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($movimientos as $m): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($m['numero']) ?></td>
                    <td><?= date('d/m/Y', strtotime($m['fecha'])) ?></td>
                    <?php if ($tipo === 'entrada'): ?>
                        <td><?= esc($m['almacen_destino_nombre'] ?? '—') ?></td>
                        <td><?= esc($m['proveedor_nombre'] ?? '—') ?></td>
                    <?php elseif ($tipo === 'salida'): ?>
                        <td><?= esc($m['almacen_origen_nombre'] ?? '—') ?></td>
                        <td><?= esc($m['cliente_referencia'] ?? '—') ?></td>
                    <?php else: ?>
                        <td><?= esc($m['almacen_origen_nombre'] ?? '—') ?></td>
                        <td><?= esc($m['almacen_destino_nombre'] ?? '—') ?></td>
                    <?php endif; ?>
                    <td>
                        <span class="badge bg-<?= $badgesEstado[$m['estado']] ?> bg-opacity-10 text-<?= $badgesEstado[$m['estado']] ?> border border-<?= $badgesEstado[$m['estado']] ?>">
                            <?= ucfirst($m['estado']) ?>
                        </span>
                    </td>
                    <td>
                        <a href="<?= base_url('stock/'.$tipo.'s/ver/'.$m['id_movimiento']) ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                            <i class="bi bi-eye"></i>
                        </a>
                        <?php if ($m['estado'] === 'borrador'): ?>
                        <form action="<?= base_url('stock/'.$tipo.'s/confirmar/'.$m['id_movimiento']) ?>" method="post" class="d-inline"
                              onsubmit="return confirm('¿Confirmar este movimiento? Esto va a actualizar el stock.')">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-success" title="Confirmar"><i class="bi bi-check-lg"></i></button>
                        </form>
                        <?php endif; ?>
                        <?php if ($m['estado'] !== 'anulado'): ?>
                        <form action="<?= base_url('stock/'.$tipo.'s/anular/'.$m['id_movimiento']) ?>" method="post" class="d-inline"
                              onsubmit="return confirm('¿Anular este movimiento?')">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Anular"><i class="bi bi-x-lg"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
