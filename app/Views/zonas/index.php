<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Zonas</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Agregar una zona</div>
            <div class="help-item-desc">Completá la descripción y hacé click en "Agregar". Las zonas se usan para agrupar circuitos de reparto.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-pencil"></i></div>
        <div>
            <div class="help-item-title">Editar</div>
            <div class="help-item-desc">Hacé click en el ícono de lápiz para editar el nombre directamente en la tabla.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-trash"></i></div>
        <div>
            <div class="help-item-title">Eliminar</div>
            <div class="help-item-desc">Eliminá la zona si ya no está en uso. Asegurate de que no tenga circuitos asignados.</div>
        </div>
    </div>
</div>

<?php if ($sin_cuenta ?? false): ?>
<div class="alert alert-warning">
    <i class="bi bi-exclamation-triangle me-2"></i>
    No tenés una cuenta activa seleccionada. <a href="<?= base_url('cuentas') ?>" class="alert-link">Ir a Mis Cuentas</a> para seleccionar una.
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-geo-alt me-2"></i>Nueva Zona</div>
            <div class="card-body">
                <form action="<?= base_url('zonas/guardar') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Descripción <span class="text-danger">*</span></label>
                        <input type="text" name="descripcion" class="form-control" placeholder="Ej: Zona Norte" required>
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
            <div class="card-header"><i class="bi bi-geo-alt-fill me-2"></i>Zonas Registradas</div>
            <div class="card-body p-0">
                <table class="table table-hover datatable w-100">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Descripción</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($zonas as $z): ?>
                        <tr>
                            <td><?= $z['id'] ?></td>
                            <td>
                                <span class="zona-texto-<?= $z['id'] ?>"><?= esc($z['descripcion']) ?></span>
                                <form class="d-none zona-form-<?= $z['id'] ?>"
                                      action="<?= base_url('zonas/actualizar/'.$z['id']) ?>"
                                      method="post" style="max-width:280px">
                                    <?= csrf_field() ?>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="descripcion" class="form-control"
                                               value="<?= esc($z['descripcion']) ?>" required>
                                        <button type="submit" class="btn btn-success"><i class="bi bi-check"></i></button>
                                        <button type="button" class="btn btn-secondary"
                                                onclick="cancelarEdit(<?= $z['id'] ?>)"><i class="bi bi-x"></i></button>
                                    </div>
                                </form>
                            </td>
                            <td class="text-nowrap">
                                <button class="btn btn-sm btn-outline-warning"
                                        onclick="editarZona(<?= $z['id'] ?>)" title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="#"
                                   class="btn btn-sm btn-outline-danger btn-eliminar"
                                   data-url="<?= base_url('zonas/eliminar/'.$z['id']) ?>"
                                   data-mensaje="¿Eliminar la zona «<?= esc($z['descripcion']) ?>»?"
                                   title="Eliminar">
                                    <i class="bi bi-trash"></i>
                                </a>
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
function editarZona(id) {
    document.querySelector('.zona-texto-' + id).classList.add('d-none');
    document.querySelector('.zona-form-' + id).classList.remove('d-none');
}
function cancelarEdit(id) {
    document.querySelector('.zona-texto-' + id).classList.remove('d-none');
    document.querySelector('.zona-form-' + id).classList.add('d-none');
}
</script>
<?= $this->endSection() ?>
