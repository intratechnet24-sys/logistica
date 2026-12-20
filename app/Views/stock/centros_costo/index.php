<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Centros de Costo</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Agregar centro de costo</div>
            <div class="help-item-desc">Mismo código y tipo de auxiliar que en Tango. Un auxiliar puede tener subauxiliares debajo (máximo 2 niveles).</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-diagram-2 me-2"></i>Centros de Costo</span>
        <a href="<?= base_url('stock/centros-costo/nuevo') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Nuevo Centro de Costo
        </a>
    </div>
    <div class="card-body">
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Tipo auxiliar</th>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Padre</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($centros as $c): ?>
                <tr>
                    <td><?= $c['id_centro_costo'] ?></td>
                    <td><?= esc($c['tipo_auxiliar']) ?></td>
                    <td class="fw-semibold"><?= esc($c['codigo']) ?></td>
                    <td><?= esc($c['nombre']) ?></td>
                    <td><?= $c['padre_nombre'] ? esc($c['padre_nombre']) : '<span class="text-muted">— (auxiliar)</span>' ?></td>
                    <td>
                        <?php if ($c['activo']): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= base_url('stock/centros-costo/editar/'.$c['id_centro_costo']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#"
                           class="btn btn-sm btn-outline-danger btn-eliminar"
                           data-url="<?= base_url('stock/centros-costo/eliminar/'.$c['id_centro_costo']) ?>"
                           data-mensaje="¿Desactivar el centro de costo <?= esc($c['nombre']) ?>?" title="Desactivar">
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
