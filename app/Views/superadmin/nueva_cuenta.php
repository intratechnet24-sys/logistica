<?= $this->extend('Layouts/superadmin') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-md-9 col-lg-8">

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= base_url('superadmin') ?>" class="text-muted"><i class="bi bi-arrow-left"></i></a>
    <h5 class="mb-0 fw-semibold">Nueva cuenta</h5>
</div>

<div class="card">
    <div class="card-body p-4">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <form action="<?= base_url('superadmin/crear-cuenta') ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Nombre de la cuenta</label>
                <input type="text" name="nombre_cuenta" class="form-control" value="<?= esc(old('nombre_cuenta')) ?>" placeholder="Ej: Transportes del Sur">
            </div>

            <hr class="my-4">
            <h6 class="text-muted mb-3">Administrador de la cuenta</h6>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Nombre</label>
                    <input type="text" name="nombre" class="form-control" value="<?= esc(old('nombre')) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Apellido</label>
                    <input type="text" name="apellido" class="form-control" value="<?= esc(old('apellido')) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" name="email" class="form-control" value="<?= esc(old('email')) ?>">
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Contraseña</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <div class="col-md-6 mb-4">
                    <label class="form-label fw-semibold">Repetir contraseña</label>
                    <input type="password" name="password2" class="form-control">
                </div>
            </div>

            <hr class="my-4">
            <h6 class="text-muted mb-3">Módulos habilitados</h6>
            <?php $grupos = []; foreach ($modulos as $key => $item) { $grupos[$item['grupo']][$key] = $item['label']; } ?>
            <?php foreach ($grupos as $grupo => $filas): ?>
            <div class="mb-3">
                <div class="text-muted small fw-semibold mb-2"><?= esc($grupo) ?></div>
                <div class="row">
                    <?php foreach ($filas as $key => $label): ?>
                    <div class="col-md-6">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="modulos[]" value="<?= esc($key) ?>"
                                   id="modulos_<?= esc($key) ?>" <?= in_array($key, $modulosDeshabilitados) ? '' : 'checked' ?>>
                            <label class="form-check-label" for="modulos_<?= esc($key) ?>"><?= esc($label) ?></label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <hr class="my-4">
            <h6 class="text-muted mb-3">Widgets del Dashboard</h6>
            <?php $gruposW = []; foreach ($widgets as $key => $item) { $gruposW[$item['grupo']][$key] = $item['label']; } ?>
            <?php foreach ($gruposW as $grupo => $filas): ?>
            <div class="mb-3">
                <div class="text-muted small fw-semibold mb-2"><?= esc($grupo) ?></div>
                <div class="row">
                    <?php foreach ($filas as $key => $label): ?>
                    <div class="col-md-6">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="widgets[]" value="<?= esc($key) ?>"
                                   id="widgets_<?= esc($key) ?>" <?= in_array($key, $widgetsDeshabilitados) ? '' : 'checked' ?>>
                            <label class="form-check-label" for="widgets_<?= esc($key) ?>"><?= esc($label) ?></label>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <div class="d-grid mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-2"></i>Crear cuenta
                </button>
            </div>
        </form>

    </div>
</div>

</div>
</div>

<?= $this->endSection() ?>
