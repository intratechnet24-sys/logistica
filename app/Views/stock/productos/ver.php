<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-box-seam me-2"></i><?= esc($producto['nombre']) ?> <small class="text-muted">(<?= esc($producto['codigo']) ?>)</small></span>
        <a href="<?= base_url('stock/productos') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-8">
                <p class="mb-1"><strong>Categoría:</strong> <?= esc($producto['categoria_nombre'] ?? '—') ?></p>
                <p class="mb-1"><strong>Unidad:</strong> <?= esc($producto['unidad_medida']) ?></p>
                <p class="mb-1"><strong>Precio costo:</strong> $<?= number_format((float)$producto['precio_costo'], 2, ',', '.') ?></p>
                <p class="mb-1"><strong>Precio venta:</strong> $<?= number_format((float)$producto['precio_venta'], 2, ',', '.') ?></p>
                <p class="mb-0"><strong>Stock mínimo:</strong> <?= number_format((float)$producto['stock_minimo'], 2, ',', '.') ?></p>
            </div>
            <?php if (!empty($producto['imagen'])): ?>
            <div class="col-md-4 text-center">
                <img src="<?= base_url('uploads/stock_productos/'.$producto['imagen']) ?>" class="img-fluid rounded" style="max-height:160px">
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-clipboard-data me-2"></i>Stock por almacén</div>
    <div class="card-body">
        <table class="table table-hover w-100">
            <thead class="table-light">
                <tr><th>Almacén</th><th>Cantidad</th></tr>
            </thead>
            <tbody>
                <?php if (empty($stock)): ?>
                <tr><td colspan="2" class="text-center text-muted">Sin stock registrado en ningún almacén.</td></tr>
                <?php endif; ?>
                <?php foreach ($stock as $s): ?>
                <tr>
                    <td><?= esc($s['nombre']) ?> <small class="text-muted">(<?= esc($s['codigo']) ?>)</small></td>
                    <td><?= number_format((float)$s['cantidad'], 2, ',', '.') ?> <?= esc($producto['unidad_medida']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
