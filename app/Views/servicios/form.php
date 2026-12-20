<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none"><?= esc($titulo) ?></div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-rulers"></i></div>
        <div>
            <div class="help-item-title">Tipo de control</div>
            <div class="help-item-desc">Un servicio se controla por Fecha, Kilómetros u Horas de uso. Elegí el que corresponda y completá la lectura base y el intervalo entre mantenimientos.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-speedometer2"></i></div>
        <div>
            <div class="help-item-title">Lectura base e intervalo</div>
            <div class="help-item-desc">La lectura base es el punto de partida (ej: 100.000 km) y el intervalo cada cuánto se repite (ej: cada 10.000 km). El próximo mantenimiento se calcula sumando el intervalo a la lectura actual.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-building"></i></div>
        <div>
            <div class="help-item-title">Proveedor</div>
            <div class="help-item-desc">Activá el switch si el service lo hace un taller o proveedor externo, y buscalo por nombre. Si lo hacés vos mismo, dejalo desactivado.</div>
        </div>
    </div>
</div>

<div class="row justify-content-center">
<div class="col-lg-7">
<div class="card">
    <div class="card-header">
        <i class="bi bi-tools me-2"></i><?= esc($titulo) ?>
    </div>
    <div class="card-body">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <?php
            $action = $servicio
                ? base_url('servicios/actualizar/' . $servicio['id_servicio'])
                : base_url('servicios/guardar');
            $tipo_actual = $servicio['tipo'] ?? old('tipo', 'kilometros');
        ?>

        <form id="formServicio" action="<?= $action ?>" method="post">
            <?= csrf_field() ?>

            <!-- Vehículo -->
            <div class="mb-3">
                <label class="form-label fw-semibold">Vehículo / Equipo <span class="text-danger">*</span></label>
                <select name="id_equipo" class="form-select" required>
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($equipos as $eq): ?>
                    <option value="<?= $eq['id_equipo'] ?>"
                        <?= ($id_equipo == $eq['id_equipo'] || ($servicio['id_equipo'] ?? 0) == $eq['id_equipo']) ? 'selected' : '' ?>>
                        <?= esc($eq['codigo']) ?><?= !empty($eq['dominio']) ? ' (' . $eq['dominio'] . ')' : '' ?>
                        <?= !empty($eq['descripcion']) ? ' — ' . $eq['descripcion'] : '' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Proveedor opcional -->
            <div class="mb-3">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="chkProveedor" role="switch">
                    <label class="form-check-label fw-semibold" for="chkProveedor">
                        ¿Este servicio lo realizó un proveedor?
                    </label>
                </div>
                <div id="wrapBuscadorProv" class="d-none mt-2">
                    <input type="hidden" name="id_proveedor" id="hdnIdProveedor"
                           value="<?= esc($servicio['id_proveedor'] ?? '') ?>">
                    <div class="input-group input-group-sm mb-1">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="inputBuscarProv" class="form-control"
                               placeholder="Escribí el nombre del proveedor..." autocomplete="off">
                    </div>
                    <div id="resultadosProv" class="list-group shadow-sm" style="position:relative;z-index:50"></div>
                    <div id="provSeleccionado" class="d-none mt-2 p-2 rounded border border-primary bg-primary-subtle d-flex justify-content-between align-items-center">
                        <div>
                            <i class="bi bi-building me-1 text-primary"></i>
                            <span id="provNombre" class="fw-semibold"></span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnCambiarProv">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                </div>
            </div>
            <hr class="my-2">

            <!-- Descripción -->
            <div class="mb-3">
                <label class="form-label fw-semibold">Descripción del servicio <span class="text-danger">*</span></label>
                <input type="text" name="descripcion" class="form-control" required
                       placeholder="Ej: Cambio de aceite, Revisión de frenos..."
                       value="<?= esc($servicio['descripcion'] ?? old('descripcion')) ?>">
            </div>

            <!-- Tipo -->
            <div class="mb-3">
                <label class="form-label fw-semibold">Tipo de servicio <span class="text-danger">*</span></label>
                <select name="tipo" id="selTipo" class="form-select" required>
                    <option value="kilometros" <?= $tipo_actual === 'kilometros' ? 'selected' : '' ?>>Por Kilómetros</option>
                    <option value="horas"      <?= $tipo_actual === 'horas'      ? 'selected' : '' ?>>Por Horas de Trabajo</option>
                    <option value="fecha"      <?= $tipo_actual === 'fecha'      ? 'selected' : '' ?>>Por Fecha (días)</option>
                </select>
            </div>

            <hr class="my-3">
            <div class="fw-semibold text-muted mb-3" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">
                Lectura inicial y próximo servicio
            </div>

            <div class="row">
                <!-- Lectura inicial (número: km/hs) -->
                <div class="col-md-4 mb-3" id="grpNum">
                    <label class="form-label fw-semibold" id="lblBase" for="fldBaseNum">Lectura inicial</label>
                    <div class="input-group">
                        <input type="number" name="lectura_base_num" id="fldBaseNum"
                               class="form-control" step="0.01" min="0"
                               value="<?= esc($servicio['lectura_base_num'] ?? old('lectura_base_num')) ?>"
                               placeholder="Ej: 100000">
                        <span class="input-group-text" id="sfxBase">km</span>
                    </div>
                    <div class="invalid-feedback" id="errBaseNum"></div>
                </div>

                <!-- Lectura inicial (fecha) -->
                <div class="col-md-4 mb-3 d-none" id="grpFecha">
                    <label class="form-label fw-semibold" for="fldBaseFecha">Fecha inicial del servicio</label>
                    <input type="date" name="lectura_base_fecha" id="fldBaseFecha"
                           class="form-control"
                           value="<?= esc($servicio['lectura_base_fecha'] ?? old('lectura_base_fecha', date('Y-m-d'))) ?>">
                    <div class="invalid-feedback" id="errBaseFecha"></div>
                </div>

                <!-- Intervalo -->
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold" id="lblIntervalo" for="fldIntervalo">Intervalo (repetir cada)</label>
                    <div class="input-group">
                        <input type="number" name="intervalo" id="fldIntervalo"
                               class="form-control" step="0.01" min="1" required
                               value="<?= esc($servicio['intervalo'] ?? old('intervalo')) ?>"
                               placeholder="Ej: 10000">
                        <span class="input-group-text" id="sfxIntervalo">km</span>
                    </div>
                </div>

                <!-- Próximo servicio (preview calculado) -->
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Próximo servicio</label>
                    <div class="form-control bg-light fw-semibold text-primary" id="proximoPreview">—</div>
                    <div class="form-text">Se calcula automáticamente.</div>
                </div>

                <?php if ($servicio && ($servicio['lectura_actual_num'] !== null || $servicio['lectura_actual_fecha'] !== null)): ?>
                <!-- Lectura actual (info de solo lectura, alineada a la derecha) -->
                <div class="col-md-8 mb-3 ms-auto">
                    <div class="alert alert-info py-2 mb-0 text-end" style="font-size:0.85rem">
                        <i class="bi bi-speedometer2 me-1"></i>
                        <strong>Lectura actual registrada:</strong>
                        <?php if ($servicio['tipo'] === 'fecha'): ?>
                            <?= $servicio['lectura_actual_fecha'] ? date('d/m/Y', strtotime($servicio['lectura_actual_fecha'])) : '—' ?>
                        <?php else: ?>
                            <?= $servicio['lectura_actual_num'] !== null ? number_format((float)$servicio['lectura_actual_num'], 0, ',', '.') . ' ' . ($servicio['tipo'] === 'kilometros' ? 'km' : 'hs') : '—' ?>
                        <?php endif; ?>
                        &mdash; Para actualizarla usá <strong>Cargar Lectura</strong>.
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Guardar
                </button>
                <a href="<?= base_url('servicios') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Volver
                </a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// Configuración inicial desde PHP
const TIPO_INICIAL      = <?= json_encode($tipo_actual) ?>;
const BASE_NUM_INICIAL  = <?= json_encode($servicio['lectura_base_num']    ?? '') ?>;
const BASE_FCH_INICIAL  = <?= json_encode($servicio['lectura_base_fecha']  ?? '') ?>;
const INTV_INICIAL      = <?= json_encode($servicio['intervalo']           ?? '') ?>;
const LECTURA_ACTUAL_NUM = <?= json_encode($servicio['lectura_actual_num']  ?? null) ?>;
const LECTURA_ACTUAL_FCH = <?= json_encode($servicio['lectura_actual_fecha'] ?? null) ?>;

const selTipo       = document.getElementById('selTipo');
const grpNum        = document.getElementById('grpNum');
const grpFecha      = document.getElementById('grpFecha');
const fldBaseNum    = document.getElementById('fldBaseNum');
const fldBaseFecha  = document.getElementById('fldBaseFecha');
const fldIntervalo  = document.getElementById('fldIntervalo');
const lblBase       = document.getElementById('lblBase');
const lblIntervalo  = document.getElementById('lblIntervalo');
const sfxBase       = document.getElementById('sfxBase');
const sfxIntervalo  = document.getElementById('sfxIntervalo');
const preview       = document.getElementById('proximoPreview');

function actualizarTipo() {
    const tipo = selTipo.value;
    if (tipo === 'fecha') {
        grpNum.classList.add('d-none');
        grpFecha.classList.remove('d-none');
        lblIntervalo.textContent = 'Intervalo (repetir cada)';
        sfxIntervalo.textContent = 'días';
    } else {
        grpNum.classList.remove('d-none');
        grpFecha.classList.add('d-none');
        const unidad = tipo === 'kilometros' ? 'km' : 'hs';
        lblBase.textContent      = 'Lectura inicial (' + unidad + ')';
        sfxBase.textContent      = unidad;
        lblIntervalo.textContent = 'Intervalo';
        sfxIntervalo.textContent = unidad;
    }
    calcularProximo();
}

function calcularProximo() {
    const tipo = selTipo.value;
    const intv = parseFloat(fldIntervalo.value || 0);

    if (tipo === 'fecha') {
        const base = fldBaseFecha.value;
        if (!base || !intv) { preview.textContent = '—'; return; }
        const dt = new Date(base + 'T00:00:00');
        dt.setDate(dt.getDate() + Math.round(intv));
        preview.textContent = dt.toLocaleDateString('es-AR', {day:'2-digit', month:'2-digit', year:'numeric'});
    } else {
        const base = parseFloat(fldBaseNum.value || 0);
        if (!base || !intv) { preview.textContent = '—'; return; }
        const prox   = base + intv;
        const unidad = tipo === 'kilometros' ? ' km' : ' hs';
        preview.textContent = prox.toLocaleString('es-AR', {maximumFractionDigits:0}) + unidad;
    }
}

selTipo.addEventListener('change', actualizarTipo);
fldBaseNum.addEventListener('input',   () => { validarLecturaInicial(); calcularProximo(); });
fldBaseFecha.addEventListener('change', () => { validarLecturaInicialFecha(); calcularProximo(); });
fldIntervalo.addEventListener('input',  calcularProximo);

// ── Validación: lectura inicial no puede ser menor a lectura actual ──────────
function validarLecturaInicial() {
    if (LECTURA_ACTUAL_NUM === null) return true;
    const val = parseFloat(fldBaseNum.value);
    if (!isNaN(val) && val < parseFloat(LECTURA_ACTUAL_NUM)) {
        const unidad = selTipo.value === 'kilometros' ? 'km' : 'hs';
        fldBaseNum.classList.add('is-invalid');
        document.getElementById('errBaseNum').textContent =
            'La lectura inicial no puede ser menor a la lectura actual registrada (' +
            parseFloat(LECTURA_ACTUAL_NUM).toLocaleString('es-AR', {maximumFractionDigits:0}) + ' ' + unidad + ').';
        return false;
    }
    fldBaseNum.classList.remove('is-invalid');
    return true;
}

function validarLecturaInicialFecha() {
    if (!LECTURA_ACTUAL_FCH) return true;
    const valFecha = fldBaseFecha.value;
    if (valFecha && valFecha < LECTURA_ACTUAL_FCH) {
        fldBaseFecha.classList.add('is-invalid');
        const d = new Date(LECTURA_ACTUAL_FCH + 'T00:00:00');
        document.getElementById('errBaseFecha').textContent =
            'La fecha inicial no puede ser anterior a la lectura actual registrada (' +
            d.toLocaleDateString('es-AR', {day:'2-digit', month:'2-digit', year:'numeric'}) + ').';
        return false;
    }
    fldBaseFecha.classList.remove('is-invalid');
    return true;
}

// Validar al enviar
document.getElementById('formServicio').addEventListener('submit', function(e) {
    const tipo = selTipo.value;
    const ok = tipo === 'fecha' ? validarLecturaInicialFecha() : validarLecturaInicial();
    if (!ok) e.preventDefault();
});

// Inicializar al cargar
actualizarTipo();

// ── Proveedor opcional ────────────────────────────────────────────
const PROV_INICIAL_ID     = <?= json_encode($servicio['id_proveedor'] ?? null) ?>;
const PROV_INICIAL_NOMBRE = <?= json_encode($servicio['proveedor_nombre'] ?? null) ?>;

const chkProv       = document.getElementById('chkProveedor');
const wrapProv      = document.getElementById('wrapBuscadorProv');
const inputProv     = document.getElementById('inputBuscarProv');
const resultsProv   = document.getElementById('resultadosProv');
const provSel       = document.getElementById('provSeleccionado');
const hdnIdProv     = document.getElementById('hdnIdProveedor');

function seleccionarProveedor(id, nombre) {
    hdnIdProv.value = id;
    document.getElementById('provNombre').textContent = nombre;
    provSel.classList.remove('d-none');
    inputProv.style.display = 'none';
    resultsProv.innerHTML   = '';
}

// Si hay proveedor preseleccionado (edición)
if (PROV_INICIAL_ID && PROV_INICIAL_NOMBRE) {
    chkProv.checked = true;
    wrapProv.classList.remove('d-none');
    fetch('<?= base_url('proveedores/buscar') ?>?q=' + encodeURIComponent(PROV_INICIAL_NOMBRE))
        .then(r => r.json())
        .then(data => {
            const p = data.find(x => x.id_proveedor == PROV_INICIAL_ID);
            if (p) seleccionarProveedor(p.id_proveedor, p.razon_social);
            else {
                document.getElementById('provNombre').textContent  = PROV_INICIAL_NOMBRE;
                provSel.classList.remove('d-none');
                inputProv.style.display = 'none';
            }
        });
}

chkProv.addEventListener('change', function() {
    wrapProv.classList.toggle('d-none', !this.checked);
    if (!this.checked) {
        hdnIdProv.value = '';
        provSel.classList.add('d-none');
        inputProv.style.display = 'block';
        inputProv.value = '';
        resultsProv.innerHTML = '';
    }
});

document.getElementById('btnCambiarProv').addEventListener('click', function() {
    hdnIdProv.value = '';
    provSel.classList.add('d-none');
    inputProv.style.display = 'block';
    inputProv.value = '';
    inputProv.focus();
});

let provTimer;
inputProv.addEventListener('input', function() {
    clearTimeout(provTimer);
    const q = this.value.trim();
    if (q.length < 2) { resultsProv.innerHTML = ''; return; }
    provTimer = setTimeout(() => {
        fetch('<?= base_url('proveedores/buscar') ?>?q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(data => {
                resultsProv.innerHTML = '';
                if (!data.length) {
                    resultsProv.innerHTML = '<div class="list-group-item text-muted small py-2">Sin resultados</div>';
                    return;
                }
                data.forEach(p => {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'list-group-item list-group-item-action py-2';
                    item.innerHTML = `
                        <div class="fw-semibold"><i class="bi bi-building me-1 text-primary"></i>${p.razon_social}</div>`;
                    item.addEventListener('click', () => seleccionarProveedor(p.id_proveedor, p.razon_social));
                    resultsProv.appendChild(item);
                });
            });
    }, 300);
});
</script>
<?= $this->endSection() ?>
