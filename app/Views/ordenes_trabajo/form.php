<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php $tiposResuelve = array_column($tipos, 'resuelve_servicios', 'id_tipo_ot'); ?>

<div id="pageHelpTitle" class="d-none">Nueva Orden de Trabajo</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-tools"></i></div>
        <div>
            <div class="help-item-title">Servicios a resolver</div>
            <div class="help-item-desc">Solo aparece con tipos preventivos. Elegí uno o más servicios vencidos/en alerta del vehículo — se cierran junto con la OT (fase posterior).</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-speedometer2"></i></div>
        <div>
            <div class="help-item-title">Km / horas de ingreso</div>
            <div class="help-item-desc">Si cargás un valor menor al último registrado para el vehículo, solo un administrador puede guardarlo, completando un motivo.</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-wrench me-2"></i><?= esc($titulo) ?> <small class="text-muted">(<?= esc($numero) ?>)</small></div>
    <div class="card-body">
        <form action="<?= base_url('ordenes-trabajo/guardar') ?>" method="post" id="formOt">
            <?= csrf_field() ?>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Vehículo <span class="text-danger">*</span></label>
                    <select name="id_equipo" id="selEquipo" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($equipos as $e): ?>
                        <option value="<?= $e['id_equipo'] ?>" <?= $id_equipo_preseleccionado == $e['id_equipo'] ? 'selected' : '' ?>><?= esc($e['codigo'] . ' — ' . $e['dominio']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Tipo de OT <span class="text-danger">*</span></label>
                    <select name="id_tipo_ot" id="selTipoOt" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($tipos as $t): ?>
                        <option value="<?= $t['id_tipo_ot'] ?>" data-resuelve="<?= $t['resuelve_servicios'] ?>"><?= esc($t['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Depósito del taller <span class="text-danger">*</span></label>
                    <select name="id_almacen" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($almacenes as $a): ?>
                        <option value="<?= $a['id_almacen'] ?>"><?= esc($a['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Centro de costo <span class="text-danger">*</span></label>
                    <select name="id_centro_costo" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($centros as $c): ?>
                        <option value="<?= $c['id_centro_costo'] ?>"><?= esc($c['tipo_auxiliar'] . ' ' . $c['codigo'] . ' — ' . $c['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Contrato</label>
                    <select name="id_contrato" class="form-select">
                        <option value="">-- Sin contrato / usar el interno --</option>
                        <?php foreach ($contratos as $c): ?>
                        <option value="<?= $c['id_contrato'] ?>" <?= ($id_contrato_sugerido ?? null) == $c['id_contrato'] ? 'selected' : '' ?>><?= esc($c['denominacion'] . ' — ' . $c['razon_social']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Chofer</label>
                    <select name="id_personal_chofer" class="form-select">
                        <option value="">-- Sin chofer --</option>
                        <?php foreach ($choferes as $ch): ?>
                        <option value="<?= $ch['id_personal'] ?>"><?= esc($ch['apellido'] . ', ' . $ch['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Fecha de ingreso</label>
                    <input type="datetime-local" name="fecha_ingreso" class="form-control" value="<?= date('Y-m-d\TH:i') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Km de ingreso</label>
                    <input type="number" name="km_ingreso" step="0.01" min="0" class="form-control">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Horas de ingreso</label>
                    <input type="number" name="hs_ingreso" step="0.01" min="0" class="form-control">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Combustible</label>
                    <select name="combustible" class="form-select">
                        <option value="">-- No registrado --</option>
                        <option value="vacio">Vacío</option>
                        <option value="1/4">1/4</option>
                        <option value="1/2">1/2</option>
                        <option value="3/4">3/4</option>
                        <option value="lleno">Lleno</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Motivo del ajuste de lectura <span class="text-muted">(solo si la lectura es menor a la última registrada)</span></label>
                <input type="text" name="motivo_ajuste_lectura" class="form-control" placeholder="Ej: cambio de tablero">
            </div>

            <div id="bloqueServicios" class="d-none">
                <hr class="my-3">
                <div class="fw-semibold text-muted mb-2" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">Servicios a resolver</div>
                <div id="listaServicios" class="mb-1">
                    <p class="text-muted small mb-0">Elegí un vehículo para ver sus servicios vencidos/en alerta.</p>
                </div>
            </div>

            <hr class="my-3">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Inspección visual</label>
                    <textarea name="inspeccion_visual" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Observaciones</label>
                    <textarea name="observaciones" class="form-control" rows="2"></textarea>
                </div>
            </div>

            <div class="d-flex gap-2 mt-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Abrir OT</button>
                <a href="<?= base_url('ordenes-trabajo') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
const otTiposResuelve = <?= json_encode($tiposResuelve) ?>;
const otUrlServicios  = '<?= base_url('ordenes-trabajo/servicios-del-equipo/') ?>';

const selEquipo       = document.getElementById('selEquipo');
const selTipoOt       = document.getElementById('selTipoOt');
const bloqueServicios = document.getElementById('bloqueServicios');
const listaServicios  = document.getElementById('listaServicios');

function otTipoResuelveServicios() {
    return !!otTiposResuelve[selTipoOt.value];
}

function otCargarServicios() {
    if (!otTipoResuelveServicios()) {
        bloqueServicios.classList.add('d-none');
        listaServicios.innerHTML = '';
        return;
    }
    bloqueServicios.classList.remove('d-none');

    if (!selEquipo.value) {
        listaServicios.innerHTML = '<p class="text-muted small mb-0">Elegí un vehículo para ver sus servicios vencidos/en alerta.</p>';
        return;
    }

    listaServicios.innerHTML = '<p class="text-muted small mb-0">Cargando...</p>';
    fetch(otUrlServicios + selEquipo.value)
        .then(r => r.json())
        .then(data => {
            if (!data.length) {
                listaServicios.innerHTML = '<p class="text-muted small mb-0">Este vehículo no tiene servicios vencidos ni en alerta.</p>';
                return;
            }
            listaServicios.innerHTML = data.map(s => `
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="servicios[]" value="${s.id_servicio}" id="serv${s.id_servicio}">
                    <label class="form-check-label" for="serv${s.id_servicio}">
                        ${s.descripcion} <span class="badge ${s.estado === 'vencido' ? 'bg-danger' : 'bg-warning text-dark'}">${s.estado}</span>
                    </label>
                </div>
            `).join('');
        });
}

selEquipo.addEventListener('change', otCargarServicios);
selTipoOt.addEventListener('change', otCargarServicios);
</script>
<?= $this->endSection() ?>
