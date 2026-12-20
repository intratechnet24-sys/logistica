<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Circuitos</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Crear circuito</div>
            <div class="help-item-desc">Un circuito agrupa clientes en una ruta de reparto. Asigná zona, vehículo, chofer y los clientes en el orden de visita.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-map"></i></div>
        <div>
            <div class="help-item-title">Ver en mapa</div>
            <div class="help-item-desc">El ícono del mapa abre la vista de detalle con la ruta trazada.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-download"></i></div>
        <div>
            <div class="help-item-title">Exportar</div>
            <div class="help-item-desc">Descarga el listado visible en Excel.</div>
        </div>
    </div>
</div>

<?php if ($sin_cuenta ?? false): ?>
<div class="alert alert-warning">
    <i class="bi bi-exclamation-triangle me-2"></i>
    No tenés una cuenta activa seleccionada.
    <a href="<?= base_url('cuentas') ?>" class="alert-link">Ir a Mis Cuentas</a>
</div>
<?php endif; ?>

<!-- Barra superior -->
<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="flex-grow-1" style="min-width:160px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="cirGlobalSearch" class="form-control"
                   placeholder="Buscar circuitos..." autocomplete="off">
        </div>
    </div>

    <?php if (!($solo_ver ?? false)): ?>
    <a href="<?= base_url('circuitos/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nuevo
    </a>
    <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
            <i class="bi bi-download me-1"></i>Exportar
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><button class="dropdown-item" id="cirBtnExcel"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</button></li>
            <li><button class="dropdown-item" id="cirBtnPdf"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i>PDF</button></li>
        </ul>
    </div>
    <?php endif; ?>

    <button class="btn btn-outline-primary btn-sm" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#ocFiltrosCir">
        <i class="bi bi-filter me-1"></i>Filtrar
        <span id="cirBadgeFiltros" class="badge bg-primary ms-1 d-none">0</span>
    </button>
</div>

<!-- Offcanvas filtros -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="ocFiltrosCir" style="width:280px">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold"><i class="bi bi-filter me-2"></i>Filtrar Circuitos</h6>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-link btn-sm p-0 text-muted" id="cirBtnLimpiar">Limpiar</button>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
    </div>
    <div class="offcanvas-body">
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Zona</label>
            <input type="text" id="cirFZona" class="form-control form-control-sm" placeholder="Nombre de zona">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Vehículo / Dominio</label>
            <input type="text" id="cirFVehiculo" class="form-control form-control-sm" placeholder="Código o patente">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Chofer</label>
            <input type="text" id="cirFChofer" class="form-control form-control-sm" placeholder="Nombre o apellido">
        </div>
        <button type="button" class="btn btn-primary w-100 btn-sm mt-2" data-bs-dismiss="offcanvas">
            <i class="bi bi-check-lg me-1"></i>Aplicar filtros
        </button>
    </div>
</div>

<!-- Tabla -->
<div class="card">
    <div class="card-header"><i class="bi bi-map me-2"></i>Circuitos de Reparto</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover datatable-cir w-100 mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nro.</th>
                        <th>Descripción</th>
                        <th>Zona</th>
                        <th>Vehículo</th>
                        <th>Chofer</th>
                        <th class="no-export text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($circuitos as $c): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($c['nro_circuito']) ?></td>
                        <td><?= esc($c['descripcion'] ?? '—') ?></td>
                        <td>
                            <?php if (!empty($c['zona'])): ?>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                <?= esc($c['zona']) ?>
                            </span>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($c['vehiculo_codigo'])): ?>
                            <span class="fw-semibold small"><?= esc($c['vehiculo_codigo']) ?></span>
                            <?php if (!empty($c['vehiculo_dominio'])): ?>
                            <br><span class="badge bg-dark" style="font-size:.7rem;letter-spacing:.5px"><?= esc($c['vehiculo_dominio']) ?></span>
                            <?php endif; ?>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td class="small"><?= !empty($c['chofer_nombre']) ? esc($c['chofer_nombre'].' '.$c['chofer_apellido']) : '—' ?></td>
                        <td class="text-end text-nowrap no-export">
                            <a href="<?= base_url('circuitos/ver/'.$c['id']) ?>"
                               class="btn btn-sm btn-outline-info" title="Ver mapa y ruta">
                                <i class="bi bi-map"></i>
                            </a>
                            <?php if (!($solo_ver ?? false)): ?>
                            <a href="<?= base_url('circuitos/editar/'.$c['id']) ?>"
                               class="btn btn-sm btn-outline-warning" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="#"
                               class="btn btn-sm btn-outline-danger btn-eliminar"
                               data-url="<?= base_url('circuitos/eliminar/'.$c['id']) ?>"
                               data-mensaje="¿Eliminar el circuito <?= esc($c['nro_circuito']) ?>?"
                               title="Eliminar">
                                <i class="bi bi-trash"></i>
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<script>
function stripHtml(s) { return s.replace(/<[^>]*>/g, '').trim().toLowerCase(); }

// CIR cols: 0=Nro, 1=Desc, 2=Zona, 3=Vehículo, 4=Chofer
$.fn.dataTable.ext.search.push(function(settings, data) {
    if (!$(settings.nTable).hasClass('datatable-cir')) return true;
    const zona     = (document.getElementById('cirFZona')?.value     || '').trim().toLowerCase();
    const vehiculo = (document.getElementById('cirFVehiculo')?.value || '').trim().toLowerCase();
    const chofer   = (document.getElementById('cirFChofer')?.value   || '').trim().toLowerCase();
    if (zona     && !stripHtml(data[2]).includes(zona))     return false;
    if (vehiculo && !stripHtml(data[3]).includes(vehiculo)) return false;
    if (chofer   && !stripHtml(data[4]).includes(chofer))   return false;
    return true;
});

$(document).ready(function() {
    const dtCir = $('.datatable-cir').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 10,
        responsive: true,
        dom: 'rtip',
        order: [[0, 'asc']],
        buttons: [
            {
                extend: 'excelHtml5',
                className: 'buttons-excel d-none',
                exportOptions: { columns: ':not(.no-export)' },
                title: 'Circuitos - <?= date('d/m/Y') ?>'
            },
            {
                extend: 'pdfHtml5',
                className: 'buttons-pdf d-none',
                exportOptions: { columns: ':not(.no-export)' },
                title: 'Circuitos de Reparto',
                pageSize: 'A4',
                orientation: 'landscape',
                customize: function(doc) { doc.defaultStyle.fontSize = 9; doc.styles.tableHeader.fontSize = 9; }
            }
        ]
    });

    document.getElementById('cirGlobalSearch')?.addEventListener('input', function() {
        dtCir.search(this.value).draw();
    });

    document.getElementById('cirBtnExcel')?.addEventListener('click', () => dtCir.button('.buttons-excel').trigger());
    document.getElementById('cirBtnPdf')?.addEventListener('click',   () => dtCir.button('.buttons-pdf').trigger());

    const cirFIds = ['cirFZona','cirFVehiculo','cirFChofer'];

    function cirActualizarBadge() {
        const n = cirFIds.filter(id => { const el = document.getElementById(id); return el && el.value !== ''; }).length;
        const b = document.getElementById('cirBadgeFiltros');
        if (b) { b.textContent = n; b.classList.toggle('d-none', n === 0); }
    }

    cirFIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input',  () => { dtCir.draw(); cirActualizarBadge(); });
            el.addEventListener('change', () => { dtCir.draw(); cirActualizarBadge(); });
        }
    });

    document.getElementById('cirBtnLimpiar')?.addEventListener('click', function() {
        cirFIds.forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
        dtCir.draw();
        cirActualizarBadge();
    });
});
</script>
<?= $this->endSection() ?>
