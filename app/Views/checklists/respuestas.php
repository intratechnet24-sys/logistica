<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<a href="<?= base_url('checklists') ?>" class="btn btn-sm btn-outline-secondary mb-3">
    <i class="bi bi-arrow-left me-1"></i>Volver a Checklists
</a>

<div class="card mb-3">
    <div class="card-header">
        <i class="bi bi-clipboard-check me-2"></i>
        <strong><?= esc($checklist['codigo']) ?></strong> — <?= esc($checklist['nombre']) ?>
    </div>
</div>

<!-- Barra superior -->
<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="clGlobalSearch" class="form-control"
                   placeholder="Buscar respuestas..." autocomplete="off">
        </div>
    </div>
    <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
            <i class="bi bi-download me-1"></i>Exportar
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><button class="dropdown-item" id="clBtnExcel"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</button></li>
            <li><button class="dropdown-item" id="clBtnPdf"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i>PDF</button></li>
        </ul>
    </div>
    <button class="btn btn-outline-primary btn-sm" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#ocFiltrosCl">
        <i class="bi bi-filter me-1"></i>Filtrar
        <span id="clBadgeFiltros" class="badge bg-primary ms-1 d-none">0</span>
    </button>
</div>

<!-- Offcanvas filtros -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="ocFiltrosCl" style="width:300px">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold"><i class="bi bi-filter me-2"></i>Filtrar Respuestas</h6>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-link btn-sm p-0 text-muted" id="clBtnLimpiar">Limpiar filtros</button>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
    </div>
    <div class="offcanvas-body">
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Fecha desde</label>
            <input type="date" id="clFFechaDesde" class="form-control form-control-sm">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Fecha hasta</label>
            <input type="date" id="clFFechaHasta" class="form-control form-control-sm">
        </div>
        <hr>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Vehículo</label>
            <input type="text" id="clFVehiculo" class="form-control form-control-sm" placeholder="Código o dominio">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Conductor</label>
            <input type="text" id="clFConductor" class="form-control form-control-sm" placeholder="Nombre o apellido">
        </div>
        <button type="button" class="btn btn-primary w-100 btn-sm mt-2" data-bs-dismiss="offcanvas">
            <i class="bi bi-check-lg me-1"></i>Aplicar filtros
        </button>
    </div>
</div>

<!-- Tabla -->
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover datatable-cl w-100 mb-0">
            <thead class="table-light">
                <tr>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Vehículo</th>
                    <th>Dominio</th>
                    <th>Conductor</th>
                    <th class="no-export"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($respuestas as $r): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($r['fecha_hora'])) ?></td>
                    <td><?= date('H:i', strtotime($r['fecha_hora'])) ?></td>
                    <td class="fw-semibold"><?= esc($r['equipo_codigo'] ?? '—') ?></td>
                    <td>
                        <?php if (!empty($r['dominio'])): ?>
                        <span class="badge bg-dark"><?= esc($r['dominio']) ?></span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?= esc(trim(($r['conductor_nombre'] ?? '') . ' ' . ($r['conductor_apellido'] ?? ''))) ?: '—' ?></td>
                    <td class="text-end no-export">
                        <a href="<?= base_url('checklists/ver-respuesta/'.$r['id']) ?>"
                           class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye me-1"></i>Ver detalle
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (empty($respuestas)): ?>
<div class="text-center py-5 text-muted">
    <i class="bi bi-inbox" style="font-size:2.5rem;opacity:.3"></i>
    <p class="mt-3 mb-0">Todavía no hay respuestas registradas para este checklist.</p>
</div>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script>
const CL_COL = { fecha: 0, hora: 1, vehiculo: 2, dominio: 3, conductor: 4 };

function stripHtml(s) { return s.replace(/<[^>]*>/g, '').trim().toLowerCase(); }

function clParseDMY(str) {
    if (!str) return null;
    const p = str.trim().split('/');
    return p.length === 3 ? new Date(p[2], p[1]-1, p[0]) : null;
}

$.fn.dataTable.ext.search.push(function(settings, data) {
    if (!$(settings.nTable).hasClass('datatable-cl')) return true;

    const vehiculo  = (document.getElementById('clFVehiculo')?.value  || '').trim().toLowerCase();
    const conductor = (document.getElementById('clFConductor')?.value || '').trim().toLowerCase();
    const desde     = document.getElementById('clFFechaDesde')?.value;
    const hasta     = document.getElementById('clFFechaHasta')?.value;

    if (vehiculo  && !stripHtml(data[CL_COL.vehiculo]).includes(vehiculo) && !stripHtml(data[CL_COL.dominio]).includes(vehiculo))   return false;
    if (conductor && !stripHtml(data[CL_COL.conductor]).includes(conductor)) return false;

    if (desde || hasta) {
        const d = clParseDMY(data[CL_COL.fecha]);
        if (d) {
            if (desde && d < new Date(desde)) return false;
            if (hasta && d > new Date(hasta))  return false;
        }
    }

    return true;
});

$(document).ready(function() {
    const dtCl = $('.datatable-cl').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 10,
        responsive: true,
        dom: 'rtip',
        order: [[0, 'desc'], [1, 'desc']],
        buttons: [
            {
                extend: 'excelHtml5',
                className: 'buttons-excel d-none',
                exportOptions: { columns: ':not(.no-export)' },
                title: '<?= esc($checklist['codigo']) ?> - Respuestas - <?= date('d/m/Y') ?>'
            },
            {
                extend: 'pdfHtml5',
                className: 'buttons-pdf d-none',
                exportOptions: { columns: ':not(.no-export)' },
                title: '<?= esc($checklist['codigo']) ?> — <?= esc($checklist['nombre']) ?>',
                pageSize: 'A4',
                orientation: 'landscape',
                customize: function(doc) { doc.defaultStyle.fontSize = 9; doc.styles.tableHeader.fontSize = 9; }
            }
        ]
    });

    document.getElementById('clGlobalSearch')?.addEventListener('input', function() {
        dtCl.search(this.value).draw();
    });

    document.getElementById('clBtnExcel')?.addEventListener('click', () => dtCl.button('.buttons-excel').trigger());
    document.getElementById('clBtnPdf')?.addEventListener('click',   () => dtCl.button('.buttons-pdf').trigger());

    const clFIds = ['clFFechaDesde','clFFechaHasta','clFVehiculo','clFConductor'];

    function clActualizarBadge() {
        const n = clFIds.filter(id => { const el = document.getElementById(id); return el && el.value !== ''; }).length;
        const b = document.getElementById('clBadgeFiltros');
        if (b) { b.textContent = n; b.classList.toggle('d-none', n === 0); }
    }

    clFIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input',  () => { dtCl.draw(); clActualizarBadge(); });
            el.addEventListener('change', () => { dtCl.draw(); clActualizarBadge(); });
        }
    });

    document.getElementById('clBtnLimpiar')?.addEventListener('click', function() {
        clFIds.forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
        dtCl.draw();
        clActualizarBadge();
    });
});
</script>
<?= $this->endSection() ?>
