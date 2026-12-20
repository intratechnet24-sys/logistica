<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Servicios / Mantenimiento</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Nuevo servicio</div>
            <div class="help-item-desc">Un servicio es un mantenimiento periódico de un vehículo, controlado por fecha, kilómetros u horas de uso. Definís una lectura base, un intervalo, y el sistema calcula cuándo toca el próximo.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-speedometer2"></i></div>
        <div>
            <div class="help-item-title">Cargar Lectura</div>
            <div class="help-item-desc">Permite actualizar de una sola vez la lectura actual (km, horas o fecha) de varios servicios a la vez, en lugar de editarlos uno por uno. También se actualiza automáticamente si un checklist tiene un parámetro de tipo "Kilometraje".</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-exclamation-triangle"></i></div>
        <div>
            <div class="help-item-title">Estados</div>
            <div class="help-item-desc">"Vigente" significa que falta para el próximo mantenimiento, "Alerta" que se está acercando, y "Vencido" que ya se pasó.</div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-tools me-2"></i><?= esc($titulo) ?></h5>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary btn-sm" onclick="abrirCargarLectura()">
            <i class="bi bi-speedometer2 me-1"></i>Cargar Lectura
        </button>
        <a href="<?= base_url('servicios/nuevo') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Nuevo Servicio
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table id="tablaServicios" class="table table-hover table-striped mb-0 w-100">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Equipo</th>
                    <th>Descripción</th>
                    <th>Tipo</th>
                    <th>Próximo Servicio</th>
                    <th>Lectura Actual</th>
                    <th>Restante / Vencido</th>
                    <th>Estado</th>
                    <th>Origen</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($servicios as $s): ?>
                <?php
                    $tipo      = $s['tipo'];
                    $proximo   = $s['proximo'];
                    $restante  = $s['restante'];
                    $estado    = $s['estado'];

                    // Formatear próximo
                    if ($proximo === '—') {
                        $proximoHtml = '<span class="text-muted">—</span>';
                    } elseif ($tipo === 'fecha') {
                        $proximoHtml = date('d/m/Y', strtotime($proximo));
                    } else {
                        $unidad = $tipo === 'kilometros' ? ' km' : ' hs';
                        $proximoHtml = number_format((float)$proximo, 0, ',', '.') . $unidad;
                    }

                    // Formatear lectura actual
                    if ($tipo === 'fecha') {
                        $lecturaHtml = $s['lectura_actual_fecha']
                            ? date('d/m/Y', strtotime($s['lectura_actual_fecha']))
                            : '<span class="text-muted">—</span>';
                    } else {
                        $lecturaHtml = $s['lectura_actual_num'] !== null
                            ? number_format((float)$s['lectura_actual_num'], 0, ',', '.') . ($tipo === 'kilometros' ? ' km' : ' hs')
                            : '<span class="text-muted">—</span>';
                    }

                    // Formatear restante
                    if ($restante['valor'] === null) {
                        $restanteHtml = '<span class="text-muted">—</span>';
                    } else {
                        $val = $restante['valor'];
                        $uni = $restante['unidad'];
                        if ($val < 0) {
                            $restanteHtml = '<span class="text-danger fw-semibold">+' . number_format(abs($val), 0, ',', '.') . ' ' . $uni . ' pasados</span>';
                        } else {
                            $restanteHtml = number_format($val, 0, ',', '.') . ' ' . $uni;
                        }
                    }

                    // Estado badge
                    $badgeClass = match($estado) {
                        'vencido' => 'danger',
                        'alerta'  => 'warning text-dark',
                        default   => 'success',
                    };
                    $badgeLabel = match($estado) {
                        'vencido' => 'Vencido',
                        'alerta'  => 'Alerta',
                        default   => 'Vigente',
                    };

                    // Tipo badge
                    $tipoBadge = match($tipo) {
                        'kilometros', 'km' => ['info text-dark', '<i class="bi bi-signpost-split me-1"></i>km'],
                        'horas', 'hs'      => ['secondary', '<i class="bi bi-clock me-1"></i>hs'],
                        'fecha'            => ['light text-dark border', '<i class="bi bi-calendar3 me-1"></i>fecha'],
                        default            => ['secondary', esc($tipo)],
                    };
                ?>
                <tr>
                    <td><?= $s['id_servicio'] ?></td>
                    <td>
                        <span class="fw-semibold"><?= esc($s['codigo']) ?></span>
                        <?php if (!empty($s['dominio'])): ?>
                            <br><small class="text-muted"><?= esc($s['dominio']) ?></small>
                        <?php endif; ?>
                        <?php if (!empty($s['equipo_desc'])): ?>
                            <br><small class="text-muted"><?= esc($s['equipo_desc']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= esc($s['descripcion']) ?></td>
                    <td><span class="badge bg-<?= $tipoBadge[0] ?>"><?= $tipoBadge[1] ?></span></td>
                    <td><?= $proximoHtml ?></td>
                    <td><?= $lecturaHtml ?></td>
                    <td><?= $restanteHtml ?></td>
                    <td><span class="badge bg-<?= $badgeClass ?>"><?= $badgeLabel ?></span></td>
                    <td>
                        <?php if (!empty($s['id_proveedor'])): ?>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" title="<?= esc($s['proveedor_nombre'] ?? '') ?>">
                                <i class="bi bi-building me-1"></i><?= esc($s['proveedor_nombre'] ?? 'Proveedor') ?>
                            </span>
                        <?php else: ?>
                            <span class="text-muted small"><i class="bi bi-person me-1"></i>Yo</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="<?= base_url('servicios/editar/' . $s['id_servicio']) ?>"
                           class="btn btn-outline-secondary btn-sm" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#"
                           class="btn btn-outline-danger btn-sm btn-eliminar"
                           data-url="<?= base_url('servicios/eliminar/' . $s['id_servicio']) ?>"
                           data-mensaje="¿Eliminar este servicio?" title="Eliminar">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── Modal Cargar Lectura ────────────────────────────────────────────────── -->
<div class="modal fade" id="modalLectura" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-speedometer2 me-2"></i>Cargar Lectura</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= base_url('servicios/guardar-lectura') ?>" method="post" id="formLectura">
                <?= csrf_field() ?>
                <div class="modal-body">

                    <!-- Paso 1: Tipo + Valor -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Tipo de lectura</label>
                            <select name="tipo" id="mlTipo" class="form-select" required>
                                <option value="kilometros">Kilómetros</option>
                                <option value="horas">Horas de Trabajo</option>
                                <option value="fecha">Fecha</option>
                            </select>
                        </div>
                        <div class="col-md-5" id="mlGrpNum">
                            <label class="form-label fw-semibold" id="mlLblValor">Lectura actual (km)</label>
                            <input type="number" name="lectura_valor" id="mlValorNum"
                                   class="form-control" step="0.01" min="0" required
                                   placeholder="Ej: 125000">
                        </div>
                        <div class="col-md-5 d-none" id="mlGrpFecha">
                            <label class="form-label fw-semibold">Fecha de referencia</label>
                            <input type="date" name="lectura_valor" id="mlValorFecha"
                                   class="form-control">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-outline-secondary w-100"
                                    onclick="cargarServiciosPorTipo()">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </div>

                    <hr>

                    <!-- Paso 2: Lista de servicios -->
                    <div id="mlListaWrap" class="d-none">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold" id="mlTituloLista">Servicios</span>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                        onclick="seleccionarTodos(true)">Todos</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                        onclick="seleccionarTodos(false)">Ninguno</button>
                            </div>
                        </div>
                        <div id="mlLista" style="max-height:320px;overflow-y:auto;"></div>
                        <div class="form-text mt-1" id="mlConteo"></div>
                    </div>

                    <div id="mlVacio" class="text-center text-muted py-3 d-none">
                        <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                        No hay servicios de este tipo registrados.
                    </div>
                    <div id="mlInstruccion" class="text-center text-muted py-3">
                        <i class="bi bi-arrow-up-circle fs-3 d-block mb-1"></i>
                        Seleccioná el tipo y presioná buscar.
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="mlBtnGuardar" disabled>
                        <i class="bi bi-save me-1"></i>Guardar Lectura
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// ── DataTable ──────────────────────────────────────────────────────────────
$(document).ready(function () {
    $('#tablaServicios').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        columnDefs: [
            { orderable: false, targets: -1 },
            { searchable: false, targets: [3,4,5,6,7,-1] },
        ],
        order: [[7, 'desc'], [1, 'asc']],
        pageLength: 25,
    });
});

// ── Modal Cargar Lectura ───────────────────────────────────────────────────
const mlModal    = new bootstrap.Modal(document.getElementById('modalLectura'));
const mlTipo     = document.getElementById('mlTipo');
const mlGrpNum   = document.getElementById('mlGrpNum');
const mlGrpFecha = document.getElementById('mlGrpFecha');
const mlValorNum = document.getElementById('mlValorNum');
const mlValorFecha = document.getElementById('mlValorFecha');
const mlLblValor = document.getElementById('mlLblValor');

function abrirCargarLectura() {
    // reset
    mlTipo.value = 'kilometros';
    mlValorNum.value = '';
    mlValorFecha.value = new Date().toISOString().substring(0,10);
    document.getElementById('mlListaWrap').classList.add('d-none');
    document.getElementById('mlVacio').classList.add('d-none');
    document.getElementById('mlInstruccion').classList.remove('d-none');
    document.getElementById('mlBtnGuardar').disabled = true;
    actualizarTipoModal();
    mlModal.show();
}

function actualizarTipoModal() {
    const tipo = mlTipo.value;
    const etiquetas = { kilometros: 'Lectura actual (km)', horas: 'Lectura actual (hs)', fecha: 'Fecha de referencia' };
    mlLblValor.textContent = etiquetas[tipo] || 'Valor';

    if (tipo === 'fecha') {
        mlGrpNum.classList.add('d-none');
        mlGrpFecha.classList.remove('d-none');
        mlValorNum.required = false;
        mlValorFecha.required = true;
    } else {
        mlGrpNum.classList.remove('d-none');
        mlGrpFecha.classList.add('d-none');
        mlValorNum.required = true;
        mlValorFecha.required = false;
    }

    // Reset lista al cambiar tipo
    document.getElementById('mlListaWrap').classList.add('d-none');
    document.getElementById('mlVacio').classList.add('d-none');
    document.getElementById('mlInstruccion').classList.remove('d-none');
    document.getElementById('mlBtnGuardar').disabled = true;
}

mlTipo.addEventListener('change', actualizarTipoModal);

async function cargarServiciosPorTipo() {
    const tipo = mlTipo.value;

    // Validar valor
    if (tipo === 'fecha') {
        if (!mlValorFecha.value) { alert('Ingresá una fecha de referencia.'); return; }
    } else {
        if (!mlValorNum.value || parseFloat(mlValorNum.value) <= 0) {
            alert('Ingresá el valor de lectura actual.'); return;
        }
    }

    try {
        const resp = await fetch(`<?= base_url('servicios/por-tipo') ?>?tipo=${tipo}`);
        const data = await resp.json();

        document.getElementById('mlInstruccion').classList.add('d-none');

        if (!data.length) {
            document.getElementById('mlVacio').classList.remove('d-none');
            document.getElementById('mlListaWrap').classList.add('d-none');
            document.getElementById('mlBtnGuardar').disabled = true;
            return;
        }

        document.getElementById('mlVacio').classList.add('d-none');
        document.getElementById('mlListaWrap').classList.remove('d-none');

        const etiquetas = { kilometros: 'km', horas: 'hs', fecha: 'fecha' };
        document.getElementById('mlTituloLista').textContent =
            `Servicios de tipo ${etiquetas[tipo]} (${data.length})`;

        renderListaServicios(data, tipo);
        actualizarConteo();
    } catch (e) {
        alert('Error al cargar los servicios.');
        console.error(e);
    }
}

function renderListaServicios(servicios, tipo) {
    const lista = document.getElementById('mlLista');
    lista.innerHTML = '';

    servicios.forEach(s => {
        const proximo = s.proximo_calculado;
        let proximoLabel = '—';
        if (proximo && proximo !== '—') {
            if (tipo === 'fecha') {
                const dt = new Date(proximo + 'T00:00:00');
                proximoLabel = dt.toLocaleDateString('es-AR', {day:'2-digit',month:'2-digit',year:'numeric'});
            } else {
                proximoLabel = parseFloat(proximo).toLocaleString('es-AR', {maximumFractionDigits:0})
                    + (tipo === 'kilometros' ? ' km' : ' hs');
            }
        }

        const estadoBadge = {
            vencido: '<span class="badge bg-danger ms-1">Vencido</span>',
            alerta:  '<span class="badge bg-warning text-dark ms-1">Alerta</span>',
            vigente: '<span class="badge bg-success ms-1">Vigente</span>',
        }[s.estado_calculado] ?? '';

        const row = document.createElement('div');
        row.className = 'border rounded mb-1 bg-white';
        row.style.cssText = 'padding:10px 12px;';
        row.innerHTML = `
            <div class="d-flex align-items-start gap-3">
                <input class="srv-check flex-shrink-0" type="checkbox"
                       name="ids[]" value="${s.id_servicio}" id="srv_${s.id_servicio}" checked
                       style="width:1.1rem;height:1.1rem;margin-top:3px;cursor:pointer">
                <label for="srv_${s.id_servicio}" class="w-100 mb-0" style="cursor:pointer">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="fw-semibold">${escHtml(s.descripcion)}</span>
                            ${estadoBadge}
                            <br>
                            <small class="text-muted">
                                ${escHtml(s.codigo)}${s.dominio ? ' · ' + escHtml(s.dominio) : ''}
                            </small>
                        </div>
                        <small class="text-muted text-end flex-shrink-0 ms-2" style="white-space:nowrap">
                            Próx: ${proximoLabel}
                        </small>
                    </div>
                </label>
            </div>`;
        lista.appendChild(row);
    });

    document.querySelectorAll('.srv-check').forEach(cb => {
        cb.addEventListener('change', actualizarConteo);
    });
}

function actualizarConteo() {
    const total     = document.querySelectorAll('.srv-check').length;
    const sel       = document.querySelectorAll('.srv-check:checked').length;
    const conteoEl  = document.getElementById('mlConteo');
    const btnGuardar = document.getElementById('mlBtnGuardar');
    conteoEl.textContent = `${sel} de ${total} servicio(s) seleccionado(s).`;
    btnGuardar.disabled = sel === 0;
}

function seleccionarTodos(val) {
    document.querySelectorAll('.srv-check').forEach(cb => cb.checked = val);
    actualizarConteo();
}

// Sincronizar los dos campos nombre="lectura_valor" según tipo activo
document.getElementById('formLectura').addEventListener('submit', function() {
    const tipo = mlTipo.value;
    if (tipo === 'fecha') {
        mlValorNum.disabled = true;
    } else {
        mlValorFecha.disabled = true;
    }
});

function escHtml(str) {
    return String(str)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
<?= $this->endSection() ?>
