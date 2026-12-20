<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

<!-- Barra superior CRM -->
<div class="card mb-3" style="border-radius:10px;box-shadow:none;border:1px solid #e2e8f0">
    <div class="card-body py-2 px-3 d-flex align-items-center gap-2 flex-wrap">
        <i class="bi bi-search text-muted"></i>
        <input type="text" id="buscador" placeholder="Buscar por cliente, circuito, zona..."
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
        <i class="bi bi-geo-alt text-muted"></i>
        <span>Visitas de Clientes</span>
        <span class="badge bg-secondary ms-1"><?= count($visitas) ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table id="tablaVisitas" class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Cliente</th>
                        <th>Dirección</th>
                        <th style="width:110px">Estado</th>
                        <th style="width:120px">Fecha y Hora</th>
                        <th>Circuito</th>
                        <th>Zona</th>
                        <th>Conductor</th>
                        <th class="text-end" style="width:70px">Ruta</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($visitas as $v): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($v['razon_social'] ?? '—') ?></td>
                        <td class="text-muted"><?= esc($v['direccion'] ?? '—') ?></td>
                        <td>
                            <?php if ($v['estado'] === 'visitado'): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                <i class="bi bi-check-circle me-1"></i>Visitado
                            </span>
                            <?php else: ?>
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                <i class="bi bi-person-x me-1"></i>Ausente
                            </span>
                            <?php endif; ?>
                        </td>
                        <td style="white-space:nowrap">
                            <div><?= date('d/m/Y', strtotime($v['fecha_hora'])) ?></div>
                            <div class="text-muted" style="font-size:.75rem"><?= date('H:i:s', strtotime($v['fecha_hora'])) ?></div>
                        </td>
                        <td>
                            <span class="fw-semibold"><?= esc($v['nro_circuito'] ?? '—') ?></span>
                            <?php if ($v['desc_circuito']): ?>
                            <div class="text-muted" style="font-size:.75rem"><?= esc($v['desc_circuito']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($v['zona'] ?? '—') ?></td>
                        <td><?= esc(trim(($v['nombre'] ?? '') . ' ' . ($v['apellido'] ?? ''))) ?: '—' ?></td>
                        <td class="text-end">
                            <a href="<?= base_url('rutas/ver/'.$v['id_ruta']) ?>"
                               class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:.78rem"
                               title="Ver ruta">
                                <i class="bi bi-eye"></i>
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
                <option value="Visitado">Visitado</option>
                <option value="Ausente">Ausente</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Zona</label>
            <select id="filtroZona" class="form-select form-select-sm">
                <option value="">Todas</option>
                <?php foreach ($zonas as $z): ?>
                <option value="<?= esc($z) ?>"><?= esc($z) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Cliente</label>
            <input type="text" id="filtroCliente" class="form-control form-control-sm" placeholder="Razón social...">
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
    const table = $('#tablaVisitas').DataTable({
        dom: 'rtip',
        pageLength: 25,
        responsive: true,
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        buttons: [
            {
                extend: 'excelHtml5',
                text: 'Excel',
                className: 'btn btn-sm btn-success',
                title: 'Visitas de Clientes',
                exportOptions: { columns: [0,1,2,3,4,5,6] }
            }
        ],
        order: [[3, 'desc']],
        columnDefs: [
            { orderable: false, targets: 7 }
        ]
    });

    // Búsqueda global
    $('#buscador').on('keyup', function() { table.search(this.value).draw(); });

    // Botón exportar
    $('#btnExportar').on('click', function() { table.button(0).trigger(); });

    // Filtros offcanvas
    function aplicarFiltros() {
        $.fn.dataTable.ext.search.pop();
        $.fn.dataTable.ext.search.push(function(settings, data) {
            if (settings.nTable.id !== 'tablaVisitas') return true;

            const estado    = $('#filtroEstado').val().toLowerCase();
            const zona      = $('#filtroZona').val().toLowerCase();
            const cliente   = $('#filtroCliente').val().toLowerCase();
            const conductor = $('#filtroConductor').val().toLowerCase();
            const desde     = $('#filtroDesde').val();
            const hasta     = $('#filtroHasta').val();

            // col 0 = Cliente, col 2 = Estado, col 5 = Zona, col 6 = Conductor, col 3 = Fecha
            if (estado    && !data[2].toLowerCase().includes(estado))    return false;
            if (zona      && !data[5].toLowerCase().includes(zona))      return false;
            if (cliente   && !data[0].toLowerCase().includes(cliente))   return false;
            if (conductor && !data[6].toLowerCase().includes(conductor)) return false;

            if (desde || hasta) {
                // dd/mm/yyyy — primera línea de la celda
                const partes = data[3].trim().split('\n')[0].trim().split('/');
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

    $('#filtroEstado, #filtroZona, #filtroCliente, #filtroConductor, #filtroDesde, #filtroHasta')
        .on('change keyup', aplicarFiltros);
});

function limpiarFiltros() {
    $('#filtroEstado').val('');
    $('#filtroZona').val('');
    $('#filtroCliente').val('');
    $('#filtroConductor').val('');
    $('#filtroDesde').val('');
    $('#filtroHasta').val('');
    $.fn.dataTable.ext.search.pop();
    $('#tablaVisitas').DataTable().draw();
}
</script>
<?= $this->endSection() ?>
