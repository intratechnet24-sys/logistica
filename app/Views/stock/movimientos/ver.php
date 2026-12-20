<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $badgesEstado = ['borrador' => 'secondary', 'confirmado' => 'success', 'anulado' => 'danger'];
?>

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-box-seam me-2"></i><?= esc($titulo) ?> — <?= esc($mov['numero']) ?></span>
        <a href="<?= base_url('stock/' . $tipo . 's') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-8">
                <p class="mb-1"><strong>Fecha:</strong> <?= date('d/m/Y', strtotime($mov['fecha'])) ?></p>
                <?php if ($tipo === 'entrada'): ?>
                    <p class="mb-1"><strong>Destino:</strong> <?= esc($mov['almacen_destino_nombre'] ?? '—') ?></p>
                    <p class="mb-1"><strong>Proveedor:</strong> <?= esc($mov['proveedor_nombre'] ?? '—') ?></p>
                    <?php if (!empty($mov['id_orden_compra'])): ?>
                    <p class="mb-1"><strong>OC:</strong> <a href="<?= base_url('stock/compras/oc/ver/' . $mov['id_orden_compra']) ?>"><?= esc($mov['oc_numero']) ?></a> — Remito <?= esc($mov['nro_remito']) ?></p>
                    <?php endif; ?>
                <?php elseif ($tipo === 'salida'): ?>
                    <p class="mb-1"><strong>Origen:</strong> <?= esc($mov['almacen_origen_nombre'] ?? '—') ?></p>
                    <p class="mb-1"><strong>Cliente:</strong> <?= esc($mov['cliente_referencia'] ?? '—') ?></p>
                    <?php
                        $destino = $mov['personal_nombre'] ?? null
                            ? trim($mov['personal_nombre'] . ' ' . $mov['personal_apellido']) . ' (persona)'
                            : ($mov['equipo_codigo'] ?? null
                                ? $mov['equipo_codigo'] . ' — ' . $mov['equipo_dominio'] . ' (vehículo)'
                                : ($mov['centro_costo_nombre'] ?? null ? $mov['centro_costo_nombre'] . ' (centro de costo)' : null));
                    ?>
                    <?php if ($destino): ?>
                    <p class="mb-1"><strong>Destinatario:</strong> <?= esc($destino) ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="mb-1"><strong>Origen:</strong> <?= esc($mov['almacen_origen_nombre'] ?? '—') ?></p>
                    <p class="mb-1"><strong>Destino:</strong> <?= esc($mov['almacen_destino_nombre'] ?? '—') ?></p>
                <?php endif; ?>
                <?php if (!empty($mov['referencia_externa'])): ?>
                <p class="mb-1"><strong>Referencia externa:</strong> <?= esc($mov['referencia_externa']) ?></p>
                <?php endif; ?>
                <?php if (!empty($mov['observaciones'])): ?>
                <p class="mb-1"><strong>Observaciones:</strong> <?= esc($mov['observaciones']) ?></p>
                <?php endif; ?>
                <p class="mb-0"><strong>Creado por:</strong> <?= esc(trim(($mov['usuario_nombre'] ?? '') . ' ' . ($mov['usuario_apellido'] ?? ''))) ?: '—' ?></p>
            </div>
            <div class="col-md-4 text-md-end">
                <span class="badge bg-<?= $badgesEstado[$mov['estado']] ?> bg-opacity-10 text-<?= $badgesEstado[$mov['estado']] ?> border border-<?= $badgesEstado[$mov['estado']] ?> fs-6">
                    <?= ucfirst($mov['estado']) ?>
                </span>
                <div class="mt-3">
                    <?php if ($mov['estado'] === 'borrador'): ?>
                    <form action="<?= base_url('stock/' . $tipo . 's/confirmar/' . $mov['id_movimiento']) ?>" method="post" class="d-inline"
                          onsubmit="return confirm('¿Confirmar este movimiento? Esto va a actualizar el stock.')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Confirmar</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($mov['estado'] !== 'anulado'): ?>
                    <form action="<?= base_url('stock/' . $tipo . 's/anular/' . $mov['id_movimiento']) ?>" method="post" class="d-inline"
                          onsubmit="return confirm('¿Anular este movimiento?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Anular</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-list-ul me-2"></i>Productos</div>
    <div class="card-body">
        <table class="table table-hover w-100">
            <thead class="table-light">
                <tr><th>Código</th><th>Producto</th><th>Cantidad</th></tr>
            </thead>
            <tbody>
                <?php foreach ($mov['detalles'] as $d): ?>
                <tr>
                    <?php if ($d['id_producto']): ?>
                    <td><?= esc($d['codigo']) ?></td>
                    <td><?= esc($d['producto_nombre']) ?></td>
                    <?php else: ?>
                    <td><span class="text-muted">—</span></td>
                    <td><?= esc($d['oc_item_descripcion'] ?? '') ?> <span class="badge bg-light text-dark border">sin artículo — no mueve stock</span></td>
                    <?php endif; ?>
                    <td><?= number_format((float)$d['cantidad'], 2, ',', '.') ?> <?= esc($d['unidad_medida']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($tipo !== 'transferencia'): ?>
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-paperclip me-2"></i>Archivos adjuntos</div>
    <div class="card-body">
        <?php if (!empty($mov['archivos'])): ?>
        <ul class="list-group mb-3">
            <?php foreach ($mov['archivos'] as $a): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <a href="<?= base_url('stock/' . $tipo . 's/ver-archivo/' . $a['idarchivo']) ?>" target="_blank"><?= esc($a['nombre_original']) ?></a>
                <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar"
                   data-url="<?= base_url('stock/' . $tipo . 's/eliminar-archivo/' . $a['idarchivo']) ?>"
                   data-mensaje="¿Eliminar este archivo?"><i class="bi bi-trash"></i></a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p class="text-muted small mb-3">Sin archivos adjuntos.</p>
        <?php endif; ?>
        <form action="<?= base_url('stock/' . $tipo . 's/subir-archivo/' . $mov['id_movimiento']) ?>" method="post" enctype="multipart/form-data" class="d-flex gap-2">
            <?= csrf_field() ?>
            <input type="file" name="archivo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" required>
            <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-upload me-1"></i>Subir</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
