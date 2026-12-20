<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Setup de Apropiación</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-percent"></i></div>
        <div>
            <div class="help-item-title">Para qué sirve</div>
            <div class="help-item-desc">Define a qué centro(s) de costo se apropia automáticamente un producto (o toda una categoría) al emitir una Orden de Compra. Si no hay setup, se propone el centro de costo de la solicitud al 100%.</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-percent me-2"></i>Setup de Apropiación</span>
        <a href="<?= base_url('stock/apropiacion-setup/nuevo') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Nuevo Setup
        </a>
    </div>
    <div class="card-body">
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>Tipo</th>
                    <th>Categoría / Producto</th>
                    <th>Centro de costo</th>
                    <th>%</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($filas as $f): ?>
                <tr>
                    <td><?= $f['id_producto'] ? 'Producto' : 'Categoría' ?></td>
                    <td><?= esc($f['id_producto'] ? ($f['codigo'] . ' — ' . $f['producto_nombre']) : $f['categoria_nombre']) ?></td>
                    <td><?= esc($f['centro_costo_nombre'] ?? '—') ?></td>
                    <td><?= esc($f['porcentaje']) ?>%</td>
                    <td>
                        <a href="#"
                           class="btn btn-sm btn-outline-danger btn-eliminar"
                           data-url="<?= base_url('stock/apropiacion-setup/eliminar/'.$f['id_setup']) ?>"
                           data-mensaje="¿Eliminar este setup de apropiación?" title="Eliminar">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
