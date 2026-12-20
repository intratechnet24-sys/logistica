<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Productos</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Agregar producto</div>
            <div class="help-item-desc">Cada producto puede tener stock en varios almacenes. El stock se carga con movimientos de Entrada, Salida o Transferencia, o con un Ajuste manual desde Inventario.</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-box-seam me-2"></i>Productos</span>
        <a href="<?= base_url('stock/productos/nuevo') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Nuevo Producto
        </a>
    </div>
    <div class="card-body">
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Unidad</th>
                    <th>Precio venta</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $p): ?>
                <tr>
                    <td><?= esc($p['codigo']) ?></td>
                    <td class="fw-semibold"><?= esc($p['nombre']) ?></td>
                    <td><?= esc($p['categoria_nombre'] ?? '—') ?></td>
                    <td><?= esc($p['unidad_medida']) ?></td>
                    <td>$<?= number_format((float)$p['precio_venta'], 2, ',', '.') ?></td>
                    <td>
                        <?php if ($p['estado']): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= base_url('stock/productos/ver/'.$p['id_producto']) ?>" class="btn btn-sm btn-outline-primary" title="Ver stock">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="<?= base_url('stock/productos/editar/'.$p['id_producto']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#"
                           class="btn btn-sm btn-outline-danger btn-eliminar"
                           data-url="<?= base_url('stock/productos/eliminar/'.$p['id_producto']) ?>"
                           data-mensaje="¿Desactivar el producto <?= esc($p['nombre']) ?>?" title="Desactivar">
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
