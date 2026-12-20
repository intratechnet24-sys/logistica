<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Perfiles</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-person-badge"></i></div>
        <div>
            <div class="help-item-title">¿Qué es un perfil?</div>
            <div class="help-item-desc">Clasifica al personal (ej: Chofer, Chofer con carga peligrosa, Admin). Se asigna desde la ficha de cada persona en Personal, y sirve para exigir documentación solo a quienes tengan ese perfil en un contrato.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-slash-circle"></i></div>
        <div>
            <div class="help-item-title">Desactivar</div>
            <div class="help-item-desc">Un perfil en uso (vinculado a personal, o exigido en un contrato/plantilla) no se puede eliminar, solo desactivar.</div>
        </div>
    </div>
</div>

<div class="row g-3">

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Nuevo Perfil</div>
            <div class="card-body">
                <form action="<?= base_url('perfiles/guardar') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Código <span class="text-danger">*</span></label>
                        <input type="text" name="codigo" class="form-control text-uppercase" maxlength="20" placeholder="Ej: CHOFER" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Descripción <span class="text-danger">*</span></label>
                        <input type="text" name="descripcion" class="form-control" maxlength="100" placeholder="Ej: Chofer" required>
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
            <div class="card-header"><i class="bi bi-list-ul me-2"></i>Perfiles Registrados</div>
            <div class="card-body p-0">
                <?php if (empty($perfiles)): ?>
                <div class="text-center text-muted py-4">No hay perfiles cargados.</div>
                <?php else: ?>
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th>
                            <th>Descripción</th>
                            <th class="text-center">En uso</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($perfiles as $p): ?>
                        <?php $enUso = (int) $p['total_personal'] + (int) $p['total_contrato_docs'] + (int) $p['total_plantilla_items']; ?>
                        <tr id="per-row-<?= $p['id_perfil'] ?>">
                            <td><span class="badge bg-light text-dark border"><?= esc($p['codigo']) ?></span></td>
                            <td>
                                <div id="per-view-<?= $p['id_perfil'] ?>">
                                    <span class="fw-semibold"><?= esc($p['descripcion']) ?></span>
                                </div>
                                <div id="per-edit-<?= $p['id_perfil'] ?>" class="d-none">
                                    <form action="<?= base_url('perfiles/actualizar/' . $p['id_perfil']) ?>" method="post" class="d-flex gap-2 align-items-start">
                                        <?= csrf_field() ?>
                                        <input type="text" name="descripcion" class="form-control form-control-sm" value="<?= esc($p['descripcion']) ?>" required>
                                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save"></i></button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cancelarPerfil(<?= $p['id_perfil'] ?>)"><i class="bi bi-x"></i></button>
                                    </form>
                                </div>
                            </td>
                            <td class="text-center"><span class="badge bg-secondary"><?= $enUso ?></span></td>
                            <td>
                                <?php if ($p['activo']): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-warning" onclick="editarPerfil(<?= $p['id_perfil'] ?>)" title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form action="<?= base_url('perfiles/cambiar-estado/' . $p['id_perfil']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?= $p['activo'] ? 'Desactivar' : 'Reactivar' ?>">
                                        <i class="bi bi-<?= $p['activo'] ? 'slash-circle' : 'check-circle' ?>"></i>
                                    </button>
                                </form>
                                <?php if ($enUso === 0): ?>
                                <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                                   data-url="<?= base_url('perfiles/eliminar/' . $p['id_perfil']) ?>"
                                   data-mensaje="¿Eliminar el perfil <?= esc($p['descripcion']) ?>?">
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
function editarPerfil(id) {
    document.getElementById('per-view-' + id).classList.add('d-none');
    document.getElementById('per-edit-' + id).classList.remove('d-none');
}
function cancelarPerfil(id) {
    document.getElementById('per-view-' + id).classList.remove('d-none');
    document.getElementById('per-edit-' + id).classList.add('d-none');
}
</script>
<?= $this->endSection() ?>
