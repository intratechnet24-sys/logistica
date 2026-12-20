<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $idTitularCol = match ($titularTipo) {
        'personal'  => 'id_personal',
        'proveedor' => 'id_proveedor',
        default     => 'id_empresa',
    };
    $rutaIndice = match ($titularTipo) {
        'personal'  => 'personal',
        'proveedor' => 'proveedores',
        default     => 'empresas',
    };
    $nombreTitular = $titularTipo === 'personal'
        ? esc($titular['apellido'] . ', ' . $titular['nombre'])
        : esc($titular['razon_social']);
?>

<div class="row justify-content-center">
<div class="col-lg-7">
<div class="card">
    <div class="card-header"><i class="bi bi-file-earmark-plus me-2"></i><?= esc($titulo) ?> — <?= $nombreTitular ?></div>
    <div class="card-body">

        <?php if ($anterior): ?>
        <div class="alert alert-secondary py-2" style="font-size:.85rem">
            <i class="bi bi-arrow-repeat me-1"></i>Reemplaza a: <strong><?= esc($anterior['tipo_descripcion']) ?></strong>
            cargado el <?= date('d/m/Y', strtotime($anterior['fecha'])) ?>
            <?= $anterior['fecha_vencimiento'] ? ' (vencía ' . date('d/m/Y', strtotime($anterior['fecha_vencimiento'])) . ')' : '' ?>.
            El anterior queda en el historial, no se borra.
        </div>

        <form action="<?= base_url('documentos-titular/renovar/' . $anterior['iddocumentacion']) ?>" method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Tipo</label>
                <input type="text" class="form-control" value="<?= esc($anterior['tipo_descripcion']) ?>" disabled>
            </div>
        <?php else: ?>
        <form action="<?= base_url('documentos-titular/guardar') ?>" method="post" id="formNuevoDoc">
            <?= csrf_field() ?>
            <input type="hidden" name="titular_tipo" value="<?= esc($titularTipo) ?>">
            <input type="hidden" name="id_titular" value="<?= (int) $titular[$idTitularCol] ?>">

            <div class="mb-3">
                <label class="form-label fw-semibold">Tipo de documento <span class="text-danger">*</span></label>
                <?php if (empty($tipos)): ?>
                <div class="alert alert-warning py-2" style="font-size:.85rem">
                    No hay tipos de documento disponibles para cargar — ya tiene todos los tipos vigentes, o no hay tipos de "<?= esc($titularTipo) ?>" configurados en <a href="<?= base_url('tipo-documentaciones') ?>" target="_blank">Tipos de Documentación</a>.
                </div>
                <?php else: ?>
                <select name="idtipodocumentacion" id="selTipoDoc" class="form-select" required>
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($tipos as $t): ?>
                    <option value="<?= $t['idtipodocumentacion'] ?>" data-vence="<?= $t['maneja_vencimiento'] ? '1' : '0' ?>">
                        <?= esc($t['descripcion']) ?><?= $t['maneja_vencimiento'] ? '' : ' (no vence)' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
            </div>
        <?php endif; ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Fecha de emisión <span class="text-danger">*</span></label>
                    <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Fecha de vencimiento<?= !empty($manejaVencimiento) ? ' <span class="text-danger">*</span>' : '' ?></label>
                    <input type="date" name="fecha_vencimiento" class="form-control" <?= !empty($manejaVencimiento) ? 'required' : '' ?>>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="2"></textarea>
            </div>

            <?php
                $valoresPorCampo = [];
                foreach (($valoresAnterior ?? []) as $vc) { $valoresPorCampo[(int) $vc['idcampo']] = $vc['valor']; }
            ?>
            <div id="camposExtra">
                <?php foreach ($campos as $c): ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold"><?= esc($c['etiqueta']) ?><?= $c['obligatorio'] ? ' <span class="text-danger">*</span>' : '' ?></label>
                    <input type="<?= $c['tipo_dato'] === 'numero' ? 'number' : ($c['tipo_dato'] === 'fecha' ? 'date' : 'text') ?>"
                           name="campo_<?= $c['idcampo'] ?>" class="form-control"
                           value="<?= esc($valoresPorCampo[(int) $c['idcampo']] ?? '') ?>"
                           <?= $c['obligatorio'] ? 'required' : '' ?>>
                    <?php if (isset($valoresPorCampo[(int) $c['idcampo']])): ?>
                    <div class="form-text">Valor anterior precargado — se puede editar antes de guardar la renovación.</div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <div id="avisoVencObligatorio" class="alert alert-warning py-2 <?= !empty($manejaVencimiento) ? '' : 'd-none' ?>" style="font-size:.85rem">
                <i class="bi bi-exclamation-triangle me-1"></i>Este tipo de documento vence: la fecha de vencimiento es obligatoria.
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url($rutaIndice . '/' . $titular[$idTitularCol] . '/documentos') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>
<?php if (!$anterior && !empty($tipos)): ?>
<?= $this->section('scripts') ?>
<script>
// Datos extra por tipo + si vence o no, para mostrarlos dinámicamente al
// elegir el tipo (evita una pantalla/paso aparte solo para esto).
const camposPorTipo = <?= json_encode($camposPorTipo) ?>;

const selTipoDoc   = document.getElementById('selTipoDoc');
const camposExtra  = document.getElementById('camposExtra');
const inputVenc    = document.querySelector('input[name="fecha_vencimiento"]');
const avisoVenc    = document.getElementById('avisoVencObligatorio');

function tipoDatoHtml(tipoDato) {
    if (tipoDato === 'numero') return 'number';
    if (tipoDato === 'fecha')  return 'date';
    return 'text';
}

selTipoDoc?.addEventListener('change', function() {
    const opt    = this.options[this.selectedIndex];
    const vence  = opt?.dataset.vence === '1';
    const idTipo = this.value;

    inputVenc.required = vence;
    avisoVenc.classList.toggle('d-none', !vence);

    camposExtra.innerHTML = '';
    const campos = camposPorTipo[idTipo] || [];
    campos.forEach(function(c) {
        const div = document.createElement('div');
        div.className = 'mb-3';
        div.innerHTML = '<label class="form-label fw-semibold">' + c.etiqueta +
            (c.obligatorio == 1 ? ' <span class="text-danger">*</span>' : '') + '</label>' +
            '<input type="' + tipoDatoHtml(c.tipo_dato) + '" name="campo_' + c.idcampo +
            '" class="form-control"' + (c.obligatorio == 1 ? ' required' : '') + '>';
        camposExtra.appendChild(div);
    });
});
</script>
<?= $this->endSection() ?>
<?php endif; ?>
