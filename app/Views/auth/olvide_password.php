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
        <h5 class="mb-4 text-center fw-semibold">Recuperar Contraseña</h5>

        <?php if (!empty($enviado)): ?>
        <div class="alert alert-success">
            <i class="bi bi-envelope-check me-2"></i>
            Si ese email está registrado, te enviamos un enlace para restablecer tu contraseña. Revisá tu bandeja de entrada (y spam).
        </div>
        <a href="<?= base_url('auth/login') ?>" class="btn btn-outline-secondary w-100">
            <i class="bi bi-arrow-left me-2"></i>Volver al login
        </a>
        <?php else: ?>

        <?php if (isset($error)): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><?= esc($error) ?></div>
        <?php endif; ?>

        <p class="text-muted small mb-3">Ingresá el email con el que iniciás sesión y te mandamos un enlace para elegir una contraseña nueva.</p>

        <form action="<?= base_url('auth/enviar-reset') ?>" method="post">
            <?= csrf_field() ?>
            <div class="mb-4">
                <label class="form-label fw-semibold">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="text" name="email" class="form-control" placeholder="tu@email.com" autofocus value="<?= esc(old('email')) ?>">
                </div>
            </div>
            <div class="d-grid mb-3">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-send me-2"></i>Enviar enlace
                </button>
            </div>
        </form>
        <div class="text-center">
            <a href="<?= base_url('auth/login') ?>" class="text-decoration-none small">Volver al login</a>
        </div>
        <?php endif; ?>
    </div>
</div>
</div>
</div>
</div>

<?= $this->endSection() ?>
