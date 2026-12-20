<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none"><?= esc($titulo) ?></div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-arrow-left-right"></i></div>
        <div>
            <div class="help-item-title">Agregar clientes al circuito</div>
            <div class="help-item-desc">Arrastrá un cliente de "Disponibles" a la lista del circuito (o hacé click sobre él) para agregarlo. Arrastralo de vuelta para sacarlo.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-list-ol"></i></div>
        <div>
            <div class="help-item-title">Orden de visita</div>
            <div class="help-item-desc">El orden en que aparecen los clientes dentro del circuito es el orden en que el conductor los va a visitar.</div>
        </div>
    </div>
</div>

<div class="row g-3">

    <!-- Datos del circuito -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pencil-square me-2"></i><?= esc($titulo) ?></div>
            <div class="card-body">

                <?php if (isset($validation)): ?>
                <div class="alert alert-danger py-2"><?= $validation->listErrors() ?></div>
                <?php endif; ?>

                <form id="formCircuito"
                      action="<?= $circuito
                          ? base_url('circuitos/actualizar/'.$circuito['id'])
                          : base_url('circuitos/guardar') ?>"
                      method="post">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nro. Circuito <span class="text-danger">*</span></label>
                        <input type="text" name="nro_circuito" class="form-control"
                               placeholder="Ej: C-001"
                               value="<?= esc($circuito['nro_circuito'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Descripción</label>
                        <input type="text" name="descripcion" class="form-control"
                               placeholder="Ej: Reparto zona norte mañana"
                               value="<?= esc($circuito['descripcion'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Zona <span class="text-danger">*</span></label>
                        <select name="zona_id" class="form-select" required>
                            <option value="">— Seleccioná una zona —</option>
                            <?php foreach ($zonas as $z): ?>
                            <option value="<?= $z['id'] ?>"
                                <?= (isset($circuito['zona_id']) && $circuito['zona_id'] == $z['id']) ? 'selected' : '' ?>>
                                <?= esc($z['descripcion']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Vehículo</label>
                        <select name="vehiculo_id" class="form-select">
                            <option value="">— Sin vehículo asignado —</option>
                            <?php foreach ($vehiculos as $v): ?>
                            <option value="<?= $v['id_equipo'] ?>"
                                <?= (isset($circuito['vehiculo_id']) && $circuito['vehiculo_id'] == $v['id_equipo']) ? 'selected' : '' ?>>
                                <?= esc($v['codigo'] . ' — ' . ($v['descripcion'] ?? '') . ($v['dominio'] ? ' ('.$v['dominio'].')' : '')) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Chofer</label>
                        <select name="chofer_id" class="form-select">
                            <option value="">— Sin chofer asignado —</option>
                            <?php foreach ($choferes as $u): ?>
                            <option value="<?= $u['id_usuario'] ?>"
                                <?= (isset($circuito['chofer_id']) && $circuito['chofer_id'] == $u['id_usuario']) ? 'selected' : '' ?>>
                                <?= esc($u['nombre'] . ' ' . $u['apellido']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Inputs hidden con los IDs de clientes ordenados (generados por JS) -->
                    <div id="clientesHidden"></div>

                    <div class="d-flex gap-2 mt-4">
                        <a href="<?= base_url('circuitos') ?>" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Selección y ordenamiento de clientes -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-people me-2"></i>Clientes del Circuito</div>
            <div class="card-body">
                <div class="row g-3">
                    <!-- Disponibles -->
                    <div class="col-md-6">
                        <p class="fw-semibold small text-muted mb-2">DISPONIBLES</p>
                        <div id="listaDisponibles" class="border rounded p-2"
                             style="min-height:300px;max-height:450px;overflow-y:auto"
                             ondragover="event.preventDefault()" ondrop="dropEnDisponibles(event)">
                            <?php foreach ($clientes as $c): ?>
                            <?php if (!in_array($c['id'], $ids_asignados)): ?>
                            <div class="cliente-item d-flex align-items-center gap-2 p-2 mb-1 rounded border bg-white"
                                 draggable="true"
                                 data-id="<?= $c['id'] ?>"
                                 ondragstart="dragStart(event, this)"
                                 onclick="moverACircuito(this)">
                                <i class="bi bi-grip-vertical text-muted"></i>
                                <div class="flex-grow-1">
                                    <div class="fw-semibold small"><?= esc($c['razon_social']) ?></div>
                                    <div class="text-muted" style="font-size:.75rem"><?= esc($c['cuit']) ?></div>
                                </div>
                                <i class="bi bi-arrow-right text-muted"></i>
                            </div>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                        <p class="text-muted small mt-1">Click o arrastrá hacia la derecha para agregar</p>
                    </div>

                    <!-- En el circuito (ordenados) -->
                    <div class="col-md-6">
                        <p class="fw-semibold small text-muted mb-2">EN EL CIRCUITO <span class="text-muted fw-normal">(en orden)</span></p>
                        <div id="listaCircuito" class="border rounded p-2"
                             style="min-height:300px;max-height:450px;overflow-y:auto"
                             ondragover="event.preventDefault()" ondrop="dropEnCircuito(event)">
                            <?php foreach ($ids_asignados as $id_asig): ?>
                            <?php foreach ($clientes as $c): ?>
                            <?php if ($c['id'] == $id_asig): ?>
                            <div class="cliente-item d-flex align-items-center gap-2 p-2 mb-1 rounded border bg-light"
                                 draggable="true"
                                 data-id="<?= $c['id'] ?>"
                                 ondragstart="dragStart(event, this)"
                                 onclick="moverADisponibles(this)">
                                <i class="bi bi-grip-vertical text-muted"></i>
                                <div class="flex-grow-1">
                                    <div class="fw-semibold small"><?= esc($c['razon_social']) ?></div>
                                    <div class="text-muted" style="font-size:.75rem"><?= esc($c['cuit']) ?></div>
                                </div>
                                <i class="bi bi-x text-danger"></i>
                            </div>
                            <?php endif; ?>
                            <?php endforeach; ?>
                            <?php endforeach; ?>
                        </div>
                        <p class="text-muted small mt-1">Click para quitar · Arrastrá para reordenar</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
let dragging = null;

function dragStart(e, el) {
    dragging = el;
    e.dataTransfer.effectAllowed = 'move';
}

function dropEnCircuito(e) {
    e.preventDefault();
    if (!dragging) return;
    const lista = document.getElementById('listaCircuito');
    // Si viene de disponibles, cambiar estilo
    if (dragging.parentElement.id === 'listaDisponibles') {
        convertirACircuito(dragging);
    }
    lista.appendChild(dragging);
    dragging = null;
    actualizarHidden();
}

function dropEnDisponibles(e) {
    e.preventDefault();
    if (!dragging) return;
    const lista = document.getElementById('listaDisponibles');
    if (dragging.parentElement.id === 'listaCircuito') {
        convertirADisponible(dragging);
    }
    lista.appendChild(dragging);
    dragging = null;
    actualizarHidden();
}

function moverACircuito(el) {
    if (el.parentElement.id !== 'listaDisponibles') return;
    convertirACircuito(el);
    document.getElementById('listaCircuito').appendChild(el);
    actualizarHidden();
}

function moverADisponibles(el) {
    if (el.parentElement.id !== 'listaCircuito') return;
    convertirADisponible(el);
    document.getElementById('listaDisponibles').appendChild(el);
    actualizarHidden();
}

function convertirACircuito(el) {
    el.classList.remove('bg-white');
    el.classList.add('bg-light');
    el.querySelector('i:last-child').className = 'bi bi-x text-danger';
    el.onclick = function() { moverADisponibles(el); };
}

function convertirADisponible(el) {
    el.classList.remove('bg-light');
    el.classList.add('bg-white');
    el.querySelector('i:last-child').className = 'bi bi-arrow-right text-muted';
    el.onclick = function() { moverACircuito(el); };
}

function actualizarHidden() {
    const container = document.getElementById('clientesHidden');
    container.innerHTML = '';
    document.querySelectorAll('#listaCircuito .cliente-item').forEach(el => {
        const inp = document.createElement('input');
        inp.type  = 'hidden';
        inp.name  = 'cliente_ids[]';
        inp.value = el.dataset.id;
        container.appendChild(inp);
    });
}

// Inicializar hidden al cargar
actualizarHidden();

// Drag-reorder dentro de listaCircuito
document.getElementById('listaCircuito').addEventListener('dragover', function(e) {
    e.preventDefault();
    if (!dragging) return;
    const afterEl = getDragAfterElement(this, e.clientY);
    if (afterEl == null) {
        this.appendChild(dragging);
    } else {
        this.insertBefore(dragging, afterEl);
    }
});

function getDragAfterElement(container, y) {
    const draggables = [...container.querySelectorAll('.cliente-item:not(.dragging)')];
    return draggables.reduce((closest, child) => {
        const box = child.getBoundingClientRect();
        const offset = y - box.top - box.height / 2;
        if (offset < 0 && offset > closest.offset) {
            return { offset, element: child };
        }
        return closest;
    }, { offset: Number.NEGATIVE_INFINITY }).element;
}
</script>
<?= $this->endSection() ?>
