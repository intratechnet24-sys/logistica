<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $estadoBadge = [
        'emitida'          => '<span class="badge bg-secondary">Emitida</span>',
        'enviada'          => '<span class="badge bg-info text-dark">Enviada</span>',
        'recibida_parcial' => '<span class="badge bg-warning text-dark">Recibida parcial</span>',
        'recibida_total'   => '<span class="badge bg-success">Recibida total</span>',
        'anulada'          => '<span class="badge bg-danger">Anulada</span>',
    ];
    $apropBadge = [
        'apropiada'    => '<span class="badge bg-success">Apropiada</span>',
        'parcial'      => '<span class="badge bg-warning text-dark">Parcial</span>',
        'sin_apropiar' => '<span class="badge bg-secondary">Sin apropiar</span>',
    ];
?>

<div class="mb-3 d-flex justify-content-between flex-wrap gap-2">
    <a href="<?= base_url('stock/compras/oc') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
    <div class="d-flex gap-2">
        <a href="<?= base_url('stock/compras/oc/imprimir/' . $oc['id_orden_compra']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-printer me-1"></i>Imprimir / PDF
        </a>
        <?php if (in_array($oc['estado'], ['emitida', 'enviada', 'recibida_parcial'], true)): ?>
        <a href="<?= base_url('stock/entradas/nuevo?id_orden_compra=' . $oc['id_orden_compra']) ?>" class="btn btn-sm btn-success">
            <i class="bi bi-box-arrow-in-down me-1"></i>Recibir
        </a>
        <?php endif; ?>
        <?php if ($puedeAnular): ?>
        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalAnular">
            <i class="bi bi-x-lg me-1"></i>Anular
        </button>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-cart-check me-2"></i><?= esc($titulo) ?> <?= $estadoBadge[$oc['estado']] ?? '' ?></span>
        <span><?= $apropBadge[$estadoApropiacion['estado']] ?? '' ?> $<?= number_format($estadoApropiacion['apropiado'], 2, ',', '.') ?> / $<?= number_format($estadoApropiacion['total'], 2, ',', '.') ?></span>
    </div>
    <div class="card-body">
        <?php if ($oc['estado'] === 'anulada' && !empty($oc['motivo_anulacion'])): ?>
        <div class="alert alert-danger py-2" style="font-size:.85rem"><i class="bi bi-x-circle me-1"></i>Anulada: <?= esc($oc['motivo_anulacion']) ?></div>
        <?php endif; ?>

        <div class="row mb-3">
            <div class="col-md-3"><div class="text-muted small">Fecha</div><div><?= date('d/m/Y', strtotime($oc['fecha'])) ?></div></div>
            <div class="col-md-4"><div class="text-muted small">Proveedor</div><div><?= esc($oc['proveedor_nombre'] ?? '—') ?></div></div>
            <div class="col-md-5"><div class="text-muted small">Centro de costo</div><div><?= esc($oc['centro_costo_nombre'] ?? '—') ?></div></div>
        </div>
        <div class="row mb-3">
            <div class="col-md-3"><div class="text-muted small">Solicitud</div><div><?= esc($oc['solicitud_numero'] ?? '—') ?></div></div>
            <div class="col-md-4"><div class="text-muted small">Almacén de entrega</div><div><?= esc($oc['almacen_nombre'] ?? '—') ?></div></div>
            <div class="col-md-5"><div class="text-muted small">Condición de pago</div><div><?= esc($oc['condicion_pago'] ?? '—') ?></div></div>
        </div>

        <table class="table table-sm align-middle">
            <thead class="table-light">
                <tr><th>Ítem</th><th class="text-end">Cant.</th><th class="text-end">Recibido</th><th class="text-end">Precio</th><th class="text-end">Subtotal</th><th>Apropiación</th></tr>
            </thead>
            <tbody>
                <?php foreach ($oc['items'] as $it): ?>
                <tr>
                    <td><?= $it['id_producto'] ? esc($it['codigo'] . ' — ' . $it['producto_nombre']) : esc($it['descripcion']) ?></td>
                    <td class="text-end"><?= rtrim(rtrim(number_format((float) $it['cantidad'], 4, '.', ''), '0'), '.') ?></td>
                    <td class="text-end"><?= rtrim(rtrim(number_format((float) $it['cantidad_recibida'], 4, '.', ''), '0'), '.') ?></td>
                    <td class="text-end">$<?= number_format($it['precio_unitario'], 2, ',', '.') ?></td>
                    <td class="text-end">$<?= number_format($it['cantidad'] * $it['precio_unitario'], 2, ',', '.') ?></td>
                    <td>
                        <?php if (empty($it['apropiaciones'])): ?>
                        <span class="text-muted small">Sin apropiar</span>
                        <?php else: ?>
                        <?php foreach ($it['apropiaciones'] as $a): ?>
                        <div class="small"><?= esc($a['codigo'] . ' ' . $a['centro_costo_nombre']) ?>: <?= esc($a['porcentaje']) ?>%</div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($oc['estado'] !== 'anulada'): ?>
                        <button type="button" class="btn btn-sm btn-link p-0" data-bs-toggle="modal" data-bs-target="#modalApropiacion<?= $it['id_oc_item'] ?>">Editar</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><i class="bi bi-box-arrow-in-down me-2"></i>Recepciones</div>
    <div class="card-body">
        <?php if (empty($recepciones)): ?>
        <p class="text-muted small mb-0">Todavía no se cargó ninguna recepción contra esta OC.</p>
        <?php else: ?>
        <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>Entrada</th><th>Fecha</th><th>Remito</th><th>Estado</th></tr></thead>
            <tbody>
                <?php foreach ($recepciones as $r): ?>
                <tr>
                    <td><a href="<?= base_url('stock/entradas/ver/' . $r['id_movimiento']) ?>"><?= esc($r['numero']) ?></a></td>
                    <td><?= date('d/m/Y', strtotime($r['fecha'])) ?></td>
                    <td><?= esc($r['nro_remito'] ?? '—') ?></td>
                    <td><?= esc(ucfirst($r['estado'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php foreach ($oc['items'] as $it): ?>
<div class="modal fade" id="modalApropiacion<?= $it['id_oc_item'] ?>" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('stock/compras/oc/guardar-apropiacion/' . $it['id_oc_item']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h6 class="modal-title">Apropiación — <?= $it['id_producto'] ? esc($it['codigo']) : esc(mb_substr($it['descripcion'], 0, 30)) ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-sm" id="tablaAprop<?= $it['id_oc_item'] ?>">
                        <thead><tr><th>Centro de costo</th><th style="width:100px">%</th><th style="width:36px"></th></tr></thead>
                        <tbody></tbody>
                    </table>
                    <button type="button" class="btn btn-sm btn-outline-primary btn-agregar-fila-aprop" data-modal="<?= $it['id_oc_item'] ?>">+ agregar centro</button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<div class="modal fade" id="modalAnular" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('stock/compras/oc/anular/' . $oc['id_orden_compra']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h6 class="modal-title"><i class="bi bi-x-circle-fill text-danger me-2"></i>Anular Orden de Compra</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-semibold">Motivo <span class="text-danger">*</span></label>
                    <textarea name="motivo_anulacion" class="form-control" rows="3" maxlength="255" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm">Anular</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const centrosAprop = <?= json_encode($centros) ?>;
const apropExistente = <?= json_encode(array_combine(array_column($oc['items'], 'id_oc_item'), array_column($oc['items'], 'apropiaciones'))) ?>;

function filaAprop(idItem, fila) {
    fila = fila || { id_centro_costo: '', porcentaje: '' };
    const tr = document.createElement('tr');
    let opciones = '<option value="">-- Centro --</option>';
    centrosAprop.forEach(c => {
        const sel = (fila.id_centro_costo == c.id_centro_costo) ? 'selected' : '';
        opciones += `<option value="${c.id_centro_costo}" ${sel}>${c.tipo_auxiliar} ${c.codigo} — ${c.nombre}</option>`;
    });
    tr.innerHTML = `
        <td><select name="id_centro_costo[]" class="form-select form-select-sm">${opciones}</select></td>
        <td><input type="number" name="porcentaje[]" class="form-control form-control-sm" min="0" max="100" step="0.01" value="${fila.porcentaje || ''}"></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger btn-quitar">×</button></td>
    `;
    document.querySelector('#tablaAprop' + idItem + ' tbody').appendChild(tr);
    tr.querySelector('.btn-quitar').addEventListener('click', () => tr.remove());
}

document.querySelectorAll('.btn-agregar-fila-aprop').forEach(btn => {
    btn.addEventListener('click', () => filaAprop(btn.dataset.modal));
});

Object.keys(apropExistente).forEach(idItem => {
    const filas = apropExistente[idItem];
    if (filas.length) {
        filas.forEach(f => filaAprop(idItem, f));
    } else {
        filaAprop(idItem);
    }
});
</script>
<?= $this->endSection() ?>
