<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<style>
.param-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1rem 1.25rem;
    margin-bottom: 0.75rem;
    position: relative;
}
.param-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,.08); }
.param-card .drag-handle {
    cursor: grab;
    color: #94a3b8;
    font-size: 1.1rem;
    margin-right: 0.5rem;
}
.param-type-badge {
    font-size: 0.72rem;
    padding: 0.2rem 0.55rem;
    border-radius: 20px;
    background: #f1f5f9;
    color: #64748b;
}
.opciones-list .opcion-item { display: flex; gap: 0.4rem; align-items: center; margin-bottom: 0.4rem; }
.opciones-list .opcion-item input { flex: 1; }
.section-divider {
    border: none;
    border-top: 2px solid #f1f5f9;
    margin: 1.5rem 0;
}
#addParam {
    border: 2px dashed #cbd5e1;
    background: #f8fafc;
    color: #64748b;
    border-radius: 12px;
    padding: 0.75rem;
    width: 100%;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all .2s;
}
#addParam:hover { border-color: #f05010; color: #f05010; background: #fff8f5; }
</style>

<div id="pageHelpTitle" class="d-none"><?= esc($titulo) ?></div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-circle"></i></div>
        <div>
            <div class="help-item-title">Agregar parámetro</div>
            <div class="help-item-desc">Cada parámetro es una pregunta del checklist. Elegí el tipo (respuesta corta, párrafo, opción múltiple, casillas, desplegable, escala lineal, fecha, hora o kilometraje) desde el combo.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-speedometer2"></i></div>
        <div>
            <div class="help-item-title">Parámetro "Kilometraje"</div>
            <div class="help-item-desc">Si un conductor carga un valor en un parámetro de tipo Kilometraje al completar el checklist, ese valor actualiza automáticamente la lectura de los servicios por km del vehículo.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-toggles"></i></div>
        <div>
            <div class="help-item-title">Obligatorio / Foto / Observación</div>
            <div class="help-item-desc">"Obligatorio" exige completar la pregunta. "Permitir foto" y "Permite observación" habilitan esos campos extra al responder.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-save"></i></div>
        <div>
            <div class="help-item-title">Guardar cambios</div>
            <div class="help-item-desc">Al guardar se reemplazan todos los parámetros del checklist por los que están cargados en esta pantalla en ese momento.</div>
        </div>
    </div>
</div>

<a href="<?= base_url('checklists') ?>" class="btn btn-sm btn-outline-secondary mb-3">
    <i class="bi bi-arrow-left me-1"></i>Volver
</a>

<?php if (isset($validation)): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <?= $validation->listErrors() ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<form id="formChecklist" method="post"
      action="<?= base_url($checklist ? 'checklists/actualizar/'.$checklist['id'] : 'checklists/guardar') ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="parametros_json" id="parametros_json">

    <!-- Encabezado del checklist -->
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-clipboard-check me-2"></i>Datos del Checklist</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Código <span class="text-danger">*</span></label>
                    <input type="text" name="codigo" class="form-control"
                           value="<?= esc($checklist['codigo'] ?? '') ?>"
                           placeholder="Ej: CHK-01" maxlength="30" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" name="nombre" class="form-control"
                           value="<?= esc($checklist['nombre'] ?? '') ?>"
                           placeholder="Ej: Control diario del vehículo" maxlength="150" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Descripción</label>
                    <input type="text" name="descripcion" class="form-control"
                           value="<?= esc($checklist['descripcion'] ?? '') ?>"
                           placeholder="Opcional">
                </div>
            </div>
        </div>
    </div>

    <!-- Constructor de parámetros -->
    <div class="card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between">
            <span><i class="bi bi-list-ul me-2"></i>Parámetros</span>
            <span class="text-muted small" id="paramCount">0 parámetros</span>
        </div>
        <div class="card-body">
            <div id="paramList"></div>
            <button type="button" id="addParam">
                <i class="bi bi-plus-circle me-2"></i>Agregar parámetro
            </button>
        </div>
    </div>

    <div class="d-flex gap-2 justify-content-end">
        <a href="<?= base_url('checklists') ?>" class="btn btn-outline-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1"></i><?= $checklist ? 'Guardar cambios' : 'Crear Checklist' ?>
        </button>
    </div>
</form>

<!-- Template de una tarjeta de parámetro -->
<template id="paramTemplate">
    <div class="param-card" data-index="">
        <div class="d-flex align-items-start gap-2 mb-2">
            <i class="bi bi-grip-vertical drag-handle mt-1"></i>
            <div class="flex-grow-1">
                <input type="text" class="form-control form-control-lg mb-2 param-nombre"
                       placeholder="Nombre del parámetro" style="font-weight:600;border:none;border-bottom:2px solid #e2e8f0;border-radius:0;padding-left:0;box-shadow:none">
                <select class="form-select form-select-sm param-tipo" style="max-width:260px">
                    <option value="texto_corto">Respuesta corta</option>
                    <option value="parrafo">Párrafo</option>
                    <option value="opcion_multiple">Opción múltiple (radio)</option>
                    <option value="casillas">Casillas de verificación</option>
                    <option value="desplegable">Desplegable</option>
                    <option value="escala_lineal">Escala lineal</option>
                    <option value="fecha">Fecha</option>
                    <option value="hora">Hora</option>
                    <option value="kilometraje">Kilometraje (actualiza servicios)</option>
                </select>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger param-remove" title="Eliminar">
                <i class="bi bi-trash"></i>
            </button>
        </div>

        <!-- Preview del tipo de pregunta -->
        <div class="param-preview mt-2 ps-4">
            <input type="text" class="form-control form-control-sm" disabled placeholder="Respuesta corta" style="max-width:320px">
        </div>

        <!-- Opciones (para opcion_multiple, casillas, desplegable) -->
        <div class="param-opciones-wrap mt-2 ps-4 d-none">
            <div class="opciones-list"></div>
            <button type="button" class="btn btn-sm btn-outline-secondary btn-add-opcion mt-1">
                <i class="bi bi-plus me-1"></i>Agregar opción
            </button>
        </div>

        <!-- Escala lineal -->
        <div class="param-escala-wrap mt-2 ps-4 d-none">
            <div class="d-flex align-items-center gap-2">
                <label class="small text-muted">Mínimo:</label>
                <input type="number" class="form-control form-control-sm param-escala-min" value="1" min="0" max="9" style="width:70px">
                <label class="small text-muted">Máximo:</label>
                <input type="number" class="form-control form-control-sm param-escala-max" value="5" min="1" max="10" style="width:70px">
            </div>
        </div>

        <hr class="section-divider">
        <!-- Opciones extra -->
        <div class="d-flex align-items-center gap-4 ps-4 flex-wrap" style="font-size:.85rem">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input param-requerido" type="checkbox" role="switch">
                <label class="form-check-label">Obligatorio</label>
            </div>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input param-foto" type="checkbox" role="switch">
                <label class="form-check-label"><i class="bi bi-camera me-1"></i>Permitir foto</label>
            </div>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input param-obs" type="checkbox" role="switch">
                <label class="form-check-label"><i class="bi bi-chat-left-text me-1"></i>Permite observación</label>
            </div>
        </div>
    </div>
</template>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const existingParams = <?= json_encode($parametros ?? []) ?>;

const PREVIEWS = {
    texto_corto:    '<input type="text" class="form-control form-control-sm" disabled placeholder="Respuesta corta" style="max-width:320px">',
    parrafo:        '<textarea class="form-control form-control-sm" disabled placeholder="Párrafo de texto" rows="2" style="max-width:420px"></textarea>',
    opcion_multiple:'<div class="text-muted small"><i class="bi bi-record-circle me-1"></i>Opción 1 &nbsp;<i class="bi bi-record-circle me-1"></i>Opción 2</div>',
    casillas:       '<div class="text-muted small"><i class="bi bi-check2-square me-1"></i>Opción 1 &nbsp;<i class="bi bi-check2-square me-1"></i>Opción 2</div>',
    desplegable:    '<select class="form-select form-select-sm" disabled style="max-width:220px"><option>Seleccioná una opción</option></select>',
    escala_lineal:  '<div class="text-muted small">1 — 2 — 3 — 4 — 5</div>',
    fecha:          '<input type="date" class="form-control form-control-sm" disabled style="max-width:180px">',
    hora:           '<input type="time" class="form-control form-control-sm" disabled style="max-width:160px">',
    kilometraje:    '<input type="number" class="form-control form-control-sm" disabled placeholder="Ej: 45000" style="max-width:220px"><div class="form-text">Actualiza automáticamente los servicios por km del vehículo.</div>',
};

const TIPO_NEEDS_OPTIONS = ['opcion_multiple','casillas','desplegable'];

const paramList = document.getElementById('paramList');
let paramCount = 0;

function updateCount() {
    document.getElementById('paramCount').textContent = paramList.children.length + ' parámetro' + (paramList.children.length !== 1 ? 's' : '');
}

function addOpcionItem(lista, valor = '') {
    const div = document.createElement('div');
    div.className = 'opcion-item';
    div.innerHTML = `<i class="bi bi-circle text-muted" style="font-size:.85rem"></i>
        <input type="text" class="form-control form-control-sm param-opcion" value="${valor.replace(/"/g,'&quot;')}" placeholder="Opción">
        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 remove-opcion" style="font-size:.7rem"><i class="bi bi-x"></i></button>`;
    div.querySelector('.remove-opcion').addEventListener('click', () => div.remove());
    lista.appendChild(div);
}

function buildCard(data = {}) {
    const tmpl  = document.getElementById('paramTemplate');
    const clone = tmpl.content.cloneNode(true);
    const card  = clone.querySelector('.param-card');
    const tipo  = data.tipo || 'texto_corto';

    card.querySelector('.param-nombre').value = data.nombre || '';
    card.querySelector('.param-tipo').value   = tipo;
    if (data.requerido)           card.querySelector('.param-requerido').checked = true;
    if (data.permite_foto)        card.querySelector('.param-foto').checked = true;
    if (data.permite_observacion) card.querySelector('.param-obs').checked = true;
    if (data.escala_min != null)  card.querySelector('.param-escala-min').value = data.escala_min;
    if (data.escala_max != null)  card.querySelector('.param-escala-max').value = data.escala_max;

    // Preview
    card.querySelector('.param-preview').innerHTML = PREVIEWS[tipo] || '';

    // Opciones
    const opcsWrap  = card.querySelector('.param-opciones-wrap');
    const escWrap   = card.querySelector('.param-escala-wrap');
    const opcsList  = card.querySelector('.opciones-list');
    const addOpcion = card.querySelector('.btn-add-opcion');

    function toggleUI(t) {
        card.querySelector('.param-preview').innerHTML = PREVIEWS[t] || '';
        opcsWrap.classList.toggle('d-none', !TIPO_NEEDS_OPTIONS.includes(t));
        escWrap.classList.toggle('d-none', t !== 'escala_lineal');
    }
    toggleUI(tipo);

    card.querySelector('.param-tipo').addEventListener('change', function() { toggleUI(this.value); });

    if (data.opciones && Array.isArray(data.opciones)) {
        data.opciones.forEach(op => addOpcionItem(opcsList, op));
    }
    if (!data.opciones || !data.opciones.length) {
        ['Opción 1', 'Opción 2'].forEach(op => addOpcionItem(opcsList, op));
    }
    addOpcion.addEventListener('click', () => addOpcionItem(opcsList, ''));

    card.querySelector('.param-remove').addEventListener('click', () => { card.remove(); updateCount(); });

    return card;
}

function addParam(data = {}) {
    const card = buildCard(data);
    paramList.appendChild(card);
    updateCount();
}

// Cargar parámetros existentes o iniciar con uno vacío
if (existingParams.length > 0) {
    existingParams.forEach(p => addParam(p));
} else {
    addParam();
}

document.getElementById('addParam').addEventListener('click', () => addParam());

// Serializar antes de enviar
document.getElementById('formChecklist').addEventListener('submit', function(e) {
    const params = [];
    paramList.querySelectorAll('.param-card').forEach(card => {
        const tipo = card.querySelector('.param-tipo').value;
        const opciones = [...card.querySelectorAll('.param-opcion')].map(i => i.value.trim()).filter(Boolean);
        params.push({
            nombre:              card.querySelector('.param-nombre').value.trim(),
            tipo:                tipo,
            opciones:            opciones,
            escala_min:          parseInt(card.querySelector('.param-escala-min').value) || 1,
            escala_max:          parseInt(card.querySelector('.param-escala-max').value) || 5,
            requerido:           card.querySelector('.param-requerido').checked ? 1 : 0,
            permite_foto:        card.querySelector('.param-foto').checked ? 1 : 0,
            permite_observacion: card.querySelector('.param-obs').checked ? 1 : 0,
        });
    });
    document.getElementById('parametros_json').value = JSON.stringify(params);
});
</script>
<?= $this->endSection() ?>
