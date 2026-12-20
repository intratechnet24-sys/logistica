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
            $action = $tipo
                ? base_url('tipo-documentaciones/actualizar/' . $tipo['idtipodocumentacion'])
                : base_url('tipo-documentaciones/guardar');
            $manejaVenc = $tipo ? (bool) $tipo['maneja_vencimiento'] : true;
        ?>

        <form action="<?= $action ?>" method="post" id="formTipoDoc">
            <?= csrf_field() ?>

            <div class="row">
                <div class="col-md-5 mb-3">
                    <label class="form-label fw-semibold">Código <span class="text-danger">*</span></label>
                    <?php if ($tipo): ?>
                    <input type="text" class="form-control" value="<?= esc($tipo['codigo']) ?>" disabled>
                    <div class="form-text">El código no se puede cambiar.</div>
                    <?php else: ?>
                    <input type="text" name="codigo" class="form-control text-uppercase" maxlength="20"
                           placeholder="Ej: PERMCIRC" required oninput="this.value=this.value.toUpperCase()">
                    <?php endif; ?>
                </div>
                <div class="col-md-7 mb-3">
                    <label class="form-label fw-semibold">Descripción <span class="text-danger">*</span></label>
                    <input type="text" name="descripcion" class="form-control" maxlength="150"
                           value="<?= esc($tipo['descripcion'] ?? old('descripcion')) ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Titular <span class="text-danger">*</span></label>
                <select name="titular_tipo" class="form-select" required>
                    <option value="">-- Seleccionar --</option>
                    <?php foreach (['vehiculo' => 'Vehículo', 'personal' => 'Personal', 'empresa' => 'Empresa', 'proveedor' => 'Proveedor'] as $val => $label): ?>
                    <option value="<?= $val ?>" <?= (($tipo['titular_tipo'] ?? old('titular_tipo')) === $val) ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="row align-items-end">
                <div class="col-md-5 mb-3">
                    <div class="form-check form-switch mt-4">
                        <input class="form-check-input" type="checkbox" name="maneja_vencimiento" id="manejaVenc" value="1"
                               <?= $manejaVenc ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="manejaVenc">Vence</label>
                    </div>
                </div>
                <div class="col-md-3 mb-3" id="wrapVigencia" style="<?= $manejaVenc ? '' : 'display:none' ?>">
                    <label class="form-label fw-semibold">Vigencia sugerida (meses)</label>
                    <input type="number" name="vigencia_meses" class="form-control" min="1" max="120"
                           value="<?= esc($tipo['vigencia_meses'] ?? old('vigencia_meses') ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Días de preaviso</label>
                    <input type="number" name="dias_preaviso" class="form-control" min="1"
                           value="<?= esc($tipo['dias_preaviso'] ?? old('dias_preaviso') ?? 10) ?>">
                    <div class="form-text">Cuántos días antes del vencimiento pasa a "Por vencer".</div>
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

            <hr>
            <label class="form-label fw-semibold">Datos extra (opcional)</label>
            <div class="form-text mb-2">Campos adicionales que se piden al cargar un documento de este tipo (ej: Aseguradora, N.º de póliza).</div>
            <table class="table table-sm" id="tablaCampos">
                <thead>
                    <tr>
                        <th>Etiqueta</th>
                        <th style="width:140px">Tipo de dato</th>
                        <th style="width:90px" class="text-center">Oblig.</th>
                        <th style="width:40px"></th>
                    </tr>
                </thead>
                <tbody id="filasCampos">
                    <?php foreach ($campos as $i => $c): ?>
                    <tr>
                        <td><input type="text" name="campo_etiqueta[]" class="form-control form-control-sm" value="<?= esc($c['etiqueta']) ?>"></td>
                        <td>
                            <select name="campo_tipo_dato[]" class="form-select form-select-sm">
                                <?php foreach (['texto' => 'Texto', 'numero' => 'Número', 'fecha' => 'Fecha'] as $val => $label): ?>
                                <option value="<?= $val ?>" <?= ($c['tipo_dato'] === $val) ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="text-center"><input type="checkbox" name="campo_obligatorio[]" value="1" <?= !empty($c['obligatorio']) ? 'checked' : '' ?>></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="bi bi-x"></i></button></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="btnAgregarCampo">
                <i class="bi bi-plus-lg me-1"></i>Agregar dato extra
            </button>

            <div class="d-flex gap-2 mt-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url('tipo-documentaciones') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<template id="filaCampoTpl">
    <tr>
        <td><input type="text" name="campo_etiqueta[]" class="form-control form-control-sm"></td>
        <td>
            <select name="campo_tipo_dato[]" class="form-select form-select-sm">
                <option value="texto">Texto</option>
                <option value="numero">Número</option>
                <option value="fecha">Fecha</option>
            </select>
        </td>
        <td class="text-center"><input type="checkbox" name="campo_obligatorio[]" value="1"></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="bi bi-x"></i></button></td>
    </tr>
</template>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.getElementById('manejaVenc')?.addEventListener('change', function() {
    document.getElementById('wrapVigencia').style.display = this.checked ? '' : 'none';
});

document.getElementById('btnAgregarCampo')?.addEventListener('click', function() {
    const tpl = document.getElementById('filaCampoTpl');
    document.getElementById('filasCampos').appendChild(tpl.content.cloneNode(true));
});
</script>
<?= $this->endSection() ?>
