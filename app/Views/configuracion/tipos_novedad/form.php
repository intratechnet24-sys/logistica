<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-6">
<div class="card">
    <div class="card-header"><i class="bi bi-palette me-2"></i><?= esc($titulo) ?></div>
    <div class="card-body">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <?php
            $action = $tipo
                ? base_url('configuracion/tipos-novedad/actualizar/'.$tipo['id_tipo_novedad'])
                : base_url('configuracion/tipos-novedad/guardar');
        ?>

        <?php if ($tipo && $tipo['uso'] !== 'manual'): ?>
        <div class="alert alert-info py-2" style="font-size:.85rem">
            <i class="bi bi-info-circle me-1"></i>Este tipo lo usa el sistema automáticamente (<?= esc(ucfirst($tipo['uso'])) ?>) — solo se puede editar su letra, color y orden.
        </div>
        <?php endif; ?>

        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>

            <div class="row">
                <div class="col-md-5 mb-3">
                    <label class="form-label fw-semibold">Código <span class="text-danger">*</span></label>
                    <input type="text" name="codigo" class="form-control"
                           placeholder="Ej: V"
                           value="<?= esc($tipo['codigo'] ?? old('codigo')) ?>"
                           <?= $tipo ? 'disabled' : 'required' ?>>
                    <?php if ($tipo): ?><div class="form-text">No se puede editar una vez creado.</div><?php endif; ?>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Letra</label>
                    <input type="text" name="letra" class="form-control" maxlength="2" value="<?= esc($tipo['letra'] ?? old('letra')) ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Color <span class="text-danger">*</span></label>
                    <input type="color" name="color" class="form-control form-control-color" value="<?= esc($tipo['color'] ?? old('color') ?: '#97C459') ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Descripción <span class="text-danger">*</span></label>
                <input type="text" name="descripcion" class="form-control"
                       value="<?= esc($tipo['descripcion'] ?? old('descripcion')) ?>"
                       <?= ($tipo && $tipo['uso'] !== 'manual') ? 'disabled' : 'required' ?>>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Orden</label>
                    <input type="number" name="orden" class="form-control" value="<?= esc($tipo['orden'] ?? 0) ?>">
                </div>
                <div class="col-md-4 mb-3 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="afecta_disponibilidad" value="1" id="chkDisp" <?= !empty($tipo['afecta_disponibilidad']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="chkDisp">Afecta disponibilidad</label>
                    </div>
                </div>
                <div class="col-md-4 mb-3 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="informa_liquidacion" value="1" id="chkLiq" <?= !empty($tipo['informa_liquidacion']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="chkLiq">Informa a liquidación</label>
                    </div>
                </div>
            </div>

            <?php if ($tipo): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Estado</label>
                <select name="activo" class="form-select">
                    <option value="1" <?= $tipo['activo'] ? 'selected' : '' ?>>Activo</option>
                    <option value="0" <?= !$tipo['activo'] ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url('configuracion/tipos-novedad') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>
