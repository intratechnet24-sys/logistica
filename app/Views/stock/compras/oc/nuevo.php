<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Nueva Orden de Compra</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-percent"></i></div>
        <div>
            <div class="help-item-title">Apropiación</div>
            <div class="help-item-desc">Cada ítem viene con una propuesta de apropiación por centro de costo (según el setup configurado). Se puede editar antes de emitir — la suma de cada ítem no puede superar el 100%.</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-cart-plus me-2"></i><?= esc($titulo) ?> <small class="text-muted">(<?= esc($numero) ?>)</small></div>
    <div class="card-body">

        <form action="<?= base_url('stock/compras/oc/guardar/' . $solicitud['id_solicitud']) ?>" method="post" id="formOC">
            <?= csrf_field() ?>
            <?php if ($idCotizacionElegida): ?>
            <input type="hidden" name="id_cotizacion" value="<?= $idCotizacionElegida ?>">
            <?php endif; ?>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Proveedor <span class="text-danger">*</span></label>
                    <select name="id_proveedor" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($proveedores as $p): ?>
                        <option value="<?= $p['id_proveedor'] ?>" <?= $proveedorElegido == $p['id_proveedor'] ? 'selected' : '' ?>>
                            <?= esc($p['razon_social']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-semibold">Fecha</label>
                    <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Centro de costo <span class="text-danger">*</span></label>
                    <select name="id_centro_costo" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($centros as $c): ?>
                        <option value="<?= $c['id_centro_costo'] ?>" <?= $c['id_centro_costo'] == $solicitud['id_centro_costo'] ? 'selected' : '' ?>>
                            <?= esc($c['tipo_auxiliar'] . ' ' . $c['codigo'] . ' — ' . $c['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Almacén de entrega <span class="text-danger">*</span></label>
                    <select name="id_almacen_entrega" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($almacenes as $a): ?>
                        <option value="<?= $a['id_almacen'] ?>"><?= esc($a['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Condición de pago</label>
                <input type="text" name="condicion_pago" class="form-control" placeholder="Ej: 30 días fecha factura">
            </div>

            <hr class="my-3">
            <div class="fw-semibold text-muted mb-2" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">Ítems</div>

            <?php foreach ($itemsForm as $i => $it): ?>
            <div class="card mb-2">
                <div class="card-body py-2">
                    <input type="hidden" name="items[<?= $i ?>][id_solicitud_item]" value="<?= $it['id_solicitud_item'] ?>">
                    <div class="row align-items-end">
                        <div class="col-md-5">
                            <div class="fw-semibold"><?= $it['id_producto'] ? esc($it['codigo'] . ' — ' . $it['producto_nombre']) : esc($it['descripcion']) ?></div>
                            <div class="text-muted small">Cantidad solicitada: <?= rtrim(rtrim(number_format((float) $it['cantidad'], 4, '.', ''), '0'), '.') ?> <?= esc($it['unidad'] ?: ($it['unidad_medida'] ?? '')) ?></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-0">Cantidad a comprar</label>
                            <input type="number" name="items[<?= $i ?>][cantidad]" class="form-control form-control-sm" min="0.01" step="0.01" value="<?= esc($it['cantidad']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-0">Precio unitario</label>
                            <input type="number" name="items[<?= $i ?>][precio_unitario]" class="form-control form-control-sm item-precio" min="0" step="0.01" value="<?= esc($it['precio_unitario']) ?>" required>
                        </div>
                    </div>

                    <div class="mt-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Apropiación por centro de costo</span>
                            <button type="button" class="btn btn-sm btn-link p-0 btn-agregar-apropiacion" data-idx="<?= $i ?>">+ agregar centro</button>
                        </div>
                        <table class="table table-sm mb-0 tabla-apropiacion" id="apropiacion-<?= $i ?>">
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Emitir OC</button>
                <a href="<?= base_url('stock/compras/solicitudes/ver/' . $solicitud['id_solicitud']) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const centros = <?= json_encode($centros) ?>;
const propuestas = <?= json_encode(array_map(fn($it) => $it['apropiaciones'], $itemsForm)) ?>;

function filaApropiacion(idx, fila) {
    fila = fila || { id_centro_costo: '', porcentaje: '', origen: 'manual' };
    const tr = document.createElement('tr');
    let opciones = '<option value="">-- Centro --</option>';
    centros.forEach(c => {
        const sel = (fila.id_centro_costo == c.id_centro_costo) ? 'selected' : '';
        opciones += `<option value="${c.id_centro_costo}" ${sel}>${c.tipo_auxiliar} ${c.codigo} — ${c.nombre}</option>`;
    });
    tr.innerHTML = `
        <td>
            <select name="items[${idx}][apropiacion_centro][]" class="form-select form-select-sm">${opciones}</select>
            <input type="hidden" name="items[${idx}][apropiacion_origen][]" value="${fila.origen || 'manual'}">
        </td>
        <td style="width:110px"><input type="number" name="items[${idx}][apropiacion_pct][]" class="form-control form-control-sm" min="0" max="100" step="0.01" value="${fila.porcentaje || ''}"></td>
        <td style="width:36px"><button type="button" class="btn btn-sm btn-outline-danger btn-quitar-apropiacion"><i class="bi bi-trash"></i></button></td>
    `;
    document.querySelector('#apropiacion-' + idx + ' tbody').appendChild(tr);
    tr.querySelector('.btn-quitar-apropiacion').addEventListener('click', () => tr.remove());
}

document.querySelectorAll('.btn-agregar-apropiacion').forEach(btn => {
    btn.addEventListener('click', () => filaApropiacion(btn.dataset.idx));
});

propuestas.forEach((filas, idx) => {
    if (filas.length) {
        filas.forEach(f => filaApropiacion(idx, f));
    } else {
        filaApropiacion(idx);
    }
});
</script>
<?= $this->endSection() ?>
