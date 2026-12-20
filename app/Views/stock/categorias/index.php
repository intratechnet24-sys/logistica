<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Categorías de Stock</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Agregar categoría</div>
            <div class="help-item-desc">Las categorías se usan para organizar los productos del stock (ej: Repuestos, Lubricantes, Insumos).</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-tags me-2"></i>Categorías de Stock</span>
        <a href="<?= base_url('stock/categorias/nuevo') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Nueva Categoría
        </a>
    </div>
    <div class="card-body">
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categorias as $c): ?>
                <tr>
                    <td><?= $c['id_categoria'] ?></td>
                    <td class="fw-semibold"><?= esc($c['nombre']) ?></td>
                    <td><?= esc($c['descripcion'] ?? '—') ?></td>
                    <td>
                        <?php if ($c['estado']): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Activa</span>
                        <?php else: ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactiva</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= base_url('stock/categorias/editar/'.$c['id_categoria']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#"
                           class="btn btn-sm btn-outline-danger btn-eliminar"
                           data-url="<?= base_url('stock/categorias/eliminar/'.$c['id_categoria']) ?>"
                           data-mensaje="¿Desactivar la categoría <?= esc($c['nombre']) ?>?" title="Desactivar">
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
