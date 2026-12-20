<?= $this->extend('Layouts/auth') ?>
<?= $this->section('content') ?>

<div class="container">
<div class="row justify-content-center">
<div class="col-md-5 col-lg-4">
<div class="auth-card">
    <div class="auth-header">
        <h4>Logística</h4>
        <small>Gestión de Vehículos</small>
    </div>
    <div class="auth-body">
        <h5 class="mb-4 text-center fw-semibold">Restablecer Contraseña</h5>

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <form action="<?= base_url('auth/guardar-password') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= esc($token) ?>">

            <div class="mb-3">
                <label class="form-label fw-semibold">Contraseña nueva <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" placeholder="Mínimo 6 caracteres" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">Repetir contraseña <span class="text-danger">*</span></label>
                <input type="password" name="password2" class="form-control" required>
            </div>
            <div class="d-grid">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-check-circle me-2"></i>Guardar contraseña
                </button>
            </div>
        </form>
    </div>
</div>
</div>
</div>
</div>

<?= $this->endSection() ?>
