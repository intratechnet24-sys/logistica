<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Tipos de Servicio</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-circle"></i></div>
        <div>
            <div class="help-item-title">Agregar tipo</div>
            <div class="help-item-desc">Los tipos de servicio se usan para clasificar los mantenimientos en Servicios (ej: Cambio de aceite, Frenos, Alineación y balanceo).</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-pencil"></i></div>
        <div>
            <div class="help-item-title">Editar o eliminar</div>
            <div class="help-item-desc">Usá el lápiz para editar el nombre en el lugar, o el tacho para eliminar el tipo.</div>
        </div>
    </div>
</div>

<div class="row g-3">

    <!-- Formulario nuevo tipo -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Nuevo Tipo de Servicio</div>
            <div class="card-body">
                <form action="<?= base_url('tipo-servicios/guardar') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" class="form-control"
                               maxlength="100" placeholder="Ej: Cambio de aceite" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-save me-1"></i>Guardar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Listado -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-list-ul me-2"></i>Tipos Registrados</div>
            <div class="card-body p-0">
                <?php if (empty($tipos)): ?>
                <div class="text-center text-muted py-4">No hay tipos cargados.</div>
                <?php endif; ?>
                <?php foreach ($tipos as $t): ?>
                <div class="px-3 py-3 border-bottom" id="ts-row-<?= $t['id_tipo_servicio'] ?>">
                    <div class="d-flex align-items-center gap-3">
                        <!-- Vista -->
                        <div class="flex-grow-1" id="ts-view-<?= $t['id_tipo_servicio'] ?>">
                            <span class="fw-semibold"><?= esc($t['nombre']) ?></span>
                        </div>
                        <!-- Edición inline -->
                        <div class="flex-grow-1 d-none" id="ts-edit-<?= $t['id_tipo_servicio'] ?>">
                            <form action="<?= base_url('tipo-servicios/actualizar/' . $t['id_tipo_servicio']) ?>"
                                  method="post" class="d-flex gap-2 align-items-center">
                                <?= csrf_field() ?>
                                <input type="text" name="nombre" class="form-control form-control-sm"
                                       value="<?= esc($t['nombre']) ?>" required style="min-width:150px">
                                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save"></i></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                        onclick="cancelarTS(<?= $t['id_tipo_servicio'] ?>)">
                                    <i class="bi bi-x"></i>
                                </button>
                            </form>
                        </div>
                        <!-- Botones -->
                        <div class="d-flex gap-1 flex-shrink-0" id="ts-btns-<?= $t['id_tipo_servicio'] ?>">
                            <button class="btn btn-sm btn-outline-warning"
                                    onclick="editarTS(<?= $t['id_tipo_servicio'] ?>)" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <a href="#"
                               class="btn btn-sm btn-outline-danger btn-eliminar"
                               data-url="<?= base_url('tipo-servicios/eliminar/' . $t['id_tipo_servicio']) ?>"
                               data-mensaje="¿Eliminar tipo <?= esc($t['nombre']) ?>?">
                                <i class="bi bi-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
function editarTS(id) {
    document.getElementById('ts-view-'+id).classList.add('d-none');
    document.getElementById('ts-edit-'+id).classList.remove('d-none');
    document.getElementById('ts-btns-'+id).classList.add('d-none');
}
function cancelarTS(id) {
    document.getElementById('ts-view-'+id).classList.remove('d-none');
    document.getElementById('ts-edit-'+id).classList.add('d-none');
    document.getElementById('ts-btns-'+id).classList.remove('d-none');
}
</script>
<?= $this->endSection() ?>
