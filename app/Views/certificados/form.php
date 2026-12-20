<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<!-- Ayuda de página -->
<div id="pageHelpTitle" class="d-none">Formulario de Certificado</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-gear"></i></div>
        <div>
            <div class="help-item-title">Accesorio / Componente</div>
            <div class="help-item-desc">Seleccioná el accesorio o componente al que corresponde este certificado. Si no aparece en la lista, primero registralo en "Accesorios / Componentes".</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-file-earmark-check"></i></div>
        <div>
            <div class="help-item-title">Número de Certificado</div>
            <div class="help-item-desc">El código o número que identifica el certificado en el documento oficial. Ej: CERT-2024-001.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-building"></i></div>
        <div>
            <div class="help-item-title">Entidad Certificadora</div>
            <div class="help-item-desc">La empresa, organismo o laboratorio que emitió el certificado. Ej: "INTI", "Laboratorio XYZ S.A.".</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-calendar-range"></i></div>
        <div>
            <div class="help-item-title">Fechas de emisión y vencimiento</div>
            <div class="help-item-desc">La fecha de vencimiento es la más importante: el sistema genera alertas automáticas 30 días antes de que expire.</div>
        </div>
    </div>
</div>

<div class="row justify-content-center">
<div class="col-lg-7">
<div class="card">
    <div class="card-header">
        <i class="bi bi-patch-check me-2"></i><?= esc($titulo) ?>
    </div>
    <div class="card-body">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger">
            <?= $validation->listErrors() ?>
        </div>
        <?php endif; ?>

        <?php
            $action = $certificado
                ? base_url('certificados/actualizar/'.$certificado['id_certificado'])
                : base_url('certificados/guardar');
        ?>

        <?php if ($componente): ?>
        <div class="alert alert-info d-flex align-items-center gap-2 mb-4" style="font-size:0.88rem">
            <i class="bi bi-info-circle fs-5"></i>
            <div>
                Accesorio / Componente: <strong><?= esc($componente['tipo_nombre'] ?? '—') ?></strong> &mdash;
                Seccion: <strong><?= esc($componente['seccion_nombre'] ?? '—') ?></strong>
            </div>
        </div>
        <?php endif; ?>

        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Accesorio / Componente <span class="text-danger">*</span></label>
                <select name="id_componente" class="form-select" required>
                    <option value="">-- Seleccionar accesorio / componente --</option>
                    <?php foreach ($componentes as $comp): ?>
                    <option value="<?= $comp['id_componente'] ?>"
                        <?= (($certificado['id_componente'] ?? $id_componente) == $comp['id_componente']) ? 'selected' : '' ?>>
                        <?= esc($comp['codigo']) ?> — <?= esc($comp['tipo_nombre'] ?? '—') ?> / <?= esc($comp['seccion_nombre'] ?? '—') ?>
                        (Vence: <?= date('d/m/Y', strtotime($comp['fecha_vencimiento'])) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Numero de Certificado <span class="text-danger">*</span>
                    <i class="bi bi-info-circle text-muted ms-1" style="font-size:0.8rem"
                       data-bs-toggle="tooltip" title="Código del documento oficial. Ej: CERT-2024-001"></i>
                </label>
                <input type="text"
                       name="numero_certificado"
                       class="form-control"
                       placeholder="Ej: CERT-2024-001"
                       value="<?= esc($certificado['numero_certificado'] ?? old('numero_certificado')) ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Entidad Certificadora <span class="text-danger">*</span></label>
                <input type="text"
                       name="entidad_certificadora"
                       class="form-control"
                       placeholder="Ej: Laboratorio XYZ S.A."
                       value="<?= esc($certificado['entidad_certificadora'] ?? old('entidad_certificadora')) ?>"
                       required>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Fecha de Emision <span class="text-danger">*</span></label>
                    <input type="date"
                           name="fecha_emision"
                           class="form-control"
                           value="<?= esc($certificado['fecha_emision'] ?? old('fecha_emision')) ?>"
                           required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Fecha de Vencimiento <span class="text-danger">*</span>
                        <i class="bi bi-info-circle text-muted ms-1" style="font-size:0.8rem"
                           data-bs-toggle="tooltip" title="Se generarán alertas automáticas 30 días antes del vencimiento."></i>
                    </label>
                    <input type="date"
                           name="fecha_vencimiento"
                           class="form-control"
                           value="<?= esc($certificado['fecha_vencimiento'] ?? old('fecha_vencimiento')) ?>"
                           required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Observaciones</label>
                <textarea name="observaciones"
                          class="form-control"
                          rows="3"
                          placeholder="Notas adicionales sobre el certificado..."><?= esc($certificado['observaciones'] ?? old('observaciones')) ?></textarea>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Guardar
                </button>
                <a href="<?= base_url('certificados') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Volver
                </a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>
