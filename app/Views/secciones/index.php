<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Secciones</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-circle"></i></div>
        <div>
            <div class="help-item-title">Agregar sección</div>
            <div class="help-item-desc">Las secciones se usan para ubicar un accesorio dentro del vehículo (ej: Motor, Tren rodante, Carrocería) al cargarlo en Componentes.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-shield-lock"></i></div>
        <div>
            <div class="help-item-title">Secciones "Base"</div>
            <div class="help-item-desc">Las marcadas "Base" son el catálogo inicial compartido, gestionado por soporte. Las que crea tu cuenta se pueden editar o eliminar libremente.</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Nueva Sección</div>
            <div class="card-body">
                <form action="<?= base_url('secciones/guardar') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                        <input type="text" name="nombre" class="form-control" placeholder="Ej: Motor" required>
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
            <div class="card-header"><i class="bi bi-diagram-3 me-2"></i>Secciones Registradas</div>
            <div class="card-body p-0">
                <table class="table table-hover datatable w-100">
                    <thead class="table-light">
                        <tr><th>#</th><th>Nombre</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($secciones as $s): ?>
                        <tr>
                            <td><?= $s['id_seccion'] ?></td>
                            <td>
                                <span class="sec-texto-<?= $s['id_seccion'] ?>"><?= esc($s['nombre']) ?></span>
                                <form class="d-none sec-form-<?= $s['id_seccion'] ?>"
                                      action="<?= base_url('secciones/actualizar/'.$s['id_seccion']) ?>"
                                      method="post" style="max-width:280px">
                                    <?= csrf_field() ?>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="nombre" class="form-control" value="<?= esc($s['nombre']) ?>" required>
                                        <button type="submit" class="btn btn-success"><i class="bi bi-check"></i></button>
                                        <button type="button" class="btn btn-secondary"
                                                onclick="cancelarEdit(<?= $s['id_seccion'] ?>)"><i class="bi bi-x"></i></button>
                                    </div>
                                </form>
                            </td>
                            <td>
                                <?php if (empty($s['id_cuenta'])): ?>
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary" title="Catálogo base, gestionado por el equipo de soporte">Base</span>
                                <?php else: ?>
                                <button class="btn btn-sm btn-outline-warning"
                                        onclick="editarSec(<?= $s['id_seccion'] ?>)" title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="#"
                                   class="btn btn-sm btn-outline-danger btn-eliminar"
                                   data-url="<?= base_url('secciones/eliminar/'.$s['id_seccion']) ?>"
                                   data-mensaje="¿Eliminar <?= esc($s['nombre']) ?>?"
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

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
function editarSec(id) {
    document.querySelector('.sec-texto-' + id).classList.add('d-none');
    document.querySelector('.sec-form-' + id).classList.remove('d-none');
}
function cancelarEdit(id) {
    document.querySelector('.sec-texto-' + id).classList.remove('d-none');
    document.querySelector('.sec-form-' + id).classList.add('d-none');
}
</script>
<?= $this->endSection() ?>
