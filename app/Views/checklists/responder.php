<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<style>
.param-block {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.25rem;
    margin-bottom: 1rem;
}
.param-block.requerido { border-left: 4px solid #f05010; }
.param-label { font-weight: 600; font-size: 1rem; margin-bottom: 0.75rem; }
.escala-options { display: flex; gap: 0.5rem; flex-wrap: wrap; }
.escala-options label {
    display: flex; flex-direction: column; align-items: center;
    cursor: pointer; gap: 0.25rem;
}
.escala-options input[type=radio] { display: none; }
.escala-options .escala-btn {
    width: 42px; height: 42px;
    border-radius: 50%;
    border: 2px solid #e2e8f0;
    display: flex; align-items: center; justify-content: center;
    font-weight: 600; color: #64748b;
    transition: all .2s;
}
.escala-options input[type=radio]:checked + .escala-btn {
    background: #f05010; border-color: #f05010; color: #fff;
}
.escala-options label:hover .escala-btn { border-color: #f05010; color: #f05010; }

/* Foto */
.foto-area { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; margin-top: 0.5rem; }
.btn-foto-camara {
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    gap: 0.25rem;
    width: 80px; height: 72px;
    border: 2px dashed #cbd5e1;
    border-radius: 12px;
    background: #f8fafc;
    color: #64748b;
    cursor: pointer;
    font-size: 0.7rem;
    transition: all .2s;
    text-align: center;
}
.btn-foto-camara i { font-size: 1.5rem; }
.btn-foto-camara:hover { border-color: #f05010; color: #f05010; background: #fff8f5; }
.foto-thumb-wrap { position: relative; display: inline-block; }
.foto-thumb {
    width: 80px; height: 72px;
    object-fit: cover;
    border-radius: 12px;
    border: 2px solid #e2e8f0;
    display: none;
}
.btn-foto-quitar {
    position: absolute; top: -6px; right: -6px;
    width: 22px; height: 22px;
    border-radius: 50%;
    background: #ef4444;
    color: #fff;
    border: none;
    font-size: 0.7rem;
    display: none;
    align-items: center; justify-content: center;
    cursor: pointer;
    z-index: 1;
}
</style>

<a href="<?= base_url('circuitos') ?>" class="btn btn-sm btn-outline-secondary mb-3">
    <i class="bi bi-arrow-left me-1"></i>Volver a Circuitos
</a>

<!-- Encabezado -->
<div class="card mb-3" style="border-left:4px solid #f05010">
    <div class="card-body py-2 px-3">
        <div class="row g-2">
            <div class="col-6 col-sm-3">
                <div class="text-muted small">Checklist</div>
                <div class="fw-semibold small"><?= esc($checklist['codigo']) ?> — <?= esc($checklist['nombre']) ?></div>
            </div>
            <div class="col-6 col-sm-3">
                <div class="text-muted small">Vehículo</div>
                <div class="fw-semibold small">
                    <?= esc($equipo['codigo']) ?>
                    <?php if (!empty($equipo['dominio'])): ?>
                    <span class="badge bg-dark ms-1"><?= esc($equipo['dominio']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-6 col-sm-3">
                <div class="text-muted small">Conductor</div>
                <div class="fw-semibold small"><?= esc(session('nombre') . ' ' . session('apellido')) ?></div>
            </div>
            <div class="col-6 col-sm-3">
                <div class="text-muted small">Fecha y hora</div>
                <div class="fw-semibold small" id="fechaHoraDisplay">—</div>
            </div>
        </div>
    </div>
</div>

<form method="post" action="<?= base_url('checklists/guardar-respuesta') ?>" enctype="multipart/form-data" id="checklistForm">
    <?= csrf_field() ?>
    <input type="hidden" name="checklist_id" value="<?= $checklist['id'] ?>">
    <input type="hidden" name="id_equipo"    value="<?= $equipo['id_equipo'] ?>">
    <input type="hidden" name="fecha_hora"   id="fechaHoraInput">

    <?php if (empty($parametros)): ?>
    <div class="alert alert-warning">Este checklist no tiene parámetros configurados.</div>
    <?php else: ?>

    <?php foreach ($parametros as $p): ?>
    <div class="param-block <?= $p['requerido'] ? 'requerido' : '' ?>">
        <div class="param-label">
            <?= esc($p['nombre']) ?>
            <?php if ($p['requerido']): ?><span class="text-danger ms-1">*</span><?php endif; ?>
        </div>

        <?php switch ($p['tipo']):
            case 'texto_corto': ?>
            <input type="text" name="item[<?= $p['id'] ?>]" class="form-control"
                   <?= $p['requerido'] ? 'required' : '' ?> placeholder="Respuesta corta">
        <?php break; case 'parrafo': ?>
            <textarea name="item[<?= $p['id'] ?>]" class="form-control" rows="3"
                      <?= $p['requerido'] ? 'required' : '' ?> placeholder="Escribí tu respuesta"></textarea>
        <?php break; case 'opcion_multiple': ?>
            <?php foreach ($p['opciones'] as $op): ?>
            <div class="form-check">
                <input class="form-check-input" type="radio"
                       name="item[<?= $p['id'] ?>]" value="<?= esc($op) ?>"
                       <?= $p['requerido'] ? 'required' : '' ?>>
                <label class="form-check-label"><?= esc($op) ?></label>
            </div>
            <?php endforeach; ?>
        <?php break; case 'casillas': ?>
            <?php foreach ($p['opciones'] as $op): ?>
            <div class="form-check">
                <input class="form-check-input" type="checkbox"
                       name="item[<?= $p['id'] ?>][]" value="<?= esc($op) ?>">
                <label class="form-check-label"><?= esc($op) ?></label>
            </div>
            <?php endforeach; ?>
        <?php break; case 'desplegable': ?>
            <select name="item[<?= $p['id'] ?>]" class="form-select"
                    <?= $p['requerido'] ? 'required' : '' ?>>
                <option value="">Seleccioná una opción</option>
                <?php foreach ($p['opciones'] as $op): ?>
                <option value="<?= esc($op) ?>"><?= esc($op) ?></option>
                <?php endforeach; ?>
            </select>
        <?php break; case 'escala_lineal': ?>
            <div class="escala-options">
                <?php for ($n = (int)$p['escala_min']; $n <= (int)$p['escala_max']; $n++): ?>
                <label>
                    <input type="radio" name="item[<?= $p['id'] ?>]" value="<?= $n ?>"
                           <?= $p['requerido'] ? 'required' : '' ?>>
                    <div class="escala-btn"><?= $n ?></div>
                    <?php if ($n === (int)$p['escala_min']): ?><small class="text-muted" style="font-size:.7rem">Min</small>
                    <?php elseif ($n === (int)$p['escala_max']): ?><small class="text-muted" style="font-size:.7rem">Max</small>
                    <?php else: ?><small>&nbsp;</small><?php endif; ?>
                </label>
                <?php endfor; ?>
            </div>
        <?php break; case 'fecha': ?>
            <input type="date" name="item[<?= $p['id'] ?>]" class="form-control"
                   <?= $p['requerido'] ? 'required' : '' ?>>
        <?php break; case 'hora': ?>
            <input type="time" name="item[<?= $p['id'] ?>]" class="form-control"
                   <?= $p['requerido'] ? 'required' : '' ?>>
        <?php break; case 'kilometraje': ?>
            <input type="number" inputmode="numeric" name="item[<?= $p['id'] ?>]" class="form-control"
                   min="0" step="1" placeholder="Ej: 45000"
                   <?= $p['requerido'] ? 'required' : '' ?>>
            <div class="form-text">
                <i class="bi bi-speedometer2 me-1"></i>Este valor actualiza automáticamente los servicios de mantenimiento por kilómetros de este vehículo.
            </div>
        <?php break; endswitch; ?>

        <!-- Foto -->
        <?php if ($p['permite_foto']): ?>
        <div class="mt-3">
            <div class="text-muted small mb-1"><i class="bi bi-camera me-1"></i>Foto (opcional)</div>
            <div class="foto-area">
                <!-- Un solo input oculto — capture se setea dinámicamente por JS -->
                <input type="file" id="foto_<?= $p['id'] ?>" name="foto_<?= $p['id'] ?>"
                       accept="image/*" class="d-none"
                       onchange="seleccionarFoto(this, '<?= $p['id'] ?>')">
                <!-- Botón cámara -->
                <button type="button" class="btn-foto-camara"
                        onclick="abrirFoto('<?= $p['id'] ?>', true)">
                    <i class="bi bi-camera-fill"></i>
                    <span>Cámara</span>
                </button>
                <!-- Botón galería -->
                <button type="button" class="btn-foto-camara"
                        onclick="abrirFoto('<?= $p['id'] ?>', false)">
                    <i class="bi bi-image"></i>
                    <span>Galería</span>
                </button>
                <!-- Preview -->
                <div class="foto-thumb-wrap">
                    <img id="fotoThumb_<?= $p['id'] ?>" class="foto-thumb" alt="">
                    <button type="button" class="btn-foto-quitar" id="fotoQuitar_<?= $p['id'] ?>"
                            onclick="quitarFoto('<?= $p['id'] ?>')">
                        <i class="bi bi-x"></i>
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Observación -->
        <?php if ($p['permite_observacion']): ?>
        <div class="mt-2">
            <label class="form-label small text-muted"><i class="bi bi-chat-left-text me-1"></i>Observación</label>
            <textarea name="obs_<?= $p['id'] ?>" class="form-control form-control-sm" rows="2"
                      placeholder="Escribí una observación"></textarea>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <!-- Observación general -->
    <div class="card mb-3">
        <div class="card-header small"><i class="bi bi-chat-left-text me-2"></i>Observación general</div>
        <div class="card-body">
            <textarea name="observacion_general" class="form-control" rows="3"
                      placeholder="Observación general del checklist (opcional)"></textarea>
        </div>
    </div>

    <div class="d-grid mb-4">
        <button type="submit" class="btn btn-primary btn-lg">
            <i class="bi bi-send-check me-2"></i>Enviar Checklist
        </button>
    </div>
    <?php endif; ?>
</form>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function setFechaHora() {
    const now = new Date();
    const pad = n => String(n).padStart(2, '0');
    const str = `${now.getFullYear()}-${pad(now.getMonth()+1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
    const disp = `${pad(now.getDate())}/${pad(now.getMonth()+1)}/${now.getFullYear()} ${pad(now.getHours())}:${pad(now.getMinutes())}`;
    document.getElementById('fechaHoraInput').value      = str;
    document.getElementById('fechaHoraDisplay').textContent = disp;
}
setFechaHora();
document.getElementById('checklistForm').addEventListener('submit', setFechaHora);

function abrirFoto(pid, usarCamara) {
    const input = document.getElementById('foto_' + pid);
    if (usarCamara) {
        input.setAttribute('capture', 'environment');
    } else {
        input.removeAttribute('capture');
    }
    input.click();
}

function seleccionarFoto(input, pid) {
    if (!input.files || !input.files[0]) return;
    const thumb  = document.getElementById('fotoThumb_' + pid);
    const quitar = document.getElementById('fotoQuitar_' + pid);
    thumb.src = URL.createObjectURL(input.files[0]);
    thumb.style.display = 'block';
    quitar.style.display = 'flex';
}

function quitarFoto(pid) {
    const input  = document.getElementById('foto_' + pid);
    const thumb  = document.getElementById('fotoThumb_' + pid);
    const quitar = document.getElementById('fotoQuitar_' + pid);
    if (input)  input.value = '';
    if (thumb)  { thumb.src = ''; thumb.style.display = 'none'; }
    if (quitar) quitar.style.display = 'none';
}
</script>
<?= $this->endSection() ?>
