<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<!-- Ayuda de página -->
<div id="pageHelpTitle" class="d-none">Accesorios / Componentes</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-gear-wide-connected"></i></div>
        <div>
            <div class="help-item-title">¿Qué es un accesorio?</div>
            <div class="help-item-desc">Los accesorios son partes o componentes asociados a un vehículo: baterías, cubiertas, elementos del motor, etc.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Agregar accesorio</div>
            <div class="help-item-desc">Hacé click en "Nuevo Accesorio" y seleccioná a qué vehículo pertenece.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-qr-code"></i></div>
        <div>
            <div class="help-item-title">Código QR</div>
            <div class="help-item-desc">Cada accesorio tiene un QR único. Al escanearlo se muestra la información pública del accesorio sin necesidad de iniciar sesión.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-funnel"></i></div>
        <div>
            <div class="help-item-title">Filtrar accesorios</div>
            <div class="help-item-desc">Usá el botón "Filtrar" para abrir el panel lateral y filtrar por tipo, estado, vencimiento y más.</div>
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
// Valores únicos para selectores de filtro
$tiposUniqComp    = array_unique(array_filter(array_column($componentes, 'tipo_nombre')));
$seccionesUniq    = array_unique(array_filter(array_column($componentes, 'seccion_nombre')));
sort($tiposUniqComp); sort($seccionesUniq);
?>

<!-- Barra superior tipo CRM -->
<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="compGlobalSearch" class="form-control"
                   placeholder="Buscar accesorios..." autocomplete="off">
        </div>
    </div>
    <a href="<?= base_url('componentes/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Accesorio / Componente
    </a>
    <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
            <i class="bi bi-download me-1"></i>Exportar
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><button class="dropdown-item" id="compBtnExcel"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</button></li>
            <li><button class="dropdown-item" id="compBtnPdf"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i>PDF</button></li>
        </ul>
    </div>
    <button class="btn btn-outline-primary btn-sm" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#ocFiltrosComp">
        <i class="bi bi-filter me-1"></i>Filtrar
        <span id="compBadgeFiltros" class="badge bg-primary ms-1 d-none">0</span>
    </button>
</div>

<!-- Offcanvas filtros -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="ocFiltrosComp" style="width:300px">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold"><i class="bi bi-filter me-2"></i>Filtrar Accesorios / Componentes</h6>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-link btn-sm p-0 text-muted" id="compBtnLimpiar">Limpiar filtros</button>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
    </div>
    <div class="offcanvas-body">
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Equipo / Código</label>
            <input type="text" id="compFEquipo" class="form-control form-control-sm" placeholder="Código del equipo">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Tipo</label>
            <select id="compFTipo" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php foreach ($tiposUniqComp as $t): ?>
                <option value="<?= esc(strtolower($t)) ?>"><?= esc($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Sección</label>
            <select id="compFSeccion" class="form-select form-select-sm">
                <option value="">Todas</option>
                <?php foreach ($seccionesUniq as $s): ?>
                <option value="<?= esc(strtolower($s)) ?>"><?= esc($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Estado</label>
            <select id="compFEstado" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="vigente">Vigente</option>
                <option value="por vencer">Por Vencer</option>
                <option value="vencido">Vencido</option>
            </select>
        </div>
        <hr>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Fecha Alta</label>
            <input type="date" id="compFAltaDesde" class="form-control form-control-sm mb-1">
            <input type="date" id="compFAltaHasta" class="form-control form-control-sm">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Vencimiento</label>
            <input type="date" id="compFVencDesde" class="form-control form-control-sm mb-1">
            <input type="date" id="compFVencHasta" class="form-control form-control-sm">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Próx. Control</label>
            <input type="date" id="compFCtrlDesde" class="form-control form-control-sm mb-1">
            <input type="date" id="compFCtrlHasta" class="form-control form-control-sm">
        </div>
        <button type="button" class="btn btn-primary w-100 btn-sm mt-2" data-bs-dismiss="offcanvas">
            <i class="bi bi-check-lg me-1"></i>Aplicar filtros
        </button>
    </div>
</div>

<!-- Tabla -->
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover datatable-comp w-100 mb-0">
            <thead class="table-light">
                <tr>
                    <th class="no-export" style="width:30px"></th>
                    <th>#</th>
                    <th>Equipo</th>
                    <th>Descripción</th>
                    <th>Tipo</th>
                    <th>Sección</th>
                    <th>Cód. Trazabilidad</th>
                    <th>Lugar</th>
                    <th>Fecha Alta</th>
                    <th>Vencimiento</th>
                    <th>Próx. Control</th>
                    <th>Estado</th>
                    <th>Proveedor</th>
                    <th class="no-export"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($componentes as $c): ?>
                <?php
                    $estado  = $c['estado'] ?? 'vigente';
                    $estadoLabel = ['vigente' => 'Vigente', 'por_vencer' => 'Por Vencer', 'vencido' => 'Vencido'];
                    $estadoClass = ['vigente' => 'success', 'por_vencer' => 'warning', 'vencido' => 'danger'];
                    $consultaUrl = base_url('consulta/' . ($c['token_consulta'] ?? ''));
                    $certsDeEste = $certificadosPorComponente[$c['id_componente']] ?? [];
                ?>
                <tr>
                    <td class="no-export">
                        <?php if (!empty($certsDeEste)): ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-toggle-certs border-0"
                                data-id="<?= $c['id_componente'] ?>" title="Ver certificados">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                    <td><?= $c['id_componente'] ?></td>
                    <td>
                        <span class="fw-semibold"><?= esc($c['codigo']) ?></span>
                        <div class="text-muted" style="font-size:0.78rem"><?= esc($c['marca']) ?> <?= esc($c['modelo']) ?></div>
                    </td>
                    <td><?= esc($c['descripcion']) ?></td>
                    <td>
                        <span class="badge bg-light text-dark border"><?= esc($c['tipo_nombre'] ?? '—') ?></span>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border"><?= esc($c['seccion_nombre'] ?? '—') ?></span>
                    </td>
                    <td>
                        <?php if (!empty($c['codigo_trazabilidad'])): ?>
                            <span class="badge bg-light text-dark border"><?= esc($c['codigo_trazabilidad']) ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= !empty($c['lugar']) ? esc($c['lugar']) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= !empty($c['fecha_alta']) ? date('d/m/Y', strtotime($c['fecha_alta'])) : '—' ?></td>
                    <td>
                        <?php if ($estado === 'vencido'): ?>
                            <span class="text-danger fw-semibold"><i class="bi bi-x-circle me-1"></i><?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></span>
                        <?php elseif ($estado === 'por_vencer'): ?>
                            <span class="text-warning fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i><?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></span>
                        <?php else: ?>
                            <span class="text-success"><?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= !empty($c['fecha_proximo_control']) ? date('d/m/Y', strtotime($c['fecha_proximo_control'])) : '<span class="text-muted">—</span>' ?>
                    </td>
                    <td>
                        <span class="badge bg-<?= $estadoClass[$estado] ?? 'secondary' ?> bg-opacity-10 text-<?= $estadoClass[$estado] ?? 'secondary' ?> border border-<?= $estadoClass[$estado] ?? 'secondary' ?>">
                            <?= $estadoLabel[$estado] ?? ucfirst($estado) ?>
                        </span>
                    </td>
                    <td class="no-export" style="min-width:130px">
                        <?php if (!empty($c['id_proveedor'])):
                            $idProv  = (int)$c['id_proveedor'];
                            $nomProv = esc($proveedoresMap[$idProv] ?? '—');
                        ?>
                        <div class="small fw-semibold text-truncate" style="max-width:120px" title="<?= $nomProv ?>">
                            <?= $nomProv ?>
                        </div>
                        <?php else: ?>
                        <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap no-export">
                        <?php if (!empty($c['token_consulta'])): ?>
                        <button type="button"
                            class="btn btn-sm btn-outline-secondary"
                            title="Ver / Imprimir QR"
                            onclick="abrirQR('<?= esc($consultaUrl) ?>', '<?= esc($c['codigo']) ?>', '<?= esc($c['descripcion']) ?>', '<?= esc($c['id_componente']) ?>')">
                            <i class="bi bi-qr-code"></i>
                        </button>
                        <?php endif; ?>
                        <a href="<?= base_url('certificados/nuevo/'.$c['id_componente']) ?>"
                           class="btn btn-sm btn-outline-success" title="Nuevo Certificado">
                            <i class="bi bi-plus-circle"></i>
                        </a>
                        <a href="<?= base_url('componentes/editar/'.$c['id_componente']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#"
                           class="btn btn-sm btn-outline-danger btn-eliminar"
                           title="Eliminar"
                           data-url="<?= base_url('componentes/eliminar/'.$c['id_componente']) ?>"
                           data-mensaje="¿Eliminar este accesorio?">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Contenido de certificados por accesorio, usado por las filas desplegables -->
<?php
if (!function_exists('compCertEstado')) {
    function compCertEstado($hoy, $fechaVenc) {
        $venc = new DateTime($fechaVenc);
        $diff = (int)$hoy->diff($venc)->days;
        if ($venc < $hoy) return 'vencido';
        if ($diff <= 30)  return 'por_vencer';
        return 'vigente';
    }
}
$hoyComp = new DateTime();
?>
<?php foreach ($componentes as $c): ?>
<?php $certsDeEste = $certificadosPorComponente[$c['id_componente']] ?? []; ?>
<?php if (!empty($certsDeEste)): ?>
<template id="certsTpl<?= $c['id_componente'] ?>">
    <div class="p-2 bg-light">
        <div class="table-responsive">
            <table class="table table-sm table-bordered bg-white mb-0" style="font-size:0.82rem">
                <thead class="table-light">
                    <tr>
                        <th>N° Certificado</th>
                        <th>Entidad Certificadora</th>
                        <th>Emisión</th>
                        <th>Vencimiento</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($certsDeEste as $cert): ?>
                <?php
                    $estCert = compCertEstado($hoyComp, $cert['fecha_vencimiento']);
                    $ndocs   = $conteo_docs[$cert['id_certificado']] ?? 0;
                ?>
                <tr>
                    <td class="fw-semibold"><?= esc($cert['numero_certificado']) ?></td>
                    <td><?= esc($cert['entidad_certificadora']) ?></td>
                    <td><?= date('d/m/Y', strtotime($cert['fecha_emision'])) ?></td>
                    <td>
                        <?php if ($estCert === 'vencido'): ?>
                            <span class="text-danger fw-semibold"><i class="bi bi-x-circle me-1"></i><?= date('d/m/Y', strtotime($cert['fecha_vencimiento'])) ?></span>
                        <?php elseif ($estCert === 'por_vencer'): ?>
                            <span class="text-warning fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i><?= date('d/m/Y', strtotime($cert['fecha_vencimiento'])) ?></span>
                        <?php else: ?>
                            <span class="text-success"><?= date('d/m/Y', strtotime($cert['fecha_vencimiento'])) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($estCert === 'vencido'): ?>
                            <span class="badge bg-danger">Vencido</span>
                        <?php elseif ($estCert === 'por_vencer'): ?>
                            <span class="badge bg-warning text-dark">Por vencer</span>
                        <?php else: ?>
                            <span class="badge bg-success">Vigente</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap">
                        <a href="<?= base_url('certificados/documentos/'.$cert['id_certificado']) ?>"
                           class="btn btn-sm btn-outline-danger position-relative" title="Documentos PDF adjuntos">
                            <i class="bi bi-file-earmark-pdf"></i>
                            <?php if ($ndocs > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                  style="font-size:0.6rem"><?= $ndocs ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= base_url('certificados/editar/'.$cert['id_certificado']) ?>"
                           class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#"
                           class="btn btn-sm btn-outline-danger btn-eliminar"
                           title="Eliminar"
                           data-url="<?= base_url('certificados/eliminar/'.$cert['id_certificado']) ?>"
                           data-mensaje="¿Eliminar este certificado?">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</template>
<?php endif; ?>
<?php endforeach; ?>

<!-- Modal QR -->
<div class="modal fade" id="modalQR" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:#1a1a1a; color:#fff;">
                <h6 class="modal-title"><i class="bi bi-qr-code me-2"></i>Código QR del Accesorio</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <div class="mb-2 fw-semibold" id="qrEquipo"></div>
                <div class="text-muted small mb-3" id="qrDesc"></div>
                <canvas id="qrCanvas" class="d-block mx-auto" style="border:1px solid #eee; border-radius:8px; padding:8px;"></canvas>
                <div class="small text-muted mt-2">Escaneá para ver información del accesorio</div>
                <input type="hidden" id="qrUrl">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-outline-info btn-sm" onclick="window.open(document.getElementById('qrUrl').value, '_blank')">
                    <i class="bi bi-file-earmark-text me-1"></i>Informe
                </button>
                <button type="button" class="btn btn-primary btn-sm" onclick="imprimirQR()">
                    <i class="bi bi-printer me-1"></i>Imprimir QR
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>
<script>
// cols: 0=Desplegar, 1=#, 2=Equipo, 3=Desc, 4=Tipo, 5=Seccion, 6=CodTraz, 7=Lugar, 8=Alta, 9=Venc, 10=Control, 11=Estado, 12=Acciones
function compStrip(s) { return s.replace(/<[^>]*>/g, '').trim().toLowerCase(); }
function compParseDMY(str) {
    const clean = compStrip(str);
    if (!clean || clean === '—') return null;
    const p = clean.split('/');
    return p.length === 3 ? new Date(p[2], p[1]-1, p[0]) : null;
}
function compEnRango(celda, desde, hasta) {
    const d = compParseDMY(celda);
    if (!d) return true;
    if (desde && d < desde) return false;
    if (hasta && d > hasta) return false;
    return true;
}
function compInputDate(id) { const v = document.getElementById(id)?.value; return v ? new Date(v) : null; }

$.fn.dataTable.ext.search.push(function(settings, data) {
    if (!$(settings.nTable).hasClass('datatable-comp')) return true;

    const equipo  = (document.getElementById('compFEquipo')?.value  || '').trim().toLowerCase();
    const tipo    = (document.getElementById('compFTipo')?.value    || '').toLowerCase();
    const seccion = (document.getElementById('compFSeccion')?.value || '').toLowerCase();
    const estado  = (document.getElementById('compFEstado')?.value  || '').toLowerCase();

    if (equipo  && !compStrip(data[2]).includes(equipo))   return false;
    if (tipo    && !compStrip(data[4]).includes(tipo))     return false;
    if (seccion && !compStrip(data[5]).includes(seccion))  return false;
    if (estado  && !compStrip(data[11]).includes(estado))  return false;

    if (!compEnRango(data[8],  compInputDate('compFAltaDesde'), compInputDate('compFAltaHasta')))  return false;
    if (!compEnRango(data[9],  compInputDate('compFVencDesde'), compInputDate('compFVencHasta')))  return false;
    if (!compEnRango(data[10], compInputDate('compFCtrlDesde'), compInputDate('compFCtrlHasta')))  return false;

    return true;
});

$(document).ready(function() {
    const dtComp = $('.datatable-comp').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 10,
        responsive: true,
        dom: 'rtip',
        order: [[9, 'asc']],
        columnDefs: [{ orderable: false, searchable: false, targets: 0 }],
        buttons: [
            {
                extend: 'excelHtml5',
                className: 'buttons-excel d-none',
                exportOptions: { columns: ':not(.no-export)' },
                title: 'Accesorios-Componentes - <?= date('d/m/Y') ?>'
            },
            {
                extend: 'pdfHtml5',
                className: 'buttons-pdf d-none',
                exportOptions: { columns: ':not(.no-export)' },
                title: 'Accesorios-Componentes',
                pageSize: 'A4',
                orientation: 'landscape',
                customize: function(doc) { doc.defaultStyle.fontSize = 7; doc.styles.tableHeader.fontSize = 7; }
            }
        ]
    });

    document.getElementById('compGlobalSearch')?.addEventListener('input', function() {
        dtComp.search(this.value).draw();
    });

    // Desplegar / cerrar certificados de un accesorio, en la misma fila
    $('.datatable-comp tbody').on('click', '.btn-toggle-certs', function() {
        const btn  = this;
        const tr   = $(btn).closest('tr');
        const row  = dtComp.row(tr);
        const icon = btn.querySelector('i');
        const tpl  = document.getElementById('certsTpl' + btn.dataset.id);

        if (row.child.isShown()) {
            row.child.hide();
            icon.className = 'bi bi-chevron-right';
        } else if (tpl) {
            row.child(tpl.innerHTML).show();
            icon.className = 'bi bi-chevron-down';
        }
    });

    document.getElementById('compBtnExcel')?.addEventListener('click', () => dtComp.button('.buttons-excel').trigger());
    document.getElementById('compBtnPdf')?.addEventListener('click',   () => dtComp.button('.buttons-pdf').trigger());

    const compFIds = ['compFEquipo','compFTipo','compFSeccion','compFEstado',
                      'compFAltaDesde','compFAltaHasta','compFVencDesde','compFVencHasta','compFCtrlDesde','compFCtrlHasta'];

    function compActualizarBadge() {
        const n = compFIds.filter(id => { const el = document.getElementById(id); return el && el.value !== ''; }).length;
        const b = document.getElementById('compBadgeFiltros');
        if (b) { b.textContent = n; b.classList.toggle('d-none', n === 0); }
    }

    compFIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input',  () => { dtComp.draw(); compActualizarBadge(); });
            el.addEventListener('change', () => { dtComp.draw(); compActualizarBadge(); });
        }
    });

    document.getElementById('compBtnLimpiar')?.addEventListener('click', function() {
        compFIds.forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
        dtComp.draw();
        compActualizarBadge();
    });
});

// QR
function abrirQR(url, equipo, desc, id) {
    document.getElementById('qrEquipo').textContent = equipo + ' — Accesorio #' + id;
    document.getElementById('qrDesc').textContent   = desc || '';
    document.getElementById('qrUrl').value          = url;
    new QRious({ element: document.getElementById('qrCanvas'), value: url, size: 200, padding: 10, level: 'H' });
    new bootstrap.Modal(document.getElementById('modalQR')).show();
}

function imprimirQR() {
    const canvas  = document.getElementById('qrCanvas');
    const equipo  = document.getElementById('qrEquipo').textContent;
    const desc    = document.getElementById('qrDesc').textContent;
    const url     = document.getElementById('qrUrl').value;
    const imgData = canvas.toDataURL('image/png');
    const win = window.open('', '_blank');
    win.document.write(`<!DOCTYPE html><html><head><title>QR Accesorio</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 2rem; }
        img.qr { display: block; margin: 1rem auto; width: 220px; height: 220px; }
        .info  { font-size: .9rem; color: #333; margin-top: .4rem; }
        .url   { font-size: .65rem; color: #aaa; word-break: break-all; margin-top: .5rem; }
        @media print { body { padding: .5rem; } }
    </style></head><body>
    <div class="info"><strong>${equipo}</strong></div>
    <div class="info">${desc}</div>
    <img class="qr" src="${imgData}" />
    <div class="url">${url}</div>
    <script>window.onload=()=>{window.print();}<\/script>
    </body></html>`);
    win.document.close();
}
</script>
<?= $this->endSection() ?>

<?= $this->endSection() ?>
