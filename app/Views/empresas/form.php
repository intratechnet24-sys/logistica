<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-6">
<div class="card">
    <div class="card-header"><i class="bi bi-building me-2"></i><?= esc($titulo) ?></div>
    <div class="card-body">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <?php
            $action = $empresa
                ? base_url('empresas/actualizar/' . $empresa['id_empresa'])
                : base_url('empresas/guardar');
        ?>

        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Razón Social <span class="text-danger">*</span></label>
                <input type="text" name="razon_social" class="form-control"
                       value="<?= esc($empresa['razon_social'] ?? old('razon_social')) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">CUIT <span class="text-danger">*</span></label>
                <input type="text" name="cuit" class="form-control" placeholder="20-12345678-9" maxlength="13"
                       value="<?= esc($empresa['cuit'] ?? old('cuit')) ?>" required>
            </div>

            <?php if ($empresa): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Estado</label>
                <select name="activo" class="form-select">
                    <option value="1" <?= $empresa['activo'] ? 'selected' : '' ?>>Activa</option>
                    <option value="0" <?= !$empresa['activo'] ? 'selected' : '' ?>>Inactiva</option>
                </select>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url('empresas') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>
