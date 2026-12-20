<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-6">
<div class="card">
    <div class="card-header"><i class="bi bi-calendar-event me-2"></i><?= esc($titulo) ?></div>
    <div class="card-body">

        <?php
            $action = !empty($novedad['id_novedad'])
                ? base_url('novedades/actualizar/'.$novedad['id_novedad'])
                : base_url('novedades/guardar');
        ?>

        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Persona <span class="text-danger">*</span></label>
                <select name="id_personal" class="form-select" required>
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($personal as $p): ?>
                    <option value="<?= $p['id_personal'] ?>" <?= ($novedad['id_personal'] ?? '') == $p['id_personal'] ? 'selected' : '' ?>>
                        <?= esc($p['apellido'] . ', ' . $p['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Tipo de novedad <span class="text-danger">*</span></label>
                <select name="id_tipo_novedad" class="form-select" required>
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($tipos as $t): ?>
                    <option value="<?= $t['id_tipo_novedad'] ?>" <?= ($novedad['id_tipo_novedad'] ?? '') == $t['id_tipo_novedad'] ? 'selected' : '' ?>>
                        <?= esc($t['descripcion']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($tipos)): ?>
                <div class="form-text text-warning">No hay tipos de novedad para carga manual — creá uno primero en <a href="<?= base_url('configuracion/tipos-novedad') ?>" target="_blank">Tipos de Novedad</a>.</div>
                <?php endif; ?>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Desde <span class="text-danger">*</span></label>
                    <input type="date" name="fecha_desde" class="form-control" value="<?= esc($novedad['fecha_desde'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Hasta <span class="text-danger">*</span></label>
                    <input type="date" name="fecha_hasta" class="form-control" value="<?= esc($novedad['fecha_hasta'] ?? date('Y-m-d')) ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="2"><?= esc($novedad['observaciones'] ?? '') ?></textarea>
                <div class="form-text">Se muestra tal cual en el reporte "Para liquidación". Si queda vacía, se arma un texto automático con el tipo y las fechas.</div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url('novedades') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>
