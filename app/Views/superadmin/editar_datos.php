<?= $this->extend('Layouts/superadmin') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-md-7 col-lg-6">

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= base_url('superadmin') ?>" class="text-muted"><i class="bi bi-arrow-left"></i></a>
    <h5 class="mb-0 fw-semibold">Datos — <?= esc($cuenta['nombre_cuenta']) ?></h5>
</div>

<div class="card">
    <div class="card-body p-4">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <form action="<?= base_url('superadmin/actualizar-datos/' . $cuenta['id_cuenta']) ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Nombre de la cuenta</label>
                <input type="text" name="nombre_cuenta" class="form-control" value="<?= esc(old('nombre_cuenta') ?? $cuenta['nombre_cuenta']) ?>">
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Teléfono</label>
                    <input type="text" name="telefono" class="form-control" value="<?= esc(old('telefono') ?? $cuenta['telefono']) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Contacto</label>
                    <input type="text" name="contacto" class="form-control" value="<?= esc(old('contacto') ?? $cuenta['contacto']) ?>">
                </div>
            </div>

            <hr class="my-4">
            <h6 class="text-muted mb-3">Administrador de la cuenta</h6>

            <?php if (empty($miembros)): ?>
                <p class="text-muted small">Esta cuenta todavía no tiene usuarios.</p>
            <?php else: ?>
                <div class="mb-3">
                    <select name="nuevo_admin" class="form-select">
                        <?php foreach ($miembros as $m): ?>
                        <option value="<?= (int) $m['id_usuario'] ?>" <?= $m['rol'] === 'administrador' ? 'selected' : '' ?>>
                            <?= esc($m['nombre'] . ' ' . $m['apellido']) ?> — <?= esc($m['email']) ?>
                            <?= $m['rol'] === 'administrador' ? ' (administrador actual)' : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Al guardar, este usuario queda como administrador y el anterior pasa a colaborador.</div>
                </div>
            <?php endif; ?>

            <div class="d-grid mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-2"></i>Guardar
                </button>
            </div>
        </form>

    </div>
</div>

</div>
</div>

<?= $this->endSection() ?>
