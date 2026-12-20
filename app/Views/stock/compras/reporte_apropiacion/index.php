<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $apropBadge = [
        'apropiada'    => '<span class="badge bg-success">Apropiada</span>',
        'parcial'      => '<span class="badge bg-warning text-dark">Parcial</span>',
        'sin_apropiar' => '<span class="badge bg-secondary">Sin apropiar</span>',
    ];
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-graph-up me-2"></i>Reporte de Apropiación</span>
        <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-download me-1"></i>Exportar
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><button class="dropdown-item" id="repBtnExcel"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</button></li>
            </ul>
        </div>
    </div>
    <div class="card-body">
        <form method="get" class="row g-2 mb-3">
            <div class="col-md-3">
                <label class="form-label small mb-0">Desde</label>
                <input type="date" name="desde" class="form-control form-control-sm" value="<?= esc($desde ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-0">Hasta</label>
                <input type="date" name="hasta" class="form-control form-control-sm" value="<?= esc($hasta ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-0">Centro de costo</label>
                <select name="id_centro_costo" class="form-select form-select-sm">
                    <option value="">-- Todos --</option>
                    <?php foreach ($centros as $c): ?>
                    <option value="<?= $c['id_centro_costo'] ?>" <?= $idCentroFiltro == $c['id_centro_costo'] ? 'selected' : '' ?>>
                        <?= esc($c['tipo_auxiliar'] . ' ' . $c['codigo'] . ' — ' . $c['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-sm btn-primary w-100">Filtrar</button>
            </div>
        </form>

        <table class="table table-hover datatable-rep w-100">
            <thead class="table-light">
                <tr>
                    <th>OC</th>
                    <th>Fecha</th>
                    <th>Proveedor</th>
                    <th>Centro de costo</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Apropiado</th>
                    <th class="text-end">Pendiente</th>
                    <th>Estado</th>
                    <th class="no-export">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($filas as $f): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($f['numero']) ?></td>
                    <td><?= date('d/m/Y', strtotime($f['fecha'])) ?></td>
                    <td><?= esc($f['proveedor_nombre'] ?? '—') ?></td>
                    <td><?= esc($f['centro_costo_nombre'] ?? '—') ?></td>
                    <td class="text-end">$<?= number_format($f['total'], 2, ',', '.') ?></td>
                    <td class="text-end">$<?= number_format($f['apropiado'], 2, ',', '.') ?></td>
                    <td class="text-end">$<?= number_format($f['pendiente'], 2, ',', '.') ?></td>
                    <td><?= $apropBadge[$f['estado_apropiacion']] ?? '' ?></td>
                    <td class="no-export">
                        <a href="<?= base_url('stock/compras/oc/ver/'.$f['id_orden_compra']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script>
$(document).ready(function() {
    const dtRep = $('.datatable-rep').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 25,
        dom: 'rtip',
        order: [[1, 'desc']],
        columnDefs: [{ orderable: false, targets: -1 }],
        buttons: [
            { extend: 'excelHtml5', className: 'buttons-excel d-none', exportOptions: { columns: ':not(.no-export)' }, title: 'Reporte de Apropiación - <?= date('d/m/Y') ?>' }
        ]
    });
    document.getElementById('repBtnExcel')?.addEventListener('click', () => dtRep.button('.buttons-excel').trigger());
});
</script>
<?= $this->endSection() ?>
