<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<!-- Ayuda de página -->
<div id="pageHelpTitle" class="d-none">Tipos Accesorios / Componentes</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Agregar un tipo</div>
            <div class="help-item-desc">Escribí el nombre del tipo (ej: Baterías, Cubiertas) y hacé click en "Agregar". Quedará disponible para clasificar accesorios.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-tags"></i></div>
        <div>
            <div class="help-item-title">Asociar marcas</div>
            <div class="help-item-desc">Con el botón <i class="bi bi-tags"></i> podés seleccionar qué marcas están disponibles para este tipo. Al cargar un accesorio, al elegir el tipo solo se mostrarán las marcas asociadas. Si no asociás ninguna, se muestran todas.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-pencil"></i></div>
        <div>
            <div class="help-item-title">Editar nombre</div>
            <div class="help-item-desc">Hacé click en el ícono de lápiz para renombrar el tipo directamente en la tabla. Confirmá con el tilde verde o cancelá con la X.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-trash"></i></div>
        <div>
            <div class="help-item-title">Eliminar</div>
            <div class="help-item-desc">El botón rojo elimina el tipo. Asegurate de que no haya accesorios usando ese tipo antes de eliminarlo.</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Formulario nuevo tipo -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Nuevo Tipo de Accesorio</div>
            <div class="card-body">
                <form action="<?= base_url('tipo-accesorios/guardar') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" class="form-control" placeholder="Ej: Cubiertas" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus-lg me-1"></i>Agregar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Listado -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-list-ul me-2"></i>Tipos Accesorios / Componentes Registrados</div>
            <div class="card-body p-0">
                <table class="table table-hover datatable w-100">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Nombre</th>
                            <th>Marcas asociadas</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tipos as $t): ?>
                        <tr>
                            <td><?= $t['id_tipo_accesorio'] ?></td>
                            <td>
                                <span class="tipo-texto-<?= $t['id_tipo_accesorio'] ?>"><?= esc($t['nombre']) ?></span>
                                <form class="d-none tipo-form-<?= $t['id_tipo_accesorio'] ?>"
                                      action="<?= base_url('tipo-accesorios/actualizar/'.$t['id_tipo_accesorio']) ?>"
                                      method="post">
                                    <?= csrf_field() ?>
                                    <div class="d-flex gap-1 align-items-center">
                                        <input type="text" name="nombre" class="form-control form-control-sm"
                                               value="<?= esc($t['nombre']) ?>" required style="min-width:120px">
                                        <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check"></i></button>
                                        <button type="button" class="btn btn-sm btn-secondary"
                                                onclick="cancelarEdit(<?= $t['id_tipo_accesorio'] ?>)"><i class="bi bi-x"></i></button>
                                    </div>
                                </form>
                            </td>
                            <td>
                                <?php if (empty($t['marcas'])): ?>
                                    <span class="text-muted small">Todas</span>
                                <?php else: ?>
                                    <?php foreach ($t['marcas'] as $m): ?>
                                    <span class="badge bg-secondary me-1 mb-1"><?= esc($m['marca']) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?php if (empty($t['id_cuenta'])): ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary" title="Catálogo base, gestionado por el equipo de soporte">Base</span>
                                <?php else: ?>
                                <button class="btn btn-sm btn-outline-primary" title="Gestionar marcas"
                                        data-id="<?= $t['id_tipo_accesorio'] ?>"
                                        data-nombre="<?= esc($t['nombre']) ?>"
                                        data-seleccionados="<?= esc(json_encode(array_map('intval', array_column($t['marcas'], 'id_marca')))) ?>"
                                        onclick="abrirModal(this)">
                                    <i class="bi bi-tags"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-warning"
                                        onclick="editarTipo(<?= $t['id_tipo_accesorio'] ?>)" title="Editar nombre">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="#"
                                   class="btn btn-sm btn-outline-danger btn-eliminar"
                                   data-url="<?= base_url('tipo-accesorios/eliminar/'.$t['id_tipo_accesorio']) ?>"
                                   data-mensaje="¿Eliminar <?= esc($t['nombre']) ?>?"
                                   title="Eliminar">
                                    <i class="bi bi-trash"></i>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal gestión de marcas -->
<div class="modal fade" id="modalAsoc" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title"><i class="bi bi-tags me-2"></i>Marcas para: <strong id="modalNombre"></strong></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formAsoc" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <p class="text-muted small mb-3">Seleccioná las marcas que pertenecen a este tipo. Si no seleccionás ninguna, el tipo aparece con todas las marcas.</p>
                    <div class="border rounded p-3" style="max-height:300px;overflow-y:auto">
                        <?php foreach ($marcas as $m): ?>
                        <div class="form-check">
                            <input class="form-check-input asoc-check" type="checkbox"
                                   name="marcas[]" value="<?= $m['id_marca'] ?>"
                                   id="am_<?= $m['id_marca'] ?>">
                            <label class="form-check-label" for="am_<?= $m['id_marca'] ?>">
                                <?= esc($m['marca']) ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function editarTipo(id) {
    document.querySelector('.tipo-texto-' + id).classList.add('d-none');
    document.querySelector('.tipo-form-' + id).classList.remove('d-none');
}
function cancelarEdit(id) {
    document.querySelector('.tipo-texto-' + id).classList.remove('d-none');
    document.querySelector('.tipo-form-' + id).classList.add('d-none');
}
function abrirModal(btn) {
    const id            = btn.dataset.id;
    const nombre        = btn.dataset.nombre;
    const seleccionados = JSON.parse(btn.dataset.seleccionados);
    document.getElementById('modalNombre').textContent = nombre;
    document.getElementById('formAsoc').action = '<?= base_url('tipo-accesorios/marcas/') ?>' + id;
    document.querySelectorAll('.asoc-check').forEach(cb => {
        cb.checked = seleccionados.includes(parseInt(cb.value));
    });
    new bootstrap.Modal(document.getElementById('modalAsoc')).show();
}
</script>
<?= $this->endSection() ?>
