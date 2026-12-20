<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<!-- Ayuda de página -->
<div id="pageHelpTitle" class="d-none">Certificados / Documentaciones</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Nueva documentación</div>
            <div class="help-item-desc">Hacé click en "Nueva Documentación" para registrar un certificado o documento asociado a un vehículo.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-paperclip"></i></div>
        <div>
            <div class="help-item-title">Archivos adjuntos</div>
            <div class="help-item-desc">Cada documentación puede tener archivos adjuntos (PDF, imágenes). Usá el ícono del clip para verlos o cargar nuevos.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-slash-circle"></i></div>
        <div>
            <div class="help-item-title">Deshabilitar</div>
            <div class="help-item-desc">Podés deshabilitar documentaciones que ya no estén activas sin eliminarlas, y rehabilitarlas cuando lo necesites.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-funnel"></i></div>
        <div>
            <div class="help-item-title">Filtrar certificados</div>
            <div class="help-item-desc">Usá el botón "Filtrar" para abrir el panel lateral y filtrar por equipo, tipo, estado y rangos de fecha.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-download"></i></div>
        <div>
            <div class="help-item-title">Exportar</div>
            <div class="help-item-desc">Descarga el listado visible (ya filtrado) en Excel o PDF.</div>
        </div>
    </div>
</div>

<?php
$estadoBadge = [
    'vigente'      => '<span class="badge bg-success">Vigente</span>',
    'por_vencer'   => '<span class="badge bg-warning text-dark">Por vencer</span>',
    'vencido'      => '<span class="badge bg-danger">Vencido</span>',
    'deshabilitado'=> '<span class="badge bg-secondary">Deshabilitado</span>',
];

// Valores únicos para filtros
$tiposUniqDoc  = array_unique(array_filter(array_column($documentaciones, 'tipo_codigo')));
sort($tiposUniqDoc);
?>

<!-- Barra superior tipo CRM -->
<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="docGlobalSearch" class="form-control"
                   placeholder="Buscar certificados..." autocomplete="off">
        </div>
    </div>
    <a href="<?= base_url('documentaciones/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nueva Documentación
    </a>
    <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
            <i class="bi bi-download me-1"></i>Exportar
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><button class="dropdown-item" id="docBtnExcel"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</button></li>
            <li><button class="dropdown-item" id="docBtnPdf"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i>PDF</button></li>
        </ul>
    </div>
    <button class="btn btn-outline-primary btn-sm" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#ocFiltrosDoc">
        <i class="bi bi-filter me-1"></i>Filtrar
        <span id="docBadgeFiltros" class="badge bg-primary ms-1 d-none">0</span>
    </button>
</div>

<!-- Offcanvas filtros -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="ocFiltrosDoc" style="width:300px">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold"><i class="bi bi-filter me-2"></i>Filtrar Certificados</h6>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-link btn-sm p-0 text-muted" id="docBtnLimpiar">Limpiar filtros</button>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
    </div>
    <div class="offcanvas-body">
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Equipo / Dominio</label>
            <input type="text" id="docFEquipo" class="form-control form-control-sm" placeholder="Código o dominio">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Tipo de Certificado</label>
            <select id="docFTipo" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php foreach ($tiposUniqDoc as $t): ?>
                <option value="<?= esc(strtolower($t)) ?>"><?= esc($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Estado</label>
            <select id="docFEstado" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="vigente">Vigente</option>
                <option value="por vencer">Por vencer</option>
                <option value="vencido">Vencido</option>
                <option value="deshabilitado">Deshabilitado</option>
            </select>
        </div>
        <hr>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Fecha</label>
            <input type="date" id="docFFechaDesde" class="form-control form-control-sm mb-1">
            <input type="date" id="docFFechaHasta" class="form-control form-control-sm">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Vencimiento</label>
            <input type="date" id="docFVencDesde" class="form-control form-control-sm mb-1">
            <input type="date" id="docFVencHasta" class="form-control form-control-sm">
        </div>
        <button type="button" class="btn btn-primary w-100 btn-sm mt-2" data-bs-dismiss="offcanvas">
            <i class="bi bi-check-lg me-1"></i>Aplicar filtros
        </button>
    </div>
</div>

<!-- Tabla -->
<div class="card">
    <div class="card-body p-0">
        <table id="tbl-doc" class="table table-hover mb-0" style="width:100%">
            <thead class="table-light">
                <tr>
                    <th>Equipo</th>
                    <th>Tipo</th>
                    <th>Descripción</th>
                    <th>Fecha</th>
                    <th>Vencimiento</th>
                    <th>Estado</th>
                    <th class="no-export">Archivos</th>
                    <th class="text-end no-export">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documentaciones as $d): ?>
                <tr>
                    <td>
                        <span class="fw-semibold text-primary"><?= esc($d['equipo_codigo']) ?></span>
                        <?php if ($d['dominio']): ?>
                        <br><small class="text-muted"><?= esc($d['dominio']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border"><?= esc($d['tipo_codigo']) ?></span>
                        <br><small class="text-muted"><?= esc($d['tipo_descripcion']) ?></small>
                    </td>
                    <td style="max-width:200px">
                        <span class="text-truncate d-block" title="<?= esc($d['descripcion']) ?>">
                            <?= esc(mb_strimwidth($d['descripcion'] ?? '—', 0, 60, '…')) ?>
                        </span>
                    </td>
                    <td><?= $d['fecha'] ? date('d/m/Y', strtotime($d['fecha'])) : '—' ?></td>
                    <td>
                        <?php if ($d['fecha_vencimiento']): ?>
                            <?= date('d/m/Y', strtotime($d['fecha_vencimiento'])) ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $estadoBadge[$d['estado']] ?? esc($d['estado']) ?></td>
                    <td class="no-export">
                        <a href="<?= base_url('documentaciones/archivos/' . $d['iddocumentacion']) ?>"
                           class="btn btn-sm btn-outline-secondary" title="Ver archivos">
                            <i class="bi bi-paperclip"></i>
                        </a>
                    </td>
                    <td class="text-end no-export">
                        <div class="d-flex justify-content-end gap-1">
                            <a href="<?= base_url('documentaciones/editar/' . $d['iddocumentacion']) ?>"
                               class="btn btn-sm btn-outline-warning" title="Editar">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary" type="button"
                                        data-bs-toggle="dropdown" title="Más opciones">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <?php if ($d['estado'] !== 'deshabilitado'): ?>
                                    <li>
                                        <form action="<?= base_url('documentaciones/cambiar-estado/' . $d['iddocumentacion']) ?>" method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="estado" value="deshabilitado">
                                            <button type="submit" class="dropdown-item text-secondary"
                                                    onclick="return confirm('¿Deshabilitar esta documentación?')">
                                                <i class="bi bi-slash-circle me-2"></i>Deshabilitar
                                            </button>
                                        </form>
                                    </li>
                                    <?php else: ?>
                                    <li>
                                        <form action="<?= base_url('documentaciones/cambiar-estado/' . $d['iddocumentacion']) ?>" method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="estado" value="vigente">
                                            <button type="submit" class="dropdown-item text-success">
                                                <i class="bi bi-check-circle me-2"></i>Rehabilitar
                                            </button>
                                        </form>
                                    </li>
                                    <?php endif; ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a href="<?= base_url('documentaciones/archivos/' . $d['iddocumentacion']) ?>"
                                           class="dropdown-item">
                                            <i class="bi bi-paperclip me-2"></i>Ver archivos
                                        </a>
                                    </li>
                                    <li>
                                        <a href="#"
                                           class="dropdown-item text-danger btn-eliminar"
                                           data-url="<?= base_url('documentaciones/eliminar/' . $d['iddocumentacion']) ?>"
                                           data-mensaje="¿Eliminar esta documentación y sus archivos? Esta acción no se puede deshacer.">
                                            <i class="bi bi-trash me-2"></i>Eliminar
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script>
// cols: 0=Equipo, 1=Tipo, 2=Desc, 3=Fecha, 4=Venc, 5=Estado, 6=Archivos(no-export), 7=Acciones(no-export)
function docStrip(s) { return s.replace(/<[^>]*>/g, '').trim().toLowerCase(); }
function docParseDMY(str) {
    const clean = docStrip(str);
    if (!clean || clean === '—') return null;
    const p = clean.split('/');
    return p.length === 3 ? new Date(p[2], p[1]-1, p[0]) : null;
}
function docEnRango(celda, desde, hasta) {
    const d = docParseDMY(celda);
    if (!d) return true;
    if (desde && d < desde) return false;
    if (hasta && d > hasta) return false;
    return true;
}
function docInputDate(id) { const v = document.getElementById(id)?.value; return v ? new Date(v) : null; }

$.fn.dataTable.ext.search.push(function(settings, data) {
    if (settings.nTable.id !== 'tbl-doc') return true;

    const equipo = (document.getElementById('docFEquipo')?.value  || '').trim().toLowerCase();
    const tipo   = (document.getElementById('docFTipo')?.value    || '').toLowerCase();
    const estado = (document.getElementById('docFEstado')?.value  || '').toLowerCase();

    if (equipo && !docStrip(data[0]).includes(equipo))  return false;
    if (tipo   && !docStrip(data[1]).includes(tipo))    return false;
    if (estado && docStrip(data[5]) !== estado)         return false;

    if (!docEnRango(data[3], docInputDate('docFFechaDesde'), docInputDate('docFFechaHasta'))) return false;
    if (!docEnRango(data[4], docInputDate('docFVencDesde'),  docInputDate('docFVencHasta')))  return false;

    return true;
});

$(document).ready(function() {
    const dtDoc = new DataTable('#tbl-doc', {
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        order: [[4, 'asc']],
        pageLength: 25,
        dom: 'rtip',
        columnDefs: [{ orderable: false, targets: [6, 7] }],
        buttons: [
            {
                extend: 'excelHtml5',
                className: 'buttons-excel d-none',
                exportOptions: { columns: ':not(.no-export)' },
                title: 'Certificados - <?= date('d/m/Y') ?>'
            },
            {
                extend: 'pdfHtml5',
                className: 'buttons-pdf d-none',
                exportOptions: { columns: ':not(.no-export)' },
                title: 'Certificados',
                pageSize: 'A4',
                orientation: 'landscape',
                customize: function(doc) { doc.defaultStyle.fontSize = 8; doc.styles.tableHeader.fontSize = 8; }
            }
        ]
    });

    document.getElementById('docGlobalSearch')?.addEventListener('input', function() {
        dtDoc.search(this.value).draw();
    });

    document.getElementById('docBtnExcel')?.addEventListener('click', () => dtDoc.button('.buttons-excel').trigger());
    document.getElementById('docBtnPdf')?.addEventListener('click',   () => dtDoc.button('.buttons-pdf').trigger());

    const docFIds = ['docFEquipo','docFTipo','docFEstado',
                     'docFFechaDesde','docFFechaHasta','docFVencDesde','docFVencHasta'];

    function docActualizarBadge() {
        const n = docFIds.filter(id => { const el = document.getElementById(id); return el && el.value !== ''; }).length;
        const b = document.getElementById('docBadgeFiltros');
        if (b) { b.textContent = n; b.classList.toggle('d-none', n === 0); }
    }

    docFIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input',  () => { dtDoc.draw(); docActualizarBadge(); });
            el.addEventListener('change', () => { dtDoc.draw(); docActualizarBadge(); });
        }
    });

    document.getElementById('docBtnLimpiar')?.addEventListener('click', function() {
        docFIds.forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
        dtDoc.draw();
        docActualizarBadge();
    });
});
</script>
<?= $this->endSection() ?>
