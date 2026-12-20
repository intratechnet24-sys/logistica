<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $actionUrl = $solicitud
        ? base_url('stock/compras/solicitudes/actualizar/' . $solicitud['id_solicitud'])
        : base_url('stock/compras/solicitudes/guardar');
    $ot = $ot ?? null;
?>

<div id="pageHelpTitle" class="d-none"><?= esc($titulo) ?></div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-search"></i></div>
        <div>
            <div class="help-item-title">Ítems</div>
            <div class="help-item-desc">Elegí un artículo del catálogo buscando por código o nombre, o escribí una descripción libre si no está en el catálogo. "Agregar ítem" suma otra fila.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-save"></i></div>
        <div>
            <div class="help-item-title">Guardar como borrador</div>
            <div class="help-item-desc">La solicitud queda en borrador y todavía no va a aprobación. Se envía después, desde el detalle.</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-cart-check me-2"></i><?= esc($titulo) ?> <small class="text-muted">(<?= esc($numero) ?>)</small></div>
    <div class="card-body">

        <form action="<?= $actionUrl ?>" method="post" id="formSolicitud">
            <?= csrf_field() ?>
            <?php if ($ot): ?>
            <input type="hidden" name="id_orden_trabajo" value="<?= $ot['id_ot'] ?>">
            <div class="mb-3">
                <i class="bi bi-wrench me-1"></i>Pedido vinculado a la OT <strong><?= esc($ot['numero']) ?></strong> (<?= esc($ot['equipo_codigo']) ?>)
            </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Fecha</label>
                    <input type="date" name="fecha" class="form-control" value="<?= esc($solicitud['fecha'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="col-md-5 mb-3">
                    <label class="form-label fw-semibold">Centro de costo <span class="text-danger">*</span></label>
                    <select name="id_centro_costo" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($centros as $c): ?>
                        <?php $preseleccionado = $solicitud['id_centro_costo'] ?? ($ot['id_centro_costo'] ?? ''); ?>
                        <option value="<?= $c['id_centro_costo'] ?>" <?= $preseleccionado == $c['id_centro_costo'] ? 'selected' : '' ?>>
                            <?= esc($c['tipo_auxiliar'] . ' ' . $c['codigo'] . ' — ' . $c['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Motivo <span class="text-danger">*</span></label>
                <textarea name="motivo" class="form-control" rows="2" required><?= esc($solicitud['motivo'] ?? ($ot ? 'OT ' . $ot['numero'] : '')) ?></textarea>
            </div>

            <hr class="my-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="fw-semibold text-muted" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">Ítems</div>
                <button type="button" id="btnAgregarFila" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Agregar ítem</button>
            </div>

            <table class="table table-sm" id="tablaItems">
                <thead class="table-light">
                    <tr>
                        <th>Artículo (catálogo)</th>
                        <th>Descripción (si no es de catálogo)</th>
                        <th style="width:120px">Cantidad</th>
                        <th style="width:100px">Unidad</th>
                        <th style="width:40px"></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar como borrador</button>
                <a href="<?= $ot ? base_url('ordenes-trabajo/' . $ot['id_ot']) : base_url('stock/compras/solicitudes') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
let filaIdx = 0;
const tbody = document.querySelector('#tablaItems tbody');
const itemsExistentes = <?= json_encode($solicitud['items'] ?? []) ?>;

function agregarFila(item) {
    item = item || {};
    const idx = filaIdx++;
    const tr = document.createElement('tr');
    const nombreProducto = item.id_producto ? ((item.codigo || '') + ' — ' + (item.producto_nombre || '')) : '';
    tr.innerHTML = `
        <td style="position:relative">
            <input type="text" class="form-control buscar-producto" placeholder="Buscar por código o nombre..." autocomplete="off" value="${nombreProducto}">
            <input type="hidden" name="items[${idx}][id_producto]" value="${item.id_producto || ''}">
            <div class="list-group sugerencias-producto position-absolute w-100" style="z-index:10"></div>
        </td>
        <td><input type="text" name="items[${idx}][descripcion]" class="form-control" placeholder="Ej: Cinta aisladora" value="${item.descripcion ? item.descripcion.replace(/"/g, '&quot;') : ''}"></td>
        <td><input type="number" name="items[${idx}][cantidad]" class="form-control" min="0.01" step="0.01" value="${item.cantidad || ''}" required></td>
        <td><input type="text" name="items[${idx}][unidad]" class="form-control" value="${item.unidad || item.unidad_medida || ''}"></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger btn-quitar-fila"><i class="bi bi-trash"></i></button></td>
    `;
    tbody.appendChild(tr);

    const inputBuscar = tr.querySelector('.buscar-producto');
    const inputId      = tr.querySelector('input[name^="items"][name$="[id_producto]"]');
    const sugerencias   = tr.querySelector('.sugerencias-producto');

    let timeoutId = null;
    inputBuscar.addEventListener('input', function() {
        inputId.value = '';
        clearTimeout(timeoutId);
        const q = this.value.trim();
        if (q.length < 2) { sugerencias.innerHTML = ''; return; }

        timeoutId = setTimeout(() => {
            fetch('<?= base_url('stock/productos/buscar') ?>?q=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(data => {
                    sugerencias.innerHTML = '';
                    data.forEach(p => {
                        const opt = document.createElement('a');
                        opt.href = '#';
                        opt.className = 'list-group-item list-group-item-action';
                        opt.textContent = p.codigo + ' — ' + p.nombre;
                        opt.addEventListener('click', e => {
                            e.preventDefault();
                            inputId.value = p.id_producto;
                            inputBuscar.value = p.codigo + ' — ' + p.nombre;
                            sugerencias.innerHTML = '';
                        });
                        sugerencias.appendChild(opt);
                    });
                });
        }, 250);
    });

    tr.querySelector('.btn-quitar-fila').addEventListener('click', () => tr.remove());
}

document.getElementById('btnAgregarFila').addEventListener('click', () => agregarFila());

if (itemsExistentes.length) {
    itemsExistentes.forEach(agregarFila);
} else {
    agregarFila();
}

document.getElementById('formSolicitud').addEventListener('submit', function(e) {
    const filas = tbody.querySelectorAll('tr');
    let algunoValido = false;
    filas.forEach(tr => {
        const id   = tr.querySelector('input[name$="[id_producto]"]').value;
        const desc = tr.querySelector('input[name$="[descripcion]"]').value.trim();
        if (id || desc) algunoValido = true;
    });
    if (!algunoValido) {
        e.preventDefault();
        alert('Agregá al menos un ítem válido (con artículo elegido de la lista, o con descripción).');
    }
});
</script>
<?= $this->endSection() ?>
