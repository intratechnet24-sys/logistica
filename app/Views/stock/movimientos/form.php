<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $actionUrl = base_url('stock/' . $tipo . 's/guardar');
    $oc = $oc ?? null;
    $ot = $ot ?? null;
?>

<div id="pageHelpTitle" class="d-none"><?= esc($titulo) ?></div>
<div id="pageHelpContent" class="d-none">
    <?php if ($oc): ?>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-box-arrow-in-down"></i></div>
        <div>
            <div class="help-item-title">Recepción contra OC</div>
            <div class="help-item-desc">Cargá "recibe ahora" solo en los ítems que llegaron en este remito — puede ser parcial. No se puede recibir más de lo pendiente.</div>
        </div>
    </div>
    <?php else: ?>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-search"></i></div>
        <div>
            <div class="help-item-title">Agregar productos</div>
            <div class="help-item-desc">Escribí código o nombre en el buscador de cada fila y elegí el producto de la lista de sugerencias. "Agregar producto" suma otra fila.</div>
        </div>
    </div>
    <?php endif; ?>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-save"></i></div>
        <div>
            <div class="help-item-title">Guardar como borrador</div>
            <div class="help-item-desc">Al guardar, el movimiento queda en estado "borrador" y todavía <strong>no</strong> modifica el stock. Para que haga efecto hay que confirmarlo después desde el listado.</div>
        </div>
    </div>
    <?php if ($tipo === 'salida'): ?>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-exclamation-triangle"></i></div>
        <div>
            <div class="help-item-title">Stock disponible</div>
            <div class="help-item-desc">No se puede guardar una salida que pida más cantidad de la que hay disponible en el almacén de origen.</div>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-box-seam me-2"></i><?= esc($titulo) ?> <small class="text-muted">(<?= esc($numero) ?>)</small></div>
    <div class="card-body">

        <form action="<?= $actionUrl ?>" method="post" id="formMovimiento">
            <?= csrf_field() ?>

            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Fecha</label>
                    <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>

                <?php if ($tipo === 'entrada'): ?>
                <div class="col-md-5 mb-3">
                    <label class="form-label fw-semibold">Almacén de destino <span class="text-danger">*</span></label>
                    <select name="almacen_destino_id" class="form-select" required <?= $oc ? 'disabled' : '' ?>>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($almacenes as $a): ?>
                        <option value="<?= $a['id_almacen'] ?>" <?= $oc && $a['id_almacen'] == $oc['id_almacen_entrega'] ? 'selected' : '' ?>><?= esc($a['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($oc): ?><input type="hidden" name="almacen_destino_id" value="<?= $oc['id_almacen_entrega'] ?>"><?php endif; ?>
                </div>
                <?php if ($oc): ?>
                <input type="hidden" name="id_orden_compra" value="<?= $oc['id_orden_compra'] ?>">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">N° de remito <span class="text-danger">*</span></label>
                    <input type="text" name="nro_remito" class="form-control" required>
                </div>
                <?php else: ?>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Proveedor</label>
                    <select name="id_proveedor" class="form-select">
                        <option value="">-- Sin proveedor --</option>
                        <?php foreach ($proveedores as $p): ?>
                        <option value="<?= $p['id_proveedor'] ?>"><?= esc($p['razon_social']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <?php elseif ($tipo === 'salida'): ?>
                <div class="col-md-5 mb-3">
                    <label class="form-label fw-semibold">Almacén de origen <span class="text-danger">*</span></label>
                    <select name="almacen_origen_id" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($almacenes as $a): ?>
                        <option value="<?= $a['id_almacen'] ?>" <?= $ot && $a['id_almacen'] == $ot['id_almacen'] ? 'selected' : '' ?>><?= esc($a['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if (!$ot): ?>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Cliente (referencia)</label>
                    <input type="text" name="cliente_referencia" class="form-control" placeholder="Nombre del cliente...">
                </div>
                <?php endif; ?>

                <?php else: ?>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Almacén de origen <span class="text-danger">*</span></label>
                    <select name="almacen_origen_id" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($almacenes as $a): ?>
                        <option value="<?= $a['id_almacen'] ?>"><?= esc($a['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Almacén de destino <span class="text-danger">*</span></label>
                    <select name="almacen_destino_id" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($almacenes as $a): ?>
                        <option value="<?= $a['id_almacen'] ?>"><?= esc($a['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($tipo === 'salida'): ?>
            <hr class="my-3">
            <div class="fw-semibold text-muted mb-2" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">Destinatario</div>
            <?php if ($ot): ?>
            <input type="hidden" name="id_orden_trabajo" value="<?= $ot['id_ot'] ?>">
            <input type="hidden" name="tipo_destino" value="equipo">
            <input type="hidden" name="id_equipo_destino" value="<?= $ot['id_equipo'] ?>">
            <div class="mb-3">
                <i class="bi bi-truck me-1"></i>Vehículo de la OT <?= esc($ot['numero']) ?>: <strong><?= esc($ot['equipo_codigo'] . ' — ' . $ot['equipo_dominio']) ?></strong>
                <span class="text-muted">(fijo, no editable)</span>
            </div>
            <?php else: ?>
            <div class="row mb-3">
                <div class="col-md-4">
                    <select name="tipo_destino" id="selTipoDestino" class="form-select" required>
                        <option value="">-- Elegir tipo --</option>
                        <option value="personal">Persona</option>
                        <option value="equipo">Vehículo</option>
                        <option value="centro_costo">Centro de costo</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <select name="id_personal_destino" class="form-select destino-select d-none" data-tipo="personal">
                        <option value="">-- Seleccionar persona --</option>
                        <?php foreach ($personal as $p): ?>
                        <option value="<?= $p['id_personal'] ?>"><?= esc($p['apellido'] . ', ' . $p['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="id_equipo_destino" class="form-select destino-select d-none" data-tipo="equipo">
                        <option value="">-- Seleccionar vehículo --</option>
                        <?php foreach ($equipos as $e): ?>
                        <option value="<?= $e['id_equipo'] ?>"><?= esc($e['codigo'] . ' — ' . $e['dominio']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="id_centro_costo_destino" class="form-select destino-select d-none" data-tipo="centro_costo">
                        <option value="">-- Seleccionar centro de costo --</option>
                        <?php foreach ($centros as $c): ?>
                        <option value="<?= $c['id_centro_costo'] ?>"><?= esc($c['tipo_auxiliar'] . ' ' . $c['codigo'] . ' — ' . $c['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>

            <?php if ($tipo !== 'transferencia'): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Referencia externa</label>
                <input type="text" name="referencia_externa" class="form-control" placeholder="Ej: nº de remito o factura">
            </div>
            <?php endif; ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="2"></textarea>
            </div>

            <hr class="my-3">
            <?php if ($oc): ?>
            <div class="fw-semibold text-muted mb-2" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">Ítems pendientes de OC <?= esc($oc['numero']) ?></div>
            <table class="table table-sm">
                <thead class="table-light"><tr><th>Ítem</th><th class="text-end">Pendiente</th><th style="width:160px">Recibe ahora</th></tr></thead>
                <tbody>
                    <?php foreach ($oc['items'] as $it): ?>
                    <?php if ($it['pendiente'] <= 0) continue; ?>
                    <tr>
                        <td><?= $it['id_producto'] ? esc($it['codigo'] . ' — ' . $it['producto_nombre']) : esc($it['descripcion']) ?></td>
                        <td class="text-end"><?= rtrim(rtrim(number_format($it['pendiente'], 4, '.', ''), '0'), '.') ?></td>
                        <td><input type="number" name="recibe_ahora[<?= $it['id_oc_item'] ?>]" class="form-control form-control-sm" min="0" max="<?= $it['pendiente'] ?>" step="0.01"></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="fw-semibold text-muted" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">Productos</div>
                <button type="button" id="btnAgregarFila" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Agregar producto</button>
            </div>

            <table class="table table-sm" id="tablaProductos">
                <thead class="table-light">
                    <tr><th>Producto</th><th style="width:140px">Cantidad</th><th style="width:40px"></th></tr>
                </thead>
                <tbody></tbody>
            </table>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar como borrador</button>
                <?php $volverUrl = $oc ? base_url('stock/compras/oc/ver/' . $oc['id_orden_compra']) : ($ot ? base_url('ordenes-trabajo/' . $ot['id_ot']) : base_url('stock/' . $tipo . 's')); ?>
                <a href="<?= $volverUrl ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
<?php if ($tipo === 'salida'): ?>
const selTipoDestino = document.getElementById('selTipoDestino');
selTipoDestino?.addEventListener('change', function() {
    document.querySelectorAll('.destino-select').forEach(sel => {
        const activo = sel.dataset.tipo === this.value;
        sel.classList.toggle('d-none', !activo);
        sel.disabled = !activo;
        if (!activo) sel.value = '';
    });
});
selTipoDestino?.dispatchEvent(new Event('change'));
<?php endif; ?>

<?php if (!$oc): ?>
let filaIdx = 0;
const tbody = document.querySelector('#tablaProductos tbody');

function agregarFila() {
    const idx = filaIdx++;
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td style="position:relative">
            <input type="text" class="form-control buscar-producto" placeholder="Buscar por código o nombre..." autocomplete="off">
            <input type="hidden" name="productos[${idx}][id_producto]">
            <div class="list-group sugerencias-producto position-absolute w-100" style="z-index:10"></div>
        </td>
        <td><input type="number" name="productos[${idx}][cantidad]" class="form-control" min="0.01" step="0.01" required></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger btn-quitar-fila"><i class="bi bi-trash"></i></button></td>
    `;
    tbody.appendChild(tr);

    const inputBuscar  = tr.querySelector('.buscar-producto');
    const inputId       = tr.querySelector('input[name^="productos"][name$="[id_producto]"]');
    const sugerencias    = tr.querySelector('.sugerencias-producto');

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
                        const item = document.createElement('a');
                        item.href = '#';
                        item.className = 'list-group-item list-group-item-action';
                        item.textContent = p.codigo + ' — ' + p.nombre;
                        item.addEventListener('click', e => {
                            e.preventDefault();
                            inputId.value = p.id_producto;
                            inputBuscar.value = p.codigo + ' — ' + p.nombre;
                            sugerencias.innerHTML = '';
                        });
                        sugerencias.appendChild(item);
                    });
                });
        }, 250);
    });

    tr.querySelector('.btn-quitar-fila').addEventListener('click', () => tr.remove());
}

document.getElementById('btnAgregarFila').addEventListener('click', agregarFila);
agregarFila();

document.getElementById('formMovimiento').addEventListener('submit', function(e) {
    const filas = tbody.querySelectorAll('tr');
    let algunoValido = false;
    filas.forEach(tr => {
        const id = tr.querySelector('input[name$="[id_producto]"]').value;
        if (id) algunoValido = true;
    });
    if (!algunoValido) {
        e.preventDefault();
        alert('Agregá al menos un producto válido (elegido de la lista de sugerencias).');
    }
});
<?php endif; ?>
</script>
<?= $this->endSection() ?>
