<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <a href="<?= base_url('clientes') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-person-vcard me-2"></i><?= esc($cliente['razon_social']) ?></div>
    <div class="card-body">
        <dl class="row mb-0 small">
            <dt class="col-sm-2 text-muted">Código</dt>
            <dd class="col-sm-4"><?= esc($cliente['cod_cliente']) ?></dd>
            <dt class="col-sm-2 text-muted">CUIT</dt>
            <dd class="col-sm-4"><?= esc($cliente['cuit']) ?></dd>
        </dl>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span><i class="bi bi-boxes me-2"></i>Compras por artículo — últimos 30 días</span>
        <span class="text-muted small">Desde <?= date('d/m/Y', strtotime($desde)) ?></span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($articulos)): ?>
        <div class="text-muted text-center py-4 small">Este cliente no tiene compras registradas en los últimos 30 días.</div>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Artículo</th>
                    <th>Descripción</th>
                    <th class="text-end">Cantidad</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($articulos as $art): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($art['cod_articu']) ?></td>
                    <td><?php if (!empty($art['descripcion'])): ?><?= esc($art['descripcion']) ?><?php else: ?><span class="text-muted">—</span><?php endif; ?></td>
                    <td class="text-end"><?= rtrim(rtrim(number_format((float)$art['cantidad_total'], 2, ',', '.'), '0'), ',') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
