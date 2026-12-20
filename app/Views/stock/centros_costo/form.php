<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-6">
<div class="card">
    <div class="card-header"><i class="bi bi-diagram-2 me-2"></i><?= esc($titulo) ?></div>
    <div class="card-body">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <?php
            $action = $centro
                ? base_url('stock/centros-costo/actualizar/'.$centro['id_centro_costo'])
                : base_url('stock/centros-costo/guardar');
        ?>

        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>

            <div class="row">
                <div class="col-md-5 mb-3">
                    <label class="form-label fw-semibold">Tipo auxiliar <span class="text-danger">*</span></label>
                    <input type="text" name="tipo_auxiliar" class="form-control"
                           placeholder="Ej: CC"
                           value="<?= esc($centro['tipo_auxiliar'] ?? old('tipo_auxiliar')) ?>"
                           <?= $centro ? 'disabled' : 'required' ?>>
                    <?php if ($centro): ?><div class="form-text">No se puede editar una vez creado.</div><?php endif; ?>
                </div>
                <div class="col-md-7 mb-3">
                    <label class="form-label fw-semibold">Código <span class="text-danger">*</span></label>
                    <input type="text" name="codigo" class="form-control"
                           placeholder="Igual al código del auxiliar/subauxiliar en Tango"
                           value="<?= esc($centro['codigo'] ?? old('codigo')) ?>"
                           <?= $centro ? 'disabled' : 'required' ?>>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                <input type="text" name="nombre" class="form-control"
                       value="<?= esc($centro['nombre'] ?? old('nombre')) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Centro padre</label>
                <select name="id_centro_padre" class="form-select">
                    <option value="">-- Ninguno (es un auxiliar) --</option>
                    <?php foreach ($auxiliares as $a): ?>
                    <option value="<?= $a['id_centro_costo'] ?>"
                        <?= (($centro['id_centro_padre'] ?? '') == $a['id_centro_costo']) ? 'selected' : '' ?>>
                        <?= esc($a['tipo_auxiliar'] . ' ' . $a['codigo'] . ' — ' . $a['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Elegir un centro padre convierte a este en subauxiliar (máximo 2 niveles).</div>
            </div>

            <?php if ($centro): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Estado</label>
                <select name="activo" class="form-select">
                    <option value="1" <?= $centro['activo'] ? 'selected' : '' ?>>Activo</option>
                    <option value="0" <?= !$centro['activo'] ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url('stock/centros-costo') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>
