<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

<div id="pageHelpTitle" class="d-none">Rutas de Reparto</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-signpost-2"></i></div>
        <div>
            <div class="help-item-title">¿Qué es una ruta?</div>
            <div class="help-item-desc">Se crea automáticamente cuando un conductor inicia un circuito desde su celular. Queda "Activa" mientras recorre las visitas, y pasa a "Finalizada" cuando termina.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-eye"></i></div>
        <div>
            <div class="help-item-title">Ver detalle</div>
            <div class="help-item-desc">Muestra el recorrido del conductor en el mapa y el detalle de cada cliente visitado, con hora y ubicación.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-funnel"></i></div>
        <div>
            <div class="help-item-title">Buscar, filtrar y exportar</div>
            <div class="help-item-desc">El buscador filtra por circuito o conductor. "Filtrar" abre un panel con filtros por estado, conductor y rango de fechas. "Exportar" descarga la tabla visible en Excel.</div>
        </div>
    </div>
</div>

<!-- Barra superior CRM -->
<div class="card mb-3" style="border-radius:10px;box-shadow:none;border:1px solid #e2e8f0">
    <div class="card-body py-2 px-3 d-flex align-items-center gap-2 flex-wrap">
        <i class="bi bi-search text-muted"></i>
        <input type="text" id="buscador" placeholder="Buscar por circuito o conductor..."
               class="form-control form-control-sm border-0 shadow-none flex-grow-1" style="outline:none">
        <div class="d-flex gap-2 ms-auto">
            <button id="btnExportar" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-download me-1"></i>Exportar
            </button>
            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="offcanvas" data-bs-target="#offcanvasFiltros">
                <i class="bi bi-funnel me-1"></i>Filtrar
            </button>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-signpost-2 text-muted"></i>
        <span>Rutas de Reparto</span>
        <span class="badge bg-secondary ms-1"><?= count($rutas) ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table id="tablaRutas" class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Circuito</th>
                        <th>Conductor</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Duración</th>
                        <th>Estado</th>
                        <th class="text-center">Visitas</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rutas as $r): ?>
                    <?php
                        // Duración
                        if ($r['fecha_fin']) {
                            $seg  = strtotime($r['fecha_fin']) - strtotime($r['fecha_inicio']);
                            $h    = floor($seg / 3600);
                            $m    = floor(($seg % 3600) / 60);
                            $dur  = $h > 0 ? "{$h}h {$m}m" : "{$m}m";
                        } else {
                            $dur = '—';
                        }
                    ?>
                    <tr>
                        <td>
                            <span class="fw-semibold"><?= esc($r['nro_circuito'] ?? '—') ?></span>
                            <?php if ($r['desc_circuito']): ?>
                            <div class="text-muted" style="font-size:.75rem"><?= esc($r['desc_circuito']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= esc(trim(($r['nombre'] ?? '') . ' ' . ($r['apellido'] ?? ''))) ?: '—' ?></td>
                        <td>
                            <div><?= date('d/m/Y', strtotime($r['fecha_inicio'])) ?></div>
                            <div class="text-muted" style="font-size:.75rem"><?= date('H:i', strtotime($r['fecha_inicio'])) ?></div>
                        </td>
                        <td>
                            <?php if ($r['fecha_fin']): ?>
                            <div><?= date('d/m/Y', strtotime($r['fecha_fin'])) ?></div>
                            <div class="text-muted" style="font-size:.75rem"><?= date('H:i', strtotime($r['fecha_fin'])) ?></div>
                            <?php else: ?>
                            <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $dur ?></td>
                        <td>
                            <?php if ($r['estado'] === 'activa'): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                <i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>Activa
                            </span>
                            <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                <i class="bi bi-check2 me-1"></i>Finalizada
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php $total = (int)$r['total_visitas']; $visit = (int)$r['visitados']; ?>
                            <?php if ($total > 0): ?>
                            <span class="badge bg-light text-dark border"><?= $visit ?>/<?= $total ?></span>
                            <?php else: ?>
                            <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a href="<?= base_url('rutas/ver/'.$r['id_ruta']) ?>"
                               class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:.78rem"
                               title="Ver detalle">
                                <i class="bi bi-eye me-1"></i>Ver
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Offcanvas Filtros -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasFiltros" style="width:300px">
    <div class="offcanvas-header" style="background:#1a1a1a;color:#fff">
        <h6 class="offcanvas-title"><i class="bi bi-funnel me-2"></i>Filtros</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <div class="mb-3">
            <label class="form-label small fw-semibold">Estado</label>
            <select id="filtroEstado" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="Activa">Activa</option>
                <option value="Finalizada">Finalizada</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Conductor</label>
            <input type="text" id="filtroConductor" class="form-control form-control-sm" placeholder="Nombre...">
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Fecha desde</label>
            <input type="date" id="filtroDesde" class="form-control form-control-sm">
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Fecha hasta</label>
            <input type="date" id="filtroHasta" class="form-control form-control-sm">
        </div>
        <button class="btn btn-sm btn-outline-secondary w-100" onclick="limpiarFiltros()">
            <i class="bi bi-x-circle me-1"></i>Limpiar filtros
        </button>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    const table = $('#tablaRutas').DataTable({
        dom: 'rtip',
        pageLength: 25,
        responsive: true,
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        buttons: [
            { extend: 'excelHtml5', text: 'Excel', className: 'btn btn-sm btn-success',
              title: 'Historial de Rutas',
              exportOptions: { columns: [0,1,2,3,4,5,6] }
            }
        ],
        order: [[2, 'desc']],
    });

    // Búsqueda global
    $('#buscador').on('keyup', function() { table.search(this.value).draw(); });

    // Botón exportar
    $('#btnExportar').on('click', function() { table.button(0).trigger(); });

    // Filtros offcanvas
    function aplicarFiltros() {
        $.fn.dataTable.ext.search.pop();
        $.fn.dataTable.ext.search.push(function(settings, data) {
            const estado    = $('#filtroEstado').val().toLowerCase();
            const conductor = $('#filtroConductor').val().toLowerCase();
            const desde     = $('#filtroDesde').val();
            const hasta     = $('#filtroHasta').val();

            if (estado    && !data[5].toLowerCase().includes(estado))    return false;
            if (conductor && !data[1].toLowerCase().includes(conductor)) return false;

            // Fecha inicio está en col 2 — dd/mm/yyyy
            if (desde || hasta) {
                const partes = data[2].trim().split('/');
                if (partes.length === 3) {
                    const fechaFila = partes[2] + '-' + partes[1] + '-' + partes[0];
                    if (desde && fechaFila < desde) return false;
                    if (hasta && fechaFila > hasta) return false;
                }
            }
            return true;
        });
        table.draw();
    }

    $('#filtroEstado, #filtroConductor, #filtroDesde, #filtroHasta')
        .on('change keyup', aplicarFiltros);
});

function limpiarFiltros() {
    $('#filtroEstado').val('');
    $('#filtroConductor').val('');
    $('#filtroDesde').val('');
    $('#filtroHasta').val('');
    $.fn.dataTable.ext.search.pop();
    $('#tablaRutas').DataTable().draw();
}
</script>
<?= $this->endSection() ?>
