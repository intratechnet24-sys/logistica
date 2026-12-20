<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<!-- Ayuda de página -->
<div id="pageHelpTitle" class="d-none">Vehículos / Equipos</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Agregar un vehículo</div>
            <div class="help-item-desc">Hacé click en "Nuevo Equipo" para registrar un vehículo o equipo. Podés ingresar marca, modelo, año, patente y otros datos.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-eye"></i></div>
        <div>
            <div class="help-item-title">Ver detalle</div>
            <div class="help-item-desc">Hacé click en el nombre del vehículo para ver sus accesorios y certificados asociados.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-pencil"></i></div>
        <div>
            <div class="help-item-title">Editar o eliminar</div>
            <div class="help-item-desc">Usá los botones de la columna "Acciones" para editar los datos o eliminar el vehículo. Al eliminar, se borran también sus accesorios y certificados.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-funnel"></i></div>
        <div>
            <div class="help-item-title">Buscar y filtrar</div>
            <div class="help-item-desc">Usá el cuadro de búsqueda para filtrar globalmente. El botón "Filtrar" abre un panel lateral con filtros por Dominio, Marca, Modelo, Estado y Fecha de Alta.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-list-ul"></i></div>
        <div>
            <div class="help-item-title">Vista Lista / Cuadrícula</div>
            <div class="help-item-desc">Alterná entre tabla y tarjetas con los botones de arriba a la izquierda. "Exportar" descarga el listado visible en Excel o PDF.</div>
        </div>
    </div>
</div>

<!-- Barra superior tipo CRM -->
<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="btn-group btn-group-sm" role="group" aria-label="Tipo de vista">
        <button type="button" id="eqBtnVistaLista" class="btn btn-outline-secondary active" title="Vista de lista">
            <i class="bi bi-list-ul"></i>
        </button>
        <button type="button" id="eqBtnVistaGrid" class="btn btn-outline-secondary" title="Vista de cuadrícula">
            <i class="bi bi-grid-3x3-gap-fill"></i>
        </button>
    </div>
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="eqGlobalSearch" class="form-control"
                   placeholder="Buscar vehículos..." autocomplete="off">
        </div>
    </div>
    <?php if (session('rol_activo') !== 'conductor'): ?>
    <a href="<?= base_url('equipos/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Equipo
    </a>
    <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
            <i class="bi bi-download me-1"></i>Exportar
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><button class="dropdown-item" id="eqBtnExcel"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</button></li>
            <li><button class="dropdown-item" id="eqBtnPdf"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i>PDF</button></li>
        </ul>
    </div>
    <button class="btn btn-outline-primary btn-sm" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#ocFiltrosEq">
        <i class="bi bi-filter me-1"></i>Filtrar
        <span id="eqBadgeFiltros" class="badge bg-primary ms-1 d-none">0</span>
    </button>
    <?php endif; ?>
</div>

<!-- Offcanvas filtros -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="ocFiltrosEq" style="width:300px">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold"><i class="bi bi-filter me-2"></i>Filtrar Vehículos</h6>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-link btn-sm p-0 text-muted" id="eqBtnLimpiar">Limpiar filtros</button>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
    </div>
    <div class="offcanvas-body">
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Dominio / Patente</label>
            <input type="text" id="eqFDominio" class="form-control form-control-sm text-uppercase" placeholder="ABC 123">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Marca</label>
            <input type="text" id="eqFMarca" class="form-control form-control-sm" placeholder="Toyota, Ford...">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Modelo</label>
            <input type="text" id="eqFModelo" class="form-control form-control-sm" placeholder="Hilux, Ranger...">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Estado</label>
            <select id="eqFEstado" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
            </select>
        </div>
        <hr>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Fecha de Alta</label>
            <input type="date" id="eqFAltaDesde" class="form-control form-control-sm mb-1" placeholder="Desde">
            <input type="date" id="eqFAltaHasta" class="form-control form-control-sm" placeholder="Hasta">
        </div>
        <button type="button" class="btn btn-primary w-100 btn-sm mt-2" data-bs-dismiss="offcanvas">
            <i class="bi bi-check-lg me-1"></i>Aplicar filtros
        </button>
    </div>
</div>

<!-- Vista Lista -->
<div id="eqVistaLista">
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover datatable-eq w-100 mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Código</th>
                    <th>Dominio</th>
                    <th>Descripción</th>
                    <th>Marca</th>
                    <th>Modelo</th>
                    <th>Estado</th>
                    <th>Alta</th>
                    <th class="no-export"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($equipos as $eq): ?>
                <tr style="cursor:pointer" onclick="window.location='<?= base_url('equipos/ver/'.$eq['id_equipo']) ?>'">
                    <td><?= $eq['id_equipo'] ?></td>
                    <td class="fw-semibold"><?= esc($eq['codigo']) ?></td>
                    <td><?= !empty($eq['dominio']) ? esc($eq['dominio']) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= esc($eq['descripcion']) ?></td>
                    <td><?= !empty($eq['marca_nombre']) ? esc($eq['marca_nombre']) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= esc($eq['modelo']) ?></td>
                    <td>
                        <?php if ($eq['estado']): ?>
                            <span class="badge bg-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td><?= date('d/m/Y', strtotime($eq['fecha_alta'])) ?></td>
                    <td class="text-nowrap no-export" onclick="event.stopPropagation()">
                        <?php if (!empty($eq['token_consulta'])): ?>
                        <button type="button"
                            class="btn btn-sm btn-outline-secondary"
                            title="Ver / Imprimir QR del equipo"
                            onclick="abrirQR('<?= base_url('consulta/equipo/' . $eq['token_consulta']) ?>', '<?= esc($eq['codigo']) ?>', '<?= esc($eq['descripcion']) ?>')">
                            <i class="bi bi-qr-code"></i>
                        </button>
                        <?php endif; ?>
                        <a href="<?= base_url('equipos/ver/'.$eq['id_equipo']) ?>" class="btn btn-sm btn-outline-info" title="Ver">
                            <i class="bi bi-eye"></i>
                        </a>
                        <?php if (!empty($eq['checklists'])): ?>
                        <div class="dropdown d-inline-block">
                            <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle"
                                    data-bs-toggle="dropdown" title="Cargar checklist">
                                <i class="bi bi-clipboard-check"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                <?php foreach ($eq['checklists'] as $cl): ?>
                                <li>
                                    <a class="dropdown-item" href="<?= base_url('checklists/responder/'.$cl['id'].'/'.$eq['id_equipo']) ?>">
                                        <i class="bi bi-play-fill me-1 text-primary"></i><?= esc($cl['codigo']) ?> — <?= esc($cl['nombre']) ?>
                                    </a>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php else: ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Sin checklists asignados">
                            <i class="bi bi-clipboard-check"></i>
                        </button>
                        <?php endif; ?>
                        <?php if (session('rol_activo') !== 'conductor'): ?>
                        <a href="<?= base_url('equipos/editar/'.$eq['id_equipo']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#"
                           class="btn btn-sm btn-outline-danger btn-eliminar"
                           data-url="<?= base_url('equipos/eliminar/'.$eq['id_equipo']) ?>"
                           data-mensaje="¿Desactivar este equipo?"
                           title="Desactivar">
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

<!-- Vista Cuadrícula -->
<div id="eqVistaGrid" class="d-none">
    <?php if (empty($equipos)): ?>
    <div class="card"><div class="card-body text-center text-muted py-5">Sin vehículos registrados.</div></div>
    <?php else: ?>
    <div class="row g-3" id="eqGridContainer">
        <?php
            $alertaInfo = [
                'vencido' => ['label' => 'Vencido',    'class' => 'bg-danger'],
                'alerta'  => ['label' => 'Por vencer',  'class' => 'bg-warning text-dark'],
                'ok'      => ['label' => 'Al día',      'class' => 'bg-success'],
            ];
        ?>
        <?php foreach ($equipos as $eq): ?>
        <?php $al = $alertaInfo[$eq['estado_alerta']] ?? $alertaInfo['ok']; ?>
        <div class="col-sm-6 col-lg-4 col-xl-3 eq-grid-item"
             data-buscar="<?= esc(strtolower($eq['codigo'].' '.$eq['dominio'].' '.$eq['descripcion'].' '.$eq['marca_nombre'].' '.$eq['modelo']), 'attr') ?>">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <a href="<?= base_url('equipos/ver/'.$eq['id_equipo']) ?>" class="fw-semibold text-decoration-none">
                        <?= esc($eq['codigo']) ?>
                    </a>
                    <?php if (!empty($eq['dominio'])): ?>
                    <span class="badge bg-dark"><?= esc($eq['dominio']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-body pb-2">
                    <?php if (!empty($eq['descripcion'])): ?>
                    <div class="text-muted small mb-1"><?= esc($eq['descripcion']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($eq['marca_nombre']) || !empty($eq['modelo'])): ?>
                    <div class="text-muted small mb-2"><?= esc(trim($eq['marca_nombre'].' '.$eq['modelo'])) ?></div>
                    <?php endif; ?>
                    <div class="d-flex gap-1 flex-wrap mb-2">
                        <span class="badge <?= $eq['estado'] ? 'bg-success' : 'bg-secondary' ?>"><?= $eq['estado'] ? 'Activo' : 'Inactivo' ?></span>
                        <span class="badge <?= $al['class'] ?>"><?= $al['label'] ?></span>
                    </div>

                    <?php if (!empty($eq['checklists'])): ?>
                    <hr class="my-2">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($eq['checklists'] as $cl): ?>
                        <li class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="fw-semibold small"><?= esc($cl['codigo']) ?></span>
                                <span class="text-muted small ms-1">— <?= esc($cl['nombre']) ?></span>
                            </div>
                            <a href="<?= base_url('checklists/responder/'.$cl['id'].'/'.$eq['id_equipo']) ?>"
                               class="btn btn-sm btn-primary py-0 px-2" style="font-size:.75rem">
                                <i class="bi bi-play-fill me-1"></i>Iniciar
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end gap-1">
                    <?php if (!empty($eq['token_consulta'])): ?>
                    <button type="button" class="btn btn-sm btn-outline-secondary" title="Ver / Imprimir QR del equipo"
                        onclick="abrirQR('<?= base_url('consulta/equipo/' . $eq['token_consulta']) ?>', '<?= esc($eq['codigo']) ?>', '<?= esc($eq['descripcion']) ?>')">
                        <i class="bi bi-qr-code"></i>
                    </button>
                    <?php endif; ?>
                    <a href="<?= base_url('equipos/ver/'.$eq['id_equipo']) ?>" class="btn btn-sm btn-outline-info" title="Ver"><i class="bi bi-eye"></i></a>
                    <?php if (session('rol_activo') !== 'conductor'): ?>
                    <a href="<?= base_url('equipos/editar/'.$eq['id_equipo']) ?>" class="btn btn-sm btn-outline-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Modal QR Equipo -->
<div class="modal fade" id="modalQREquipo" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:#1a1a1a; color:#fff;">
                <h6 class="modal-title"><i class="bi bi-qr-code me-2"></i>Código QR del Vehículo</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-4">
                <div class="mb-1 fw-semibold" id="qrEqCodigo"></div>
                <div class="text-muted small mb-3" id="qrEqDesc"></div>
                <canvas id="qrEqCanvas" class="d-block mx-auto" style="border:1px solid #eee; border-radius:8px; padding:8px;"></canvas>
                <div class="small text-muted mt-2">Escaneá para ver accesorios, certificados y documentación</div>
                <input type="hidden" id="qrEqUrl">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-outline-info btn-sm" onclick="window.open(document.getElementById('qrEqUrl').value, '_blank')">
                    <i class="bi bi-file-earmark-text me-1"></i>Informe
                </button>
                <button type="button" class="btn btn-primary btn-sm" onclick="imprimirQREquipo()">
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
// Índices de columna
const EQ_COL = { dominio: 2, marca: 4, modelo: 5, estado: 6, alta: 7 };

function stripHtml(s) { return s.replace(/<[^>]*>/g, '').trim().toLowerCase(); }

function eqParseDMY(str) {
    if (!str || str === '—') return null;
    const p = str.split('/');
    return p.length === 3 ? new Date(p[2], p[1]-1, p[0]) : null;
}
function eqEnRango(celda, desde, hasta) {
    const d = eqParseDMY(stripHtml(celda));
    if (!d) return true;
    if (desde && d < desde) return false;
    if (hasta && d > hasta) return false;
    return true;
}
function eqInputDate(id) {
    const v = document.getElementById(id)?.value;
    return v ? new Date(v) : null;
}

$.fn.dataTable.ext.search.push(function(settings, data) {
    if (!$(settings.nTable).hasClass('datatable-eq')) return true;

    const dominio = (document.getElementById('eqFDominio')?.value || '').trim().toUpperCase();
    const marca   = (document.getElementById('eqFMarca')?.value   || '').trim().toLowerCase();
    const modelo  = (document.getElementById('eqFModelo')?.value  || '').trim().toLowerCase();
    const estado  = (document.getElementById('eqFEstado')?.value  || '').toLowerCase();

    if (dominio && !data[EQ_COL.dominio].toUpperCase().includes(dominio))         return false;
    if (marca   && !stripHtml(data[EQ_COL.marca]).includes(marca))                return false;
    if (modelo  && !stripHtml(data[EQ_COL.modelo]).includes(modelo))              return false;
    if (estado  && stripHtml(data[EQ_COL.estado]) !== estado)                     return false;
    if (!eqEnRango(data[EQ_COL.alta], eqInputDate('eqFAltaDesde'), eqInputDate('eqFAltaHasta'))) return false;

    return true;
});

$(document).ready(function() {
    const dtEq = $('.datatable-eq').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 10,
        responsive: true,
        dom: 'rtip',
        order: [[0, 'desc']],
        buttons: [
            {
                extend: 'excelHtml5',
                className: 'buttons-excel d-none',
                exportOptions: { columns: ':not(.no-export)' },
                title: 'Vehículos - <?= date('d/m/Y') ?>'
            },
            {
                extend: 'pdfHtml5',
                className: 'buttons-pdf d-none',
                exportOptions: { columns: ':not(.no-export)' },
                title: 'Vehículos',
                pageSize: 'A4',
                orientation: 'landscape',
                customize: function(doc) { doc.defaultStyle.fontSize = 8; doc.styles.tableHeader.fontSize = 8; }
            }
        ]
    });

    // Búsqueda global (tabla + cuadrícula)
    document.getElementById('eqGlobalSearch')?.addEventListener('input', function() {
        dtEq.search(this.value).draw();
        eqFiltrarGrid(this.value);
    });

    function eqFiltrarGrid(texto) {
        const q = (texto || '').trim().toLowerCase();
        document.querySelectorAll('.eq-grid-item').forEach(item => {
            item.style.display = (!q || item.dataset.buscar.includes(q)) ? '' : 'none';
        });
    }

    // Toggle Lista / Cuadrícula (recuerda la elección en este navegador)
    const eqVistaLista = document.getElementById('eqVistaLista');
    const eqVistaGrid  = document.getElementById('eqVistaGrid');
    const eqBtnLista   = document.getElementById('eqBtnVistaLista');
    const eqBtnGrid    = document.getElementById('eqBtnVistaGrid');

    function eqMostrarVista(vista) {
        const esGrid = vista === 'grid';
        eqVistaLista.classList.toggle('d-none', esGrid);
        eqVistaGrid.classList.toggle('d-none', !esGrid);
        eqBtnLista.classList.toggle('active', !esGrid);
        eqBtnGrid.classList.toggle('active', esGrid);
        if (esGrid) eqFiltrarGrid(document.getElementById('eqGlobalSearch')?.value);
        try { localStorage.setItem('eqVista', vista); } catch (e) {}
    }

    eqBtnLista?.addEventListener('click', () => eqMostrarVista('lista'));
    eqBtnGrid?.addEventListener('click',  () => eqMostrarVista('grid'));

    let eqVistaGuardada = 'lista';
    try { eqVistaGuardada = localStorage.getItem('eqVista') || 'lista'; } catch (e) {}
    eqMostrarVista(eqVistaGuardada);

    // Exportar
    document.getElementById('eqBtnExcel')?.addEventListener('click', () => dtEq.button('.buttons-excel').trigger());
    document.getElementById('eqBtnPdf')?.addEventListener('click',   () => dtEq.button('.buttons-pdf').trigger());

    // Filtros
    const eqFIds = ['eqFDominio','eqFMarca','eqFModelo','eqFEstado','eqFAltaDesde','eqFAltaHasta'];

    function eqActualizarBadge() {
        const n = eqFIds.filter(id => { const el = document.getElementById(id); return el && el.value !== ''; }).length;
        const b = document.getElementById('eqBadgeFiltros');
        if (b) { b.textContent = n; b.classList.toggle('d-none', n === 0); }
    }

    eqFIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input',  () => { dtEq.draw(); eqActualizarBadge(); });
            el.addEventListener('change', () => { dtEq.draw(); eqActualizarBadge(); });
        }
    });

    document.getElementById('eqBtnLimpiar')?.addEventListener('click', function() {
        eqFIds.forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
        dtEq.draw();
        eqActualizarBadge();
    });

    // Pre-aplicar filtro de estado si viene por URL (ej: ?estado=activo desde el dashboard)
    const estadoUrl = new URLSearchParams(window.location.search).get('estado');
    if (estadoUrl) {
        const selEstado = document.getElementById('eqFEstado');
        if (selEstado) {
            selEstado.value = estadoUrl.toLowerCase();
            dtEq.draw();
            eqActualizarBadge();
        }
    }
});

// QR
function abrirQR(url, codigo, desc) {
    document.getElementById('qrEqCodigo').textContent = codigo;
    document.getElementById('qrEqDesc').textContent   = desc || '';
    document.getElementById('qrEqUrl').value          = url;
    new QRious({ element: document.getElementById('qrEqCanvas'), value: url, size: 200, padding: 10, level: 'H' });
    new bootstrap.Modal(document.getElementById('modalQREquipo')).show();
}

function imprimirQREquipo() {
    const canvas  = document.getElementById('qrEqCanvas');
    const codigo  = document.getElementById('qrEqCodigo').textContent;
    const desc    = document.getElementById('qrEqDesc').textContent;
    const url     = document.getElementById('qrEqUrl').value;
    const imgData = canvas.toDataURL('image/png');
    const win = window.open('', '_blank');
    win.document.write(`<!DOCTYPE html><html><head><title>QR ${codigo}</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 2rem; }
        img.qr { display: block; margin: 1rem auto; width: 220px; height: 220px; }
        .info  { font-size: .9rem; color: #333; margin-top: .4rem; }
        .url   { font-size: .65rem; color: #aaa; word-break: break-all; margin-top: .5rem; }
        @media print { body { padding: .5rem; } }
    </style></head><body>
    <div class="info"><strong>${codigo}</strong></div>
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
