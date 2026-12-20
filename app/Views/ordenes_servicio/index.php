<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $badgeEstadoOS = ['pendiente' => 'bg-secondary', 'en_ejecucion' => 'bg-primary', 'finalizada' => 'bg-success', 'anulada' => 'bg-danger'];
    $labelEstadoOS = ['pendiente' => 'Pendiente', 'en_ejecucion' => 'En ejecución', 'finalizada' => 'Finalizada', 'anulada' => 'Anulada'];
?>

<div id="pageHelpTitle" class="d-none">Órdenes de Servicio</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-clipboard-check"></i></div>
        <div>
            <div class="help-item-title">¿Qué es una orden de servicio?</div>
            <div class="help-item-desc">Es un trabajo puntual dentro de un contrato: tipo, fechas, chofer, vehículo y plan de viaje. Tiene que caer dentro de la vigencia del contrato.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-arrow-repeat"></i></div>
        <div>
            <div class="help-item-title">Estados</div>
            <div class="help-item-desc">Pendiente → En ejecución → Finalizada (pide fecha de fin real). Desde Pendiente o En ejecución se puede Anular (pide motivo). Finalizada y Anulada son estados finales.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-exclamation-triangle"></i></div>
        <div>
            <div class="help-item-title">Aviso de documentación</div>
            <div class="help-item-desc">Si el vehículo elegido tiene documentación vencida o por vencer, se avisa al cargar la orden — pero no impide guardarla.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-kanban"></i></div>
        <div>
            <div class="help-item-title">Vista Lista / Tablero</div>
            <div class="help-item-desc">El tablero muestra Pendiente, En ejecución y Finalizada en columnas — arrastrá una tarjeta a otra columna para cambiar su estado (las anuladas no se muestran acá, verlas desde la Lista). Finalizar pide la fecha de fin real antes de confirmar el cambio.</div>
        </div>
    </div>
</div>

<style>
    .kanban-col-header { border-radius: 10px 10px 0 0; padding: .6rem .9rem; font-weight: 600; color: #fff; display: flex; align-items: center; justify-content: space-between; }
    .kanban-col-body { background: #f1f3f5; border-radius: 0 0 10px 10px; padding: .6rem; min-height: 120px; max-height: 65vh; overflow-y: auto; }
    .kanban-card { background: #fff; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); padding: .7rem .8rem; margin-bottom: .6rem; cursor: grab; }
    .kanban-card:last-child { margin-bottom: 0; }
    .kanban-card.sortable-ghost { opacity: .4; }
    .kanban-card.sortable-drag { cursor: grabbing; }
    .kanban-card-nodrag { cursor: default; }
    .kanban-card-title { font-weight: 600; font-size: .88rem; }
    .kanban-card-sub { font-size: .78rem; }
    .kanban-card-meta { font-size: .78rem; line-height: 1.6; margin-top: .3rem; }
    .kanban-add-btn { display: block; text-align: center; border: 1px dashed #adb5bd; border-radius: 8px; padding: .6rem; color: #495057; text-decoration: none; font-size: .85rem; font-weight: 500; background: #f8f9fa; }
    .kanban-add-btn:hover { background: #fff; border-color: #0d6efd; color: #0d6efd; }
</style>

<!-- Totales por estado -->
<div class="row g-2 mb-3">
    <div class="col-6 col-lg-3">
        <a href="<?= base_url('ordenes-servicio?estado=pendiente') ?>" class="text-decoration-none">
        <div class="stat-card text-center py-3" style="background:linear-gradient(135deg,#475569,#94a3b8);cursor:pointer">
            <div style="font-size:1.6rem;font-weight:700"><?= $conteos['pendiente'] ?></div>
            <div style="font-size:0.75rem;opacity:0.85">Pendientes</div>
        </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="<?= base_url('ordenes-servicio?estado=en_ejecucion') ?>" class="text-decoration-none">
        <div class="stat-card text-center py-3" style="background:linear-gradient(135deg,#1a3a5c,#2563eb);cursor:pointer">
            <div style="font-size:1.6rem;font-weight:700"><?= $conteos['en_ejecucion'] ?></div>
            <div style="font-size:0.75rem;opacity:0.85">En ejecución</div>
        </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="<?= base_url('ordenes-servicio?estado=finalizada') ?>" class="text-decoration-none">
        <div class="stat-card text-center py-3" style="background:linear-gradient(135deg,#15803d,#22c55e);cursor:pointer">
            <div style="font-size:1.6rem;font-weight:700"><?= $conteos['finalizada'] ?></div>
            <div style="font-size:0.75rem;opacity:0.85">Finalizadas</div>
        </div>
        </a>
    </div>
    <div class="col-6 col-lg-3">
        <a href="<?= base_url('ordenes-servicio?estado=anulada') ?>" class="text-decoration-none">
        <div class="stat-card text-center py-3" style="background:linear-gradient(135deg,#991b1b,#ef4444);cursor:pointer">
            <div style="font-size:1.6rem;font-weight:700"><?= $conteos['anulada'] ?></div>
            <div style="font-size:0.75rem;opacity:0.85">Anuladas</div>
        </div>
        </a>
    </div>
</div>

<!-- Barra superior + filtros -->
<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="btn-group btn-group-sm" role="group" aria-label="Tipo de vista">
        <button type="button" id="osBtnVistaLista" class="btn btn-outline-secondary active" title="Vista de lista">
            <i class="bi bi-list-ul"></i>
        </button>
        <button type="button" id="osBtnVistaTablero" class="btn btn-outline-secondary" title="Vista de tablero">
            <i class="bi bi-kanban"></i>
        </button>
    </div>
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="osGlobalSearch" class="form-control" placeholder="Buscar órdenes..." autocomplete="off">
        </div>
    </div>
    <a href="<?= base_url('contratos') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nueva (desde un contrato)
    </a>
    <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#ocFiltrosOS">
        <i class="bi bi-filter me-1"></i>Filtrar
        <span id="osBadgeFiltros" class="badge bg-primary ms-1 d-none">0</span>
    </button>
</div>

<!-- Offcanvas filtros -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="ocFiltrosOS" style="width:300px">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold"><i class="bi bi-filter me-2"></i>Filtrar Órdenes</h6>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-link btn-sm p-0 text-muted" id="osBtnLimpiar">Limpiar</button>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
    </div>
    <div class="offcanvas-body">
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Cliente</label>
            <select id="osFCliente" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php foreach ($clientes as $cl): ?>
                <option value="<?= esc(strtolower($cl['razon_social']), 'attr') ?>"><?= esc($cl['razon_social']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Tipo</label>
            <select id="osFTipo" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php foreach ($tipos as $t): ?>
                <option value="<?= esc(strtolower($t['denominacion']), 'attr') ?>"><?= esc($t['denominacion']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Chofer</label>
            <select id="osFChofer" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php foreach ($choferes as $ch): ?>
                <option value="<?= esc(strtolower($ch['apellido'] . ' ' . $ch['nombre']), 'attr') ?>"><?= esc($ch['apellido'] . ', ' . $ch['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Estado</label>
            <select id="osFEstado" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="pendiente">Pendiente</option>
                <option value="en_ejecucion">En ejecución</option>
                <option value="finalizada">Finalizada</option>
                <option value="anulada">Anulada</option>
            </select>
        </div>
        <button type="button" class="btn btn-primary w-100 btn-sm mt-2" data-bs-dismiss="offcanvas">
            <i class="bi bi-check-lg me-1"></i>Aplicar filtros
        </button>
    </div>
</div>

<div id="osVistaLista">
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($ordenes)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-clipboard-x fs-1 d-block mb-2"></i>
            Sin órdenes de servicio registradas.
        </div>
        <?php else: ?>
        <table class="table table-hover datatable-os w-100 mb-0">
            <thead class="table-light">
                <tr>
                    <th>Cliente / Contrato</th>
                    <th>Tipo</th>
                    <th>Inicio</th>
                    <th>Fin previsto</th>
                    <th>Fin real</th>
                    <th>Chofer</th>
                    <th>Vehículo</th>
                    <th>Plan de viaje</th>
                    <th>Estado</th>
                    <th>Factura</th>
                    <th class="no-export text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ordenes as $os): ?>
                <?php $ndocs = $conteosDocs[$os['id_orden_servicio']] ?? 0; ?>
                <tr>
                    <td>
                        <span class="fw-semibold"><?= esc($os['razon_social']) ?></span>
                        <div class="text-muted small"><?= esc($os['contrato_denominacion']) ?></div>
                    </td>
                    <td><?= esc($os['tipo_denominacion']) ?></td>
                    <td><?= date('d/m/Y', strtotime($os['fecha_inicio_prevista'])) ?></td>
                    <td><?= date('d/m/Y', strtotime($os['fecha_fin_prevista'])) ?></td>
                    <td><?= $os['fecha_fin_real'] ? date('d/m/Y', strtotime($os['fecha_fin_real'])) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= esc($os['chofer_apellido'] . ', ' . $os['chofer_nombre']) ?></td>
                    <td><?= esc($os['equipo_codigo']) ?></td>
                    <td>
                        <?= !empty($os['nro_plan_viaje']) ? esc($os['nro_plan_viaje']) : '<span class="text-muted">—</span>' ?>
                        <?php if ($ndocs > 0): ?>
                        <i class="bi bi-paperclip text-muted ms-1" title="<?= $ndocs ?> archivo(s)"></i>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge <?= $badgeEstadoOS[$os['estado']] ?>"><?= $labelEstadoOS[$os['estado']] ?></span></td>
                    <td>
                        <?php if ($os['estado'] === 'finalizada' && empty($os['nro_factura'])): ?>
                            <span class="badge bg-warning text-dark">Sin cargar</span>
                        <?php elseif (!empty($os['nro_factura'])): ?>
                            <?= esc($os['nro_factura']) ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="no-export text-end">
                        <a href="<?= base_url('ordenes-servicio/editar/' . $os['id_orden_servicio']) ?>" class="btn btn-sm btn-outline-primary" title="Ver / Editar">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
</div>

<?php
    $colsKanban = [
        'pendiente'    => ['label' => 'Pendiente',    'color' => '#64748b'],
        'en_ejecucion' => ['label' => 'En ejecución', 'color' => '#2563eb'],
        'finalizada'   => ['label' => 'Finalizada',   'color' => '#22c55e'],
    ];
    $ordenesPorEstado = ['pendiente' => [], 'en_ejecucion' => [], 'finalizada' => []];
    foreach ($ordenes as $os) {
        if (isset($ordenesPorEstado[$os['estado']])) $ordenesPorEstado[$os['estado']][] = $os;
    }
?>
<div id="osVistaTablero" class="d-none">
    <p class="text-muted small mb-2"><i class="bi bi-info-circle me-1"></i>Las órdenes anuladas no se muestran en el tablero — verlas desde la vista de Lista.</p>
    <div class="row g-3">
        <?php foreach ($colsKanban as $estadoCol => $colInfo): ?>
        <div class="col-md-4">
            <div class="kanban-col-header" style="background:<?= $colInfo['color'] ?>">
                <span><?= $colInfo['label'] ?></span>
                <span class="badge bg-white" style="color:<?= $colInfo['color'] ?>"><?= count($ordenesPorEstado[$estadoCol]) ?></span>
            </div>
            <div class="kanban-col-body" id="kanbanCol-<?= $estadoCol ?>" data-estado="<?= $estadoCol ?>">
                <?php foreach ($ordenesPorEstado[$estadoCol] as $os): ?>
                <?php $ndocs = $conteosDocs[$os['id_orden_servicio']] ?? 0; ?>
                <div class="kanban-card <?= $estadoCol === 'finalizada' ? 'kanban-card-nodrag' : '' ?>" data-id="<?= $os['id_orden_servicio'] ?>">
                    <div class="kanban-card-title"><?= esc($os['razon_social']) ?></div>
                    <div class="kanban-card-sub text-muted"><?= esc($os['contrato_denominacion']) ?> · <?= esc($os['tipo_denominacion']) ?></div>
                    <div class="kanban-card-meta text-muted">
                        <div><i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y', strtotime($os['fecha_inicio_prevista'])) ?> → <?= date('d/m/Y', strtotime($os['fecha_fin_prevista'])) ?></div>
                        <div><i class="bi bi-person me-1"></i><?= esc($os['chofer_apellido'] . ', ' . $os['chofer_nombre']) ?></div>
                        <div><i class="bi bi-truck me-1"></i><?= esc($os['equipo_codigo']) ?>
                            <?php if (!empty($os['nro_plan_viaje'])): ?> · Plan <?= esc($os['nro_plan_viaje']) ?><?php endif; ?>
                            <?php if ($ndocs > 0): ?><i class="bi bi-paperclip ms-1" title="<?= $ndocs ?> archivo(s)"></i><?php endif; ?>
                        </div>
                    </div>
                    <div class="text-end mt-1">
                        <a href="<?= base_url('ordenes-servicio/editar/' . $os['id_orden_servicio']) ?>" class="btn btn-sm btn-outline-primary py-0 px-2" title="Ver / Editar">
                            <i class="bi bi-eye"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if ($estadoCol === 'pendiente'): ?>
                <a href="<?= base_url('ordenes-servicio/nuevo') ?>" class="kanban-add-btn">
                    <i class="bi bi-plus-lg me-1"></i>Nueva orden
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Forms ocultos para cambiar estado desde el tablero -->
<form id="formKanbanCambiarEstado" method="post" class="d-none">
    <?= csrf_field() ?>
    <input type="hidden" name="estado" id="kanbanEstadoDestino" value="">
</form>

<div class="modal fade" id="modalKanbanFinalizar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formKanbanFinalizar" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="estado" value="finalizada">
                <div class="modal-header">
                    <h6 class="modal-title">Finalizar orden de servicio</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-semibold">Fecha de fin real <span class="text-danger">*</span></label>
                    <input type="date" name="fecha_fin_real" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnKanbanFinalizarCancelar" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Finalizar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="osKanbanToast" class="position-fixed bottom-0 end-0 p-3" style="z-index:1080">
    <div class="toast align-items-center text-white bg-danger border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body" id="osKanbanToastBody"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
function osStrip(s) { return s.replace(/<[^>]*>/g, '').trim().toLowerCase(); }

$.fn.dataTable.ext.search.push(function(settings, data) {
    if (!$(settings.nTable).hasClass('datatable-os')) return true;

    const cliente = (document.getElementById('osFCliente')?.value || '').toLowerCase();
    const tipo    = (document.getElementById('osFTipo')?.value    || '').toLowerCase();
    const chofer  = (document.getElementById('osFChofer')?.value  || '').toLowerCase();
    const estado  = (document.getElementById('osFEstado')?.value  || '').toLowerCase();

    if (cliente && !osStrip(data[0]).includes(cliente)) return false;
    if (tipo    && !osStrip(data[1]).includes(tipo))    return false;
    if (chofer  && !osStrip(data[5]).includes(chofer))  return false;
    if (estado  && !osStrip(data[8]).includes(estado))  return false;

    return true;
});

$(document).ready(function() {
    const dtOS = $('.datatable-os').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 25,
        dom: 'rtip',
        order: [[2, 'desc']],
        columnDefs: [{ orderable: false, targets: -1 }],
    });

    document.getElementById('osGlobalSearch')?.addEventListener('input', function() {
        dtOS.search(this.value).draw();
    });

    // Pre-aplicar ?estado= desde los links de las tarjetas de totales
    const estadoUrl = new URLSearchParams(window.location.search).get('estado');
    if (estadoUrl) {
        const sel = document.getElementById('osFEstado');
        if (sel) { sel.value = estadoUrl; dtOS.draw(); }
    }

    const osFIds = ['osFCliente','osFTipo','osFChofer','osFEstado'];

    function osActualizarBadge() {
        const n = osFIds.filter(id => { const el = document.getElementById(id); return el && el.value !== ''; }).length;
        const b = document.getElementById('osBadgeFiltros');
        if (b) { b.textContent = n; b.classList.toggle('d-none', n === 0); }
    }
    osActualizarBadge();

    osFIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input',  () => { dtOS.draw(); osActualizarBadge(); });
            el.addEventListener('change', () => { dtOS.draw(); osActualizarBadge(); });
        }
    });

    document.getElementById('osBtnLimpiar')?.addEventListener('click', function() {
        osFIds.forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
        dtOS.draw();
        osActualizarBadge();
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
// --- Toggle Lista / Tablero ---
const osVistaLista   = document.getElementById('osVistaLista');
const osVistaTablero = document.getElementById('osVistaTablero');
const osBtnLista     = document.getElementById('osBtnVistaLista');
const osBtnTablero   = document.getElementById('osBtnVistaTablero');

function osAplicarVista(vista) {
    const esTablero = vista === 'tablero';
    osVistaLista.classList.toggle('d-none', esTablero);
    osVistaTablero.classList.toggle('d-none', !esTablero);
    osBtnLista.classList.toggle('active', !esTablero);
    osBtnTablero.classList.toggle('active', esTablero);
    try { localStorage.setItem('osVista', vista); } catch (e) {}
}

let osVistaGuardada = 'lista';
try { osVistaGuardada = localStorage.getItem('osVista') || 'lista'; } catch (e) {}
osAplicarVista(osVistaGuardada);

osBtnLista.addEventListener('click', () => osAplicarVista('lista'));
osBtnTablero.addEventListener('click', () => osAplicarVista('tablero'));

// --- Tablero: arrastrar y soltar para cambiar de estado ---
const OS_TRANSICIONES_KANBAN = { pendiente: ['en_ejecucion'], en_ejecucion: ['pendiente', 'finalizada'] };
const OS_CAMBIAR_ESTADO_URL  = '<?= base_url('ordenes-servicio/cambiar-estado/') ?>';
let osKanbanPendiente = null;

function osKanbanRevertCard(p) {
    if (!p) return;
    const ref = p.from.children[p.oldIndex] || null;
    p.from.insertBefore(p.card, ref);
}

function osKanbanAviso(msg) {
    const toastEl = document.querySelector('#osKanbanToast .toast');
    document.getElementById('osKanbanToastBody').textContent = msg;
    bootstrap.Toast.getOrCreateInstance(toastEl).show();
}

document.querySelectorAll('.kanban-col-body').forEach(function(col) {
    new Sortable(col, {
        group: 'osKanban',
        animation: 150,
        filter: '.kanban-card-nodrag',
        preventOnFilter: true,
        onEnd: function(evt) {
            const card    = evt.item;
            const origen  = evt.from.dataset.estado;
            const destino = evt.to.dataset.estado;
            if (origen === destino) return;

            const id        = card.dataset.id;
            const permitido = (OS_TRANSICIONES_KANBAN[origen] || []).includes(destino);

            if (!permitido) {
                osKanbanRevertCard({ card: card, from: evt.from, oldIndex: evt.oldIndex });
                osKanbanAviso('Esa orden no se puede pasar a ese estado.');
                return;
            }

            if (destino === 'finalizada') {
                osKanbanPendiente = { card: card, from: evt.from, oldIndex: evt.oldIndex, submitted: false };
                document.getElementById('formKanbanFinalizar').action = OS_CAMBIAR_ESTADO_URL + id;
                new bootstrap.Modal(document.getElementById('modalKanbanFinalizar')).show();
                return;
            }

            document.getElementById('formKanbanCambiarEstado').action = OS_CAMBIAR_ESTADO_URL + id;
            document.getElementById('kanbanEstadoDestino').value = destino;
            document.getElementById('formKanbanCambiarEstado').submit();
        }
    });
});

document.getElementById('formKanbanFinalizar').addEventListener('submit', function() {
    if (osKanbanPendiente) osKanbanPendiente.submitted = true;
});

document.getElementById('modalKanbanFinalizar').addEventListener('hidden.bs.modal', function() {
    if (osKanbanPendiente && !osKanbanPendiente.submitted) {
        osKanbanRevertCard(osKanbanPendiente);
    }
    osKanbanPendiente = null;
});
</script>
<?= $this->endSection() ?>
