<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="mb-3">
    <a href="<?= base_url('stock/compras/solicitudes/ver/' . $solicitud['id_solicitud']) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver a la solicitud
    </a>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-bar-chart-steps me-2"></i><?= esc($titulo) ?></div>
    <div class="card-body">

        <?php if (!empty($cotizaciones)): ?>
        <div class="table-responsive mb-4">
            <table class="table table-sm align-middle">
                <thead class="table-light">
                    <tr><th>Proveedor</th><th>Fecha</th><th>Plazo (días)</th><th>Calidad / Obs.</th><th class="text-end">Total</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($cotizaciones as $c): ?>
                    <?php $total = array_sum(array_map(fn($it) => $it['cantidad'] * $it['precio_unitario'], $c['items'])); ?>
                    <tr class="<?= $c['elegida'] ? 'table-success' : '' ?>">
                        <td class="fw-semibold"><?= esc($c['proveedor_nombre']) ?> <?= $c['elegida'] ? '<span class="badge bg-success">Elegida</span>' : '' ?></td>
                        <td><?= date('d/m/Y', strtotime($c['fecha'])) ?></td>
                        <td><?= esc($c['plazo_entrega_dias'] ?? '—') ?></td>
                        <td><?= esc($c['observaciones_calidad'] ?? '—') ?></td>
                        <td class="text-end">$<?= number_format($total, 2, ',', '.') ?></td>
                        <td class="text-end">
                            <?php if (!$c['elegida']): ?>
                            <form action="<?= base_url('stock/compras/comparativo/elegir/' . $c['id_cotizacion']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-success">Elegir</button>
                            </form>
                            <?php endif; ?>
                            <a href="<?= base_url('stock/compras/oc/nuevo/' . $solicitud['id_solicitud']) ?>" class="btn btn-sm btn-primary">
                                <i class="bi bi-cart-plus"></i> Emitir OC
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="alert alert-info py-2" style="font-size:.85rem">
            Todavía no hay cotizaciones cargadas. El comparativo es opcional — también podés
            <a href="<?= base_url('stock/compras/oc/nuevo/' . $solicitud['id_solicitud']) ?>">emitir la OC directo</a>, completando el precio a mano.
        </div>
        <?php endif; ?>

        <hr>
        <h6 class="mb-3">Agregar cotización</h6>
        <form action="<?= base_url('stock/compras/comparativo/guardar/' . $solicitud['id_solicitud']) ?>" method="post">
            <?= csrf_field() ?>
            <div class="row">
                <div class="col-md-5 mb-3">
                    <label class="form-label fw-semibold">Proveedor <span class="text-danger">*</span></label>
                    <select name="id_proveedor" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($proveedores as $p): ?>
                        <option value="<?= $p['id_proveedor'] ?>"><?= esc($p['razon_social']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Fecha</label>
                    <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Plazo de entrega (días)</label>
                    <input type="number" name="plazo_entrega_dias" class="form-control" min="0">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Observaciones de calidad</label>
                <textarea name="observaciones_calidad" class="form-control" rows="2"></textarea>
            </div>

            <table class="table table-sm">
                <thead class="table-light"><tr><th>Ítem</th><th style="width:160px">Precio unitario</th></tr></thead>
                <tbody>
                    <?php foreach ($solicitud['items'] as $it): ?>
                    <tr>
                        <td><?= $it['id_producto'] ? esc($it['codigo'] . ' — ' . $it['producto_nombre']) : esc($it['descripcion']) ?> <span class="text-muted">(cant. <?= rtrim(rtrim(number_format((float) $it['cantidad'], 4, '.', ''), '0'), '.') ?>)</span></td>
                        <td><input type="number" name="precio[<?= $it['id_solicitud_item'] ?>]" class="form-control form-control-sm" min="0" step="0.01"></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar cotización</button>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
