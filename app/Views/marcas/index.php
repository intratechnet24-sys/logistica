<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<!-- Ayuda de página -->
<div id="pageHelpTitle" class="d-none">Marcas</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Agregar una marca</div>
            <div class="help-item-desc">Completá el nombre en el formulario de la izquierda y hacé click en "Agregar". La marca quedará disponible para asociar a accesorios.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-tags"></i></div>
        <div>
            <div class="help-item-title">Asociar tipos de accesorio</div>
            <div class="help-item-desc">Con el botón <i class="bi bi-tags"></i> podés seleccionar a qué tipos de accesorio pertenece cada marca. Así, al cargar un accesorio, solo verás las marcas del tipo seleccionado. Si no asociás ningún tipo, la marca aparece en todos.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-pencil"></i></div>
        <div>
            <div class="help-item-title">Editar nombre</div>
            <div class="help-item-desc">Hacé click en el ícono de lápiz para editar el nombre de la marca directamente en la tabla. Confirmá con el tilde verde o cancelá con la X.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-trash"></i></div>
        <div>
            <div class="help-item-title">Eliminar</div>
            <div class="help-item-desc">El botón rojo elimina la marca. Asegurate de que no esté en uso antes de eliminarla.</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Formulario nueva marca -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-tag me-2"></i>Nueva Marca</div>
            <div class="card-body">
                <form action="<?= base_url('marcas/guardar') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nombre de la Marca <span class="text-danger">*</span></label>
                        <input type="text" name="marca" class="form-control" placeholder="Ej: Bridgestone" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus-lg me-1"></i>Agregar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Listado de marcas -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-tags me-2"></i>Marcas Registradas</div>
            <div class="card-body p-0">
                <table class="table table-hover datatable w-100">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Marca</th>
                            <th>Tipos de Accesorio</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($marcas as $m): ?>
                        <tr>
                            <td><?= $m['id_marca'] ?></td>
                            <td>
                                <span class="marca-texto-<?= $m['id_marca'] ?>"><?= esc($m['marca']) ?></span>
                                <form class="d-none marca-form-<?= $m['id_marca'] ?>"
                                      action="<?= base_url('marcas/actualizar/'.$m['id_marca']) ?>"
                                      method="post" style="max-width:250px">
                                    <?= csrf_field() ?>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="marca" class="form-control"
                                               value="<?= esc($m['marca']) ?>" required>
                                        <button type="submit" class="btn btn-success"><i class="bi bi-check"></i></button>
                                        <button type="button" class="btn btn-secondary"
                                                onclick="cancelarEdit(<?= $m['id_marca'] ?>)"><i class="bi bi-x"></i></button>
                                    </div>
                                </form>
                            </td>
                            <td>
                                <?php if (empty($m['tipos'])): ?>
                                    <span class="text-muted small">Todos</span>
                                <?php else: ?>
                                    <?php foreach ($m['tipos'] as $t): ?>
                                    <span class="badge bg-secondary me-1 mb-1"><?= esc($t['nombre']) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?php if (empty($m['id_cuenta'])): ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary" title="Catálogo base, gestionado por el equipo de soporte">Base</span>
                                <?php else: ?>
                                <button class="btn btn-sm btn-outline-primary" title="Gestionar tipos"
                                        data-id="<?= $m['id_marca'] ?>"
                                        data-nombre="<?= esc($m['marca']) ?>"
                                        data-seleccionados="<?= esc(json_encode(array_map('intval', array_column($m['tipos'], 'id_tipo_accesorio')))) ?>"
                                        onclick="abrirModal(this)">
                                    <i class="bi bi-tags"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-warning"
                                        onclick="editarMarca(<?= $m['id_marca'] ?>)" title="Editar nombre">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="#"
                                   class="btn btn-sm btn-outline-danger btn-eliminar"
                                   data-url="<?= base_url('marcas/eliminar/'.$m['id_marca']) ?>"
                                   data-mensaje="¿Eliminar la marca <?= esc($m['marca']) ?>?"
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

<!-- Modal gestión de tipos -->
<div class="modal fade" id="modalAsoc" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title"><i class="bi bi-tags me-2"></i>Tipos para: <strong id="modalNombre"></strong></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formAsoc" method="post">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <p class="text-muted small mb-3">Seleccioná los tipos de accesorio donde aparece esta marca. Si no seleccionás ninguno, aparece en todos.</p>
                    <div class="border rounded p-3" style="max-height:300px;overflow-y:auto">
                        <?php foreach ($tipos as $t): ?>
                        <div class="form-check">
                            <input class="form-check-input asoc-check" type="checkbox"
                                   name="tipos[]" value="<?= $t['id_tipo_accesorio'] ?>"
                                   id="at_<?= $t['id_tipo_accesorio'] ?>">
                            <label class="form-check-label" for="at_<?= $t['id_tipo_accesorio'] ?>">
                                <?= esc($t['nombre']) ?>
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
function editarMarca(id) {
    document.querySelector('.marca-texto-' + id).classList.add('d-none');
    document.querySelector('.marca-form-' + id).classList.remove('d-none');
}
function cancelarEdit(id) {
    document.querySelector('.marca-texto-' + id).classList.remove('d-none');
    document.querySelector('.marca-form-' + id).classList.add('d-none');
}
function abrirModal(btn) {
    const id          = btn.dataset.id;
    const nombre      = btn.dataset.nombre;
    const seleccionados = JSON.parse(btn.dataset.seleccionados);
    document.getElementById('modalNombre').textContent = nombre;
    document.getElementById('formAsoc').action = '<?= base_url('marcas/tipos/') ?>' + id;
    document.querySelectorAll('.asoc-check').forEach(cb => {
        cb.checked = seleccionados.includes(parseInt(cb.value));
    });
    new bootstrap.Modal(document.getElementById('modalAsoc')).show();
}
</script>
<?= $this->endSection() ?>
