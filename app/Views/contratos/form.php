<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-7">
<div class="card">
    <div class="card-header"><i class="bi bi-file-earmark-text me-2"></i><?= esc($titulo) ?></div>
    <div class="card-body">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <?php
            $action = $contrato
                ? base_url('contratos/actualizar/' . $contrato['id_contrato'])
                : base_url('contratos/guardar');
        ?>

        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Cliente <span class="text-danger">*</span></label>
                <select name="id_cliente" class="form-select" required>
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($clientes as $cl): ?>
                    <option value="<?= $cl['id'] ?>"
                        <?= (!empty($contrato) && (int)$contrato['id_cliente'] === (int)$cl['id']) ? 'selected' : '' ?>>
                        <?= esc($cl['razon_social']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Empresa prestataria</label>
                <select name="id_empresa" class="form-select">
                    <option value="">-- Sin configurar --</option>
                    <?php foreach ($empresas as $e): ?>
                    <option value="<?= $e['id_empresa'] ?>"
                        <?= (!empty($contrato) && (int)($contrato['id_empresa'] ?? 0) === (int)$e['id_empresa']) ? 'selected' : '' ?>>
                        <?= esc($e['razon_social']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">La empresa que presta el servicio en este contrato. Determina qué documentación de empresa se exige y su estado habilitado/no habilitado.</div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Denominación <span class="text-danger">*</span></label>
                <input type="text" name="denominacion" class="form-control" maxlength="150"
                       value="<?= esc($contrato['denominacion'] ?? old('denominacion')) ?>" required>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Desde <span class="text-danger">*</span></label>
                    <input type="date" name="fecha_desde" class="form-control"
                           value="<?= esc($contrato['fecha_desde'] ?? old('fecha_desde')) ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Hasta <span class="text-danger">*</span></label>
                    <input type="date" name="fecha_hasta" class="form-control"
                           value="<?= esc($contrato['fecha_hasta'] ?? old('fecha_hasta')) ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Días de aviso <span class="text-danger">*</span></label>
                    <input type="number" name="dias_aviso" class="form-control" min="1"
                           value="<?= esc($contrato['dias_aviso'] ?? old('dias_aviso') ?? 15) ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="3"><?= esc($contrato['descripcion'] ?? old('descripcion')) ?></textarea>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url($contrato ? 'contratos/ver/' . $contrato['id_contrato'] : 'contratos') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Volver
                </a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>
