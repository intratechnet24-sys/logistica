<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Plantillas de Documentación</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-files"></i></div>
        <div>
            <div class="help-item-title">¿Para qué sirven?</div>
            <div class="help-item-desc">Son solo ayuda de carga: al armar la documentación requerida de un contrato, se puede aplicar una plantilla para copiar sus ítems de una — no quedan vinculadas, así que cambiar la plantilla después no afecta a los contratos que ya la usaron.</div>
        </div>
    </div>
</div>

<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="flex-grow-1"></div>
    <a href="<?= base_url('plantillas-doc/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nueva Plantilla
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($plantillas)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-files fs-1 d-block mb-2"></i>
            Sin plantillas registradas.
        </div>
        <?php else: ?>
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Nombre</th>
                    <th class="text-center">Ítems</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($plantillas as $p): ?>
                <tr>
                    <td>
                        <span class="fw-semibold"><?= esc($p['nombre']) ?></span>
                        <?php if ($p['descripcion']): ?>
                        <div class="text-muted small"><?= esc($p['descripcion']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-center"><span class="badge bg-secondary"><?= (int) $p['total_items'] ?></span></td>
                    <td>
                        <?php if ($p['activo']): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Activa</span>
                        <?php else: ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactiva</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="<?= base_url('plantillas-doc/editar/' . $p['id_plantilla']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                           data-url="<?= base_url('plantillas-doc/eliminar/' . $p['id_plantilla']) ?>"
                           data-mensaje="¿Eliminar la plantilla <?= esc($p['nombre']) ?>?">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
