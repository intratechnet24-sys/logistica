<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Tipos de Orden de Servicio</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-circle"></i></div>
        <div>
            <div class="help-item-title">Agregar tipo</div>
            <div class="help-item-desc">Clasifican las órdenes de servicio (ej: Guía, Transporte de carga, Alquiler). El código es único por cuenta.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-slash-circle"></i></div>
        <div>
            <div class="help-item-title">Desactivar</div>
            <div class="help-item-desc">Un tipo usado en alguna orden de servicio no se puede eliminar, solo desactivar. Los tipos desactivados no aparecen para elegir en nuevas órdenes.</div>
        </div>
    </div>
</div>

<div class="row g-3">

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Nuevo Tipo</div>
            <div class="card-body">
                <form action="<?= base_url('tipos-orden-servicio/guardar') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Código <span class="text-danger">*</span></label>
                        <input type="text" name="codigo" class="form-control text-uppercase" maxlength="20" placeholder="Ej: GUIA" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Denominación <span class="text-danger">*</span></label>
                        <input type="text" name="denominacion" class="form-control" maxlength="100" placeholder="Ej: Guía" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Descripción</label>
                        <textarea name="descripcion" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3 form-check">
                        <input class="form-check-input" type="checkbox" name="genera_guia" value="1" id="nuevoGeneraGuia">
                        <label class="form-check-label" for="nuevoGeneraGuia">Genera guía (pinta en la grilla de novedades/disponibilidad)</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus-lg me-1"></i>Agregar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-list-ul me-2"></i>Tipos Registrados</div>
            <div class="card-body p-0">
                <?php if (empty($tipos)): ?>
                <div class="text-center text-muted py-4">No hay tipos cargados.</div>
                <?php else: ?>
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th>
                            <th>Denominación</th>
                            <th class="text-center">Órdenes</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tipos as $t): ?>
                        <tr id="tos-row-<?= $t['id_tipo_orden_servicio'] ?>">
                            <td><span class="badge bg-light text-dark border"><?= esc($t['codigo']) ?></span></td>
                            <td>
                                <div id="tos-view-<?= $t['id_tipo_orden_servicio'] ?>">
                                    <span class="fw-semibold"><?= esc($t['denominacion']) ?></span>
                                    <?php if (!empty($t['genera_guia'])): ?>
                                    <span class="badge bg-info text-dark">Genera guía</span>
                                    <?php endif; ?>
                                    <?php if ($t['descripcion']): ?>
                                    <div class="text-muted small"><?= esc($t['descripcion']) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div id="tos-edit-<?= $t['id_tipo_orden_servicio'] ?>" class="d-none">
                                    <form action="<?= base_url('tipos-orden-servicio/actualizar/' . $t['id_tipo_orden_servicio']) ?>" method="post" class="d-flex gap-2 align-items-start">
                                        <?= csrf_field() ?>
                                        <div class="flex-grow-1">
                                            <input type="text" name="denominacion" class="form-control form-control-sm mb-1" value="<?= esc($t['denominacion']) ?>" required>
                                            <textarea name="descripcion" class="form-control form-control-sm mb-1" rows="1"><?= esc($t['descripcion'] ?? '') ?></textarea>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="genera_guia" value="1" id="editGeneraGuia<?= $t['id_tipo_orden_servicio'] ?>" <?= !empty($t['genera_guia']) ? 'checked' : '' ?>>
                                                <label class="form-check-label small" for="editGeneraGuia<?= $t['id_tipo_orden_servicio'] ?>">Genera guía</label>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save"></i></button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cancelarTOS(<?= $t['id_tipo_orden_servicio'] ?>)"><i class="bi bi-x"></i></button>
                                    </form>
                                </div>
                            </td>
                            <td class="text-center"><span class="badge bg-secondary"><?= (int) $t['total_ordenes'] ?></span></td>
                            <td>
                                <?php if ($t['activo']): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end" id="tos-btns-<?= $t['id_tipo_orden_servicio'] ?>">
                                <button class="btn btn-sm btn-outline-warning" onclick="editarTOS(<?= $t['id_tipo_orden_servicio'] ?>)" title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form action="<?= base_url('tipos-orden-servicio/cambiar-estado/' . $t['id_tipo_orden_servicio']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?= $t['activo'] ? 'Desactivar' : 'Reactivar' ?>">
                                        <i class="bi bi-<?= $t['activo'] ? 'slash-circle' : 'check-circle' ?>"></i>
                                    </button>
                                </form>
                                <?php if ((int) $t['total_ordenes'] === 0): ?>
                                <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                                   data-url="<?= base_url('tipos-orden-servicio/eliminar/' . $t['id_tipo_orden_servicio']) ?>"
                                   data-mensaje="¿Eliminar el tipo <?= esc($t['denominacion']) ?>?">
                                    <i class="bi bi-trash"></i>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
function editarTOS(id) {
    document.getElementById('tos-view-' + id).classList.add('d-none');
    document.getElementById('tos-edit-' + id).classList.remove('d-none');
}
function cancelarTOS(id) {
    document.getElementById('tos-view-' + id).classList.remove('d-none');
    document.getElementById('tos-edit-' + id).classList.add('d-none');
}
</script>
<?= $this->endSection() ?>
