<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $badgeEstadoOS = ['pendiente' => 'bg-secondary', 'en_ejecucion' => 'bg-primary', 'finalizada' => 'bg-success', 'anulada' => 'bg-danger'];
    $labelEstadoOS = ['pendiente' => 'Pendiente', 'en_ejecucion' => 'En ejecución', 'finalizada' => 'Finalizada', 'anulada' => 'Anulada'];
    $transiciones  = [
        'pendiente'    => ['en_ejecucion' => 'Pasar a En ejecución', 'anulada' => 'Anular'],
        'en_ejecucion' => ['pendiente' => 'Volver a Pendiente', 'finalizada' => 'Finalizar', 'anulada' => 'Anular'],
        'finalizada'   => [],
        'anulada'      => [],
    ];
    $soloLectura = $orden && in_array($orden['estado'], ['finalizada', 'anulada'], true);
?>

<div class="mb-3">
    <a href="<?= base_url($orden ? 'contratos/ver/' . $orden['id_contrato'] : 'ordenes-servicio') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
</div>

<div class="row g-3">
<div class="col-lg-8">
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clipboard-check me-2"></i><?= esc($titulo) ?></span>
        <?php if ($orden): ?>
        <span class="badge <?= $badgeEstadoOS[$orden['estado']] ?>"><?= $labelEstadoOS[$orden['estado']] ?></span>
        <?php endif; ?>
    </div>
    <div class="card-body">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <?php
            $action = $orden
                ? base_url('ordenes-servicio/actualizar/' . $orden['id_orden_servicio'])
                : base_url('ordenes-servicio/guardar');
        ?>

        <?php if ($soloLectura): ?>
        <div class="alert alert-secondary py-2 mb-3" style="font-size:0.85rem">
            <i class="bi bi-lock me-1"></i>Esta orden está <?= $labelEstadoOS[$orden['estado']] ?> — es un estado final, los datos quedan de solo lectura.
        </div>
        <?php endif; ?>
        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>
            <fieldset <?= $soloLectura ? 'disabled' : '' ?>>

            <div class="mb-3">
                <label class="form-label fw-semibold">Contrato <span class="text-danger">*</span></label>
                <?php if ($orden): ?>
                    <input type="hidden" name="id_contrato" value="<?= $orden['id_contrato'] ?>">
                    <div class="form-control-plaintext">
                        <strong><?= esc($orden['razon_social']) ?></strong> — <?= esc($orden['contrato_denominacion']) ?>
                        <div class="text-muted small">Vigencia: <?= date('d/m/Y', strtotime($orden['fecha_desde'])) ?> a <?= date('d/m/Y', strtotime($orden['fecha_hasta'])) ?></div>
                    </div>
                <?php else: ?>
                    <select name="id_contrato" class="form-select" id="selContrato" required <?= $soloLectura ? 'disabled' : '' ?>>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($contratos as $co): ?>
                        <option value="<?= $co['id_contrato'] ?>"
                            data-desde="<?= esc($co['fecha_desde'], 'attr') ?>" data-hasta="<?= esc($co['fecha_hasta'], 'attr') ?>"
                            <?= ($contrato_preseleccionado && (int)$contrato_preseleccionado['id_contrato'] === (int)$co['id_contrato']) ? 'selected' : '' ?>>
                            <?= esc($co['razon_social']) ?> — <?= esc($co['denominacion']) ?>
                            (<?= date('d/m/Y', strtotime($co['fecha_desde'])) ?> a <?= date('d/m/Y', strtotime($co['fecha_hasta'])) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text" id="vigenciaContrato"></div>
                <?php endif; ?>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Tipo <span class="text-danger">*</span></label>
                    <select name="id_tipo_orden_servicio" class="form-select" required <?= $soloLectura ? 'disabled' : '' ?>>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($tipos as $t): ?>
                        <option value="<?= $t['id_tipo_orden_servicio'] ?>"
                            <?= (!empty($orden) && (int)$orden['id_tipo_orden_servicio'] === (int)$t['id_tipo_orden_servicio']) ? 'selected' : '' ?>>
                            <?= esc($t['denominacion']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">N° Plan de Viaje (subida)</label>
                    <input type="text" name="nro_plan_viaje" class="form-control" maxlength="50"
                           value="<?= esc($orden['nro_plan_viaje_subida'] ?? $orden['nro_plan_viaje'] ?? old('nro_plan_viaje')) ?>" <?= $soloLectura ? 'disabled' : '' ?>>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Inicio previsto <span class="text-danger">*</span></label>
                    <input type="date" name="fecha_inicio_prevista" id="fechaInicioPrevista" class="form-control"
                           value="<?= esc($orden['fecha_inicio_prevista'] ?? old('fecha_inicio_prevista')) ?>" required <?= $soloLectura ? 'disabled' : '' ?>>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Fin previsto <span class="text-danger">*</span></label>
                    <input type="date" name="fecha_fin_prevista" id="fechaFinPrevista" class="form-control"
                           value="<?= esc($orden['fecha_fin_prevista'] ?? old('fecha_fin_prevista')) ?>" required <?= $soloLectura ? 'disabled' : '' ?>>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Chofer <span class="text-danger">*</span></label>
                    <select name="id_chofer" class="form-select" id="selChofer" required <?= $soloLectura ? 'disabled' : '' ?>>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($choferes as $ch): ?>
                        <option value="<?= $ch['id_personal'] ?>" data-alerta="<?= $ch['alerta_documentacion'] ? '1' : '0' ?>"
                            <?= (!empty($orden) && (int)$orden['id_chofer'] === (int)$ch['id_personal']) ? 'selected' : '' ?>>
                            <?= esc($ch['apellido'] . ', ' . $ch['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="alert alert-warning py-1 px-2 mt-1 mb-0 d-none" id="avisoDocChofer" style="font-size:0.78rem">
                        <i class="bi bi-exclamation-triangle me-1"></i>Este chofer tiene documentación personal vencida o por vencer. Se puede guardar igual.
                    </div>
                    <div class="alert alert-warning py-1 px-2 mt-1 mb-0 d-none" id="avisoDispChofer" style="font-size:0.78rem">
                        <i class="bi bi-exclamation-triangle me-1"></i>Este chofer está en descanso por roster o tiene una novedad en estas fechas. Se puede guardar igual.
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Vehículo <span class="text-danger">*</span></label>
                    <select name="id_equipo" class="form-select" id="selEquipo" required <?= $soloLectura ? 'disabled' : '' ?>>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($equipos as $eq): ?>
                        <option value="<?= $eq['id_equipo'] ?>" data-alerta="<?= $eq['alerta_documentacion'] ? '1' : '0' ?>"
                            <?= (!empty($orden) && (int)$orden['id_equipo'] === (int)$eq['id_equipo']) ? 'selected' : '' ?>>
                            <?= esc($eq['codigo']) ?><?= !empty($eq['dominio']) ? ' — ' . esc($eq['dominio']) : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="alert alert-warning py-1 px-2 mt-1 mb-0 d-none" id="avisoDocEquipo" style="font-size:0.78rem">
                        <i class="bi bi-exclamation-triangle me-1"></i>Este vehículo tiene documentación vencida o por vencer. Se puede guardar igual.
                    </div>
                    <div class="alert alert-warning py-1 px-2 mt-1 mb-0 d-none" id="avisoDispEquipo" style="font-size:0.78rem">
                        <i class="bi bi-exclamation-triangle me-1"></i>Este vehículo ya tiene otra guía en fechas que se cruzan. Se puede guardar igual.
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="2" <?= $soloLectura ? 'disabled' : '' ?>><?= esc($orden['observaciones'] ?? old('observaciones')) ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">N° Factura <span class="text-muted small">(referencia TANGO)</span></label>
                <input type="text" name="nro_factura" class="form-control" maxlength="50"
                       value="<?= esc($orden['nro_factura'] ?? old('nro_factura')) ?>" <?= $soloLectura ? 'disabled' : '' ?>>
            </div>

            </fieldset>

            <?php if (!$soloLectura): ?>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if ($orden): ?>
<!-- Adjuntos del plan de viaje -->
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-paperclip me-2"></i>Adjuntos</div>
    <div class="card-body">
        <?php if (empty($archivos)): ?>
        <div class="text-muted text-center py-2" style="font-size:0.85rem">Sin archivos adjuntos.</div>
        <?php else: ?>
        <ul class="list-group list-group-flush mb-3">
            <?php foreach ($archivos as $a): ?>
            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                <a href="<?= base_url('ordenes-servicio/ver-archivo/' . $a['idarchivo']) ?>" target="_blank" class="text-decoration-none text-truncate" style="max-width:70%" title="<?= esc($a['nombre_original']) ?>">
                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i><?= esc($a['nombre_original']) ?>
                    <?php if (!empty($a['etapa'])): ?><span class="badge bg-light text-dark border ms-1"><?= esc(ucfirst($a['etapa'])) ?></span><?php endif; ?>
                </a>
                <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                   data-url="<?= base_url('ordenes-servicio/eliminar-archivo/' . $a['idarchivo']) ?>"
                   data-mensaje="¿Eliminar este archivo?">
                    <i class="bi bi-trash"></i>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <form action="<?= base_url('ordenes-servicio/subir-archivo/' . $orden['id_orden_servicio']) ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <select name="etapa" class="form-select form-select-sm mb-2">
                <option value="">Sin etapa (otro adjunto)</option>
                <option value="subida">Subida</option>
                <option value="bajada">Bajada</option>
            </select>
            <div class="input-group input-group-sm">
                <input type="file" name="archivo" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-upload"></i></button>
            </div>
            <div class="form-text">JPG, PNG o PDF, hasta 10 MB, sin límite de cantidad.</div>
        </form>
    </div>
</div>
<?php endif; ?>
</div>

<?php if ($orden): ?>
<div class="col-lg-4">
    <div class="card">
        <div class="card-header"><i class="bi bi-arrow-repeat me-2"></i>Estado</div>
        <div class="card-body">
            <p class="mb-3">Estado actual: <span class="badge <?= $badgeEstadoOS[$orden['estado']] ?>"><?= $labelEstadoOS[$orden['estado']] ?></span></p>

            <?php if ($orden['estado'] === 'anulada' && !empty($orden['motivo_anulacion'])): ?>
            <div class="alert alert-danger py-2" style="font-size:0.85rem">
                <strong>Motivo de anulación:</strong> <?= esc($orden['motivo_anulacion']) ?>
            </div>
            <?php endif; ?>

            <?php if ($orden['estado'] === 'finalizada' && !empty($orden['fecha_fin_real'])): ?>
            <div class="alert alert-success py-2" style="font-size:0.85rem">
                Finalizada el <?= date('d/m/Y', strtotime($orden['fecha_fin_real'])) ?>.
            </div>
            <?php endif; ?>

            <?php foreach ($transiciones[$orden['estado']] ?? [] as $destino => $label): ?>
                <?php if ($destino === 'finalizada'): ?>
                <button type="button" class="btn btn-success w-100 mb-2" data-bs-toggle="modal" data-bs-target="#modalFinalizar">
                    <i class="bi bi-check-circle me-1"></i><?= $label ?>
                </button>
                <?php elseif ($destino === 'anulada'): ?>
                <button type="button" class="btn btn-outline-danger w-100 mb-2" data-bs-toggle="modal" data-bs-target="#modalAnular">
                    <i class="bi bi-x-circle me-1"></i><?= $label ?>
                </button>
                <?php else: ?>
                <form action="<?= base_url('ordenes-servicio/cambiar-estado/' . $orden['id_orden_servicio']) ?>" method="post" class="mb-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="estado" value="<?= $destino ?>">
                    <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-arrow-repeat me-1"></i><?= $label ?></button>
                </form>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if (empty($transiciones[$orden['estado']])): ?>
            <div class="text-muted small">Este es un estado final, no admite más cambios.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Finalizar -->
<div class="modal fade" id="modalFinalizar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= base_url('ordenes-servicio/cambiar-estado/' . $orden['id_orden_servicio']) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="estado" value="finalizada">
                <div class="modal-header">
                    <h6 class="modal-title">Finalizar orden de servicio</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Fecha de fin real <span class="text-danger">*</span></label>
                        <input type="date" name="fecha_fin_real" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">N° Plan de Viaje (bajada) <span class="text-danger">*</span></label>
                        <input type="text" name="nro_plan_viaje_bajada" class="form-control" maxlength="50" required>
                    </div>
                    <div class="form-text">También hace falta tener subido al menos un archivo marcado como "Bajada" en Adjuntos (arriba) antes de finalizar.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Finalizar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Anular -->
<div class="modal fade" id="modalAnular" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= base_url('ordenes-servicio/cambiar-estado/' . $orden['id_orden_servicio']) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="estado" value="anulada">
                <div class="modal-header">
                    <h6 class="modal-title">Anular orden de servicio</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-semibold">Motivo <span class="text-danger">*</span></label>
                    <textarea name="motivo_anulacion" class="form-control" rows="2" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" class="btn btn-danger">Anular</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
const selEquipo = document.getElementById('selEquipo');
const avisoDoc  = document.getElementById('avisoDocEquipo');
function actualizarAvisoDoc() {
    if (!selEquipo || !avisoDoc) return;
    const opt = selEquipo.options[selEquipo.selectedIndex];
    avisoDoc.classList.toggle('d-none', !opt || opt.dataset.alerta !== '1');
}
selEquipo?.addEventListener('change', actualizarAvisoDoc);
actualizarAvisoDoc();

const selChofer    = document.getElementById('selChofer');
const avisoDocChof = document.getElementById('avisoDocChofer');
function actualizarAvisoDocChofer() {
    if (!selChofer || !avisoDocChof) return;
    const opt = selChofer.options[selChofer.selectedIndex];
    avisoDocChof.classList.toggle('d-none', !opt || opt.dataset.alerta !== '1');
}
selChofer?.addEventListener('change', actualizarAvisoDocChofer);
actualizarAvisoDocChofer();

// Reglas 4-5 (Novedades/Disponibilidad): avisos no bloqueantes que dependen
// de las fechas elegidas en este mismo formulario, recalculados por AJAX.
const avisoDispChofer = document.getElementById('avisoDispChofer');
const avisoDispEquipo = document.getElementById('avisoDispEquipo');
const fechaInicioPrevista = document.getElementById('fechaInicioPrevista');
const fechaFinPrevista    = document.getElementById('fechaFinPrevista');
let timeoutChequeoDisp = null;

function chequearDisponibilidad() {
    if (!fechaInicioPrevista || !fechaInicioPrevista.value) return;

    const params = new URLSearchParams({
        id_chofer: selChofer?.value || '',
        id_equipo: selEquipo?.value || '',
        fecha_inicio_prevista: fechaInicioPrevista.value,
        fecha_fin_prevista: fechaFinPrevista?.value || fechaInicioPrevista.value,
        id_orden_servicio: '<?= $orden['id_orden_servicio'] ?? '' ?>',
    });

    fetch('<?= base_url('ordenes-servicio/chequear-disponibilidad') ?>?' + params.toString())
        .then(r => r.json())
        .then(data => {
            avisoDispChofer?.classList.toggle('d-none', !data.avisoChofer);
            avisoDispEquipo?.classList.toggle('d-none', !data.avisoEquipo);
        })
        .catch(() => {});
}

function programarChequeoDisponibilidad() {
    clearTimeout(timeoutChequeoDisp);
    timeoutChequeoDisp = setTimeout(chequearDisponibilidad, 300);
}

[selChofer, selEquipo, fechaInicioPrevista, fechaFinPrevista].forEach(el => {
    el?.addEventListener('change', programarChequeoDisponibilidad);
});
chequearDisponibilidad();

const selContrato = document.getElementById('selContrato');
const vigDiv       = document.getElementById('vigenciaContrato');
function actualizarVigencia() {
    if (!selContrato || !vigDiv) return;
    const opt = selContrato.options[selContrato.selectedIndex];
    if (opt && opt.value) {
        vigDiv.textContent = 'Las fechas de la orden tienen que caer entre ' + opt.dataset.desde + ' y ' + opt.dataset.hasta + '.';
    } else {
        vigDiv.textContent = '';
    }
}
selContrato?.addEventListener('change', actualizarVigencia);
actualizarVigencia();
</script>
<?= $this->endSection() ?>
