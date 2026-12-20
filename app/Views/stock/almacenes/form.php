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
            $action = $almacen
                ? base_url('stock/almacenes/actualizar/'.$almacen['id_almacen'])
                : base_url('stock/almacenes/guardar');
        ?>

        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Código <span class="text-danger">*</span></label>
                <input type="text" name="codigo" class="form-control"
                       placeholder="Ej: DEP-01"
                       value="<?= esc($almacen['codigo'] ?? old('codigo')) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                <input type="text" name="nombre" class="form-control"
                       value="<?= esc($almacen['nombre'] ?? old('nombre')) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="3"><?= esc($almacen['descripcion'] ?? old('descripcion')) ?></textarea>
            </div>

            <?php if ($almacen): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Estado</label>
                <select name="estado" class="form-select">
                    <option value="1" <?= $almacen['estado'] ? 'selected' : '' ?>>Activo</option>
                    <option value="0" <?= !$almacen['estado'] ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <?php endif; ?>

            <hr class="my-3">
            <div class="fw-semibold text-muted mb-2" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">Encargados del depósito</div>
            <div class="mb-3">
                <div class="form-text mb-2">Los usuarios marcados van a poder ver el stock de este depósito y cargar entradas y salidas para él, sin acceso al resto de Stock.</div>
                <?php if (empty($usuarios)): ?>
                <div class="text-muted small">No hay administradores ni colaboradores en esta cuenta todavía.</div>
                <?php else: ?>
                <div class="border rounded p-2" style="max-height:220px;overflow-y:auto">
                    <?php foreach ($usuarios as $u): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="encargados[]"
                               value="<?= $u['id_usuario'] ?>" id="enc_<?= $u['id_usuario'] ?>"
                               <?= in_array($u['id_usuario'], $encargados) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="enc_<?= $u['id_usuario'] ?>">
                            <?= esc($u['nombre'] . ' ' . $u['apellido']) ?>
                            <span class="text-muted small">(<?= esc(ucfirst($u['rol'])) ?>)</span>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url('stock/almacenes') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>
