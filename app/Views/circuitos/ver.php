<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<!-- Banner sin conexión -->
<div id="bannerOffline" class="d-none alert alert-warning py-2 mb-3 small d-flex align-items-center gap-2" style="border-radius:10px;margin-bottom:.75rem">
    <i class="bi bi-wifi-off fs-5 flex-shrink-0"></i>
    <div><strong>Sin conexión.</strong> Las visitas se guardan localmente y se sincronizarán al reconectar.</div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <a href="<?= base_url('circuitos') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
    <div class="d-flex gap-2 flex-wrap">
        <?php if (count($clientes) > 0): ?>
        <a id="btnGoogleMaps" href="#" target="_blank" class="btn btn-sm btn-success">
            <img src="https://www.google.com/favicon.ico" style="width:14px;height:14px;margin-right:4px">
            Ver en Google Maps
        </a>
        <?php endif; ?>
        <?php if (session('rol_activo') !== 'conductor'): ?>
        <a href="<?= base_url('circuitos/editar/'.$circuito['id']) ?>" class="btn btn-sm btn-outline-warning">
            <i class="bi bi-pencil me-1"></i>Editar
        </a>
        <?php endif; ?>
        <?php if (session('rol_activo') === 'conductor'): ?>
        <button id="btnComenzarRuta" onclick="comenzarRuta()"
                class="btn btn-sm btn-success <?= $ruta_activa ? 'd-none' : '' ?>">
            <i class="bi bi-play-fill me-1"></i>Comenzar Ruta
        </button>
        <button id="btnFinalizarRuta" onclick="finalizarRuta()"
                class="btn btn-sm btn-danger <?= !$ruta_activa ? 'd-none' : '' ?>">
            <i class="bi bi-stop-fill me-1"></i>Finalizar Ruta
        </button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <!-- Columna izquierda -->
    <div class="col-lg-4">

        <!-- Datos del circuito -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Datos del Circuito</div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Nro.</dt>
                    <dd class="col-7 fw-semibold"><?= esc($circuito['nro_circuito']) ?></dd>

                    <dt class="col-5 text-muted">Descripción</dt>
                    <dd class="col-7"><?= esc($circuito['descripcion'] ?? '—') ?></dd>

                    <dt class="col-5 text-muted">Zona</dt>
                    <dd class="col-7">
                        <?php if ($zona): ?>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                            <?= esc($zona['descripcion']) ?>
                        </span>
                        <?php else: ?>—<?php endif; ?>
                    </dd>

                    <dt class="col-5 text-muted">Clientes</dt>
                    <dd class="col-7"><?= count($clientes) ?></dd>
                </dl>
            </div>
        </div>

        <!-- Vehículo -->
        <?php if ($equipo): ?>
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-truck me-2"></i>Vehículo</span>
                <div class="d-flex gap-1">
                    <a href="<?= base_url('equipos/ver/'.$equipo['id_equipo']) ?>"
                       class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:.75rem">
                        <i class="bi bi-eye me-1"></i>Ver ficha
                    </a>
                    <?php if (!empty($equipo['token_consulta'])): ?>
                    <a href="<?= base_url('consulta/equipo/'.$equipo['token_consulta']) ?>"
                       target="_blank"
                       class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:.75rem">
                        <i class="bi bi-file-earmark-text me-1"></i>Ver informe
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body py-2 px-3">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Código</dt>
                    <dd class="col-7 fw-semibold mb-1"><?= esc($equipo['codigo'] ?? '—') ?></dd>

                    <?php if (!empty($equipo['dominio'])): ?>
                    <dt class="col-5 text-muted">Dominio</dt>
                    <dd class="col-7 mb-1">
                        <span class="badge bg-dark" style="font-size:.78rem;letter-spacing:1px">
                            <?= esc($equipo['dominio']) ?>
                        </span>
                    </dd>
                    <?php endif; ?>

                    <?php if (!empty($equipo['descripcion'])): ?>
                    <dt class="col-5 text-muted">Descripción</dt>
                    <dd class="col-7 mb-1"><?= esc($equipo['descripcion']) ?></dd>
                    <?php endif; ?>

                    <?php if (!empty($equipo['modelo'])): ?>
                    <dt class="col-5 text-muted">Modelo</dt>
                    <dd class="col-7 mb-1"><?= esc($equipo['modelo']) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
        <?php else: ?>
        <div class="card mb-3 border-dashed">
            <div class="card-body py-2 px-3 text-muted small text-center">
                <i class="bi bi-truck me-1"></i>Sin vehículo asignado
            </div>
        </div>
        <?php endif; ?>

        <!-- Checklists del vehículo -->
        <?php if ($equipo && !empty($checklists_equipo)): ?>
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-clipboard-check me-2"></i>Checklists del Vehículo</div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($checklists_equipo as $cl): ?>
                    <li class="list-group-item py-2 d-flex align-items-center justify-content-between">
                        <div>
                            <span class="fw-semibold small"><?= esc($cl['codigo']) ?></span>
                            <span class="text-muted small ms-1">— <?= esc($cl['nombre']) ?></span>
                            <?php if ($cl['obligatorio']): ?>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1" style="font-size:.65rem">Obligatorio</span>
                            <?php endif; ?>
                        </div>
                        <a href="<?= base_url('checklists/responder/'.$cl['id'].'/'.$equipo['id_equipo']) ?>"
                           class="btn btn-sm btn-primary py-0 px-2" style="font-size:.75rem">
                            <i class="bi bi-play-fill me-1"></i>Iniciar
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php elseif ($equipo && empty($checklists_equipo)): ?>
        <div class="card mb-3 border-dashed">
            <div class="card-body py-2 px-3 text-muted small text-center">
                <i class="bi bi-clipboard me-1"></i>Sin checklists asignados al vehículo
            </div>
        </div>
        <?php endif; ?>

        <!-- Estado de la ruta (conductor) / Distancia-Tiempo (admin) -->
        <?php if (session('rol_activo') === 'conductor'): ?>
        <div class="card mb-3">
            <div class="card-body py-2 px-3">
                <div id="infoRuta" class="small d-flex align-items-center gap-2 flex-wrap">
                    <?php if ($ruta_activa): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>Activa
                    </span>
                    Desde las <?= date('H:i', strtotime($ruta_activa['fecha_inicio'])) ?>
                    <?php else: ?>
                    <span class="text-muted"><i class="bi bi-circle me-1"></i>Sin ruta activa</span>
                    <?php endif; ?>
                </div>
                <div id="estadoSync" class="small text-info mt-1 d-none">
                    <i class="bi bi-arrow-repeat me-1" style="display:inline-block;animation:spin 1s linear infinite"></i>Sincronizando visitas...
                </div>
                <div id="contadorVisitas" class="small text-muted mt-1 d-none">
                    <i class="bi bi-check2-circle text-success me-1"></i>
                    <span id="visitasCnt">0</span> de <?= count($clientes) ?> visitados
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="card mb-3">
            <div class="card-body py-2 px-3">
                <div id="routeStatus" class="d-flex align-items-center gap-2 small text-muted">
                    <div class="spinner-border spinner-border-sm" role="status"></div>
                    Calculando ruta por calles...
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Orden de Visita -->
        <div class="card">
            <div class="card-header"><i class="bi bi-people me-2"></i>Orden de Visita</div>
            <div class="card-body p-0">
                <?php if (empty($clientes)): ?>
                <div class="text-muted text-center py-3 small">Sin clientes asignados</div>
                <?php else: ?>
                <ol class="list-group list-group-flush list-group-numbered">
                    <?php foreach ($clientes as $c): ?>
                    <?php $visita = $visitas_map[$c['cliente_id']] ?? null; ?>
                    <li class="list-group-item py-2"
                        id="cliente-row-<?= $c['cliente_id'] ?>"
                        style="<?= $visita ? 'border-left:4px solid '.($visita['estado']==='visitado'?'#22c55e':'#f59e0b') : '' ?>">
                        <div class="d-flex align-items-start justify-content-between w-100 gap-2">
                            <div class="flex-grow-1">
                                <div class="fw-semibold small"><?= esc($c['razon_social']) ?></div>
                                <?php if ($c['direccion']): ?>
                                <div class="text-muted" style="font-size:.75rem">
                                    <i class="bi bi-pin-map me-1"></i><?= esc($c['direccion']) ?>
                                </div>
                                <?php endif; ?>
                                <?php if (!$c['lat'] || !$c['lng']): ?>
                                <div class="text-warning" style="font-size:.72rem">
                                    <i class="bi bi-exclamation-triangle me-1"></i>Sin GPS
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($c['cod_cliente']) && !in_array('clientes_compras', session('modulos_deshabilitados') ?? [])): ?>
                                <div class="mt-2">
                                    <button class="btn btn-sm btn-secondary text-white" type="button"
                                            data-bs-toggle="collapse" data-bs-target="#compras-<?= $c['cliente_id'] ?>"
                                            title="Ver compras por artículo (últimos 30 días)">
                                        <i class="bi bi-receipt me-1"></i>Compras últ. 30 días<?= !empty($c['ultimas_compras']) ? ' ('.count($c['ultimas_compras']).')' : '' ?>
                                    </button>
                                    <div class="collapse mt-2" id="compras-<?= $c['cliente_id'] ?>">
                                        <?php if (empty($c['ultimas_compras'])): ?>
                                        <div class="text-muted fst-italic ps-2 border-start" style="font-size:.72rem">Sin compras registradas en los últimos 30 días.</div>
                                        <?php else: ?>
                                        <ul class="list-unstyled mb-0 border-start ps-2" style="font-size:.72rem">
                                            <?php foreach ($c['ultimas_compras'] as $art): ?>
                                            <li class="text-muted">
                                                <?= esc($art['cod_articu']) ?><?= !empty($art['descripcion']) ? ' — '.esc($art['descripcion']) : '' ?>
                                                × <?= rtrim(rtrim(number_format((float)$art['cantidad_total'], 2, ',', '.'), '0'), ',') ?>
                                            </li>
                                            <?php endforeach; ?>
                                        </ul>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php if (session('rol_activo') === 'conductor'): ?>
                            <div id="visita-ctrl-<?= $c['cliente_id'] ?>" class="flex-shrink-0">
                                <?php if ($visita): ?>
                                <span class="badge <?= $visita['estado']==='visitado' ? 'bg-success' : 'bg-warning text-dark' ?> py-1 px-2" style="font-size:.72rem">
                                    <i class="bi bi-<?= $visita['estado']==='visitado' ? 'check-circle' : 'person-x' ?> me-1"></i>
                                    <?= $visita['estado']==='visitado' ? 'Visitado' : 'Ausente' ?>
                                </span>
                                <?php else: ?>
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-primary dropdown-toggle py-0 px-2"
                                            style="font-size:.75rem"
                                            type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-person-check me-1"></i>Visita
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                        <li>
                                            <a class="dropdown-item small" href="#"
                                               onclick="registrarVisita(<?= (int)$c['cliente_id'] ?>,'visitado');return false">
                                                <i class="bi bi-check-circle text-success me-2"></i>Visitado
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item small" href="#"
                                               onclick="registrarVisita(<?= (int)$c['cliente_id'] ?>,'ausente');return false">
                                                <i class="bi bi-person-x text-warning me-2"></i>Ausente
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ol>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Mapa -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-map me-2"></i>Mapa del Circuito</div>
            <div class="card-body p-0">
                <div id="map" style="height:560px;border-radius:0 0 12px 12px"></div>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes spin { to { transform: rotate(360deg); } }
</style>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
// ── Constantes ────────────────────────────────────────────
const BASE       = '<?= base_url() ?>';
const csrfName   = '<?= csrf_token() ?>';
let   csrfHash   = '<?= csrf_hash() ?>';
const idCircuito = <?= (int)$circuito['id'] ?>;
let   idRuta     = <?= $ruta_activa ? (int)$ruta_activa['id_ruta'] : 'null' ?>;
const clientes   = <?= $clientes_json ?>;

// ── Mapa ──────────────────────────────────────────────────
const map = L.map('map');
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
}).addTo(map);

const marcadoresVisita = {};

if (clientes.length === 0) {
    map.setView([-34.6, -58.4], 5);
    const rs = document.getElementById('routeStatus');
    if (rs) rs.innerHTML = '<i class="bi bi-info-circle text-muted me-1"></i>Sin puntos GPS en este circuito.';
} else {
    const latlngs = clientes.map(c => [parseFloat(c.lat), parseFloat(c.lng)]);

    // Marcadores numerados
    clientes.forEach((c, i) => {
        const icon = L.divIcon({
            className: '',
            html: `<div style="background:#f05010;color:#fff;width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.35)">${i+1}</div>`,
            iconSize: [30, 30], iconAnchor: [15, 15],
        });
        L.marker([parseFloat(c.lat), parseFloat(c.lng)], { icon }).addTo(map)
            .bindPopup(`<strong>${i+1}. ${c.razon_social}</strong><br>${c.cuit ? '<small>'+c.cuit+'</small><br>' : ''}${c.direccion ? '<small>'+c.direccion+'</small>' : ''}`);
    });

    map.fitBounds(L.latLngBounds(latlngs).pad(0.15));

    // Ruta por calles (OSRM) — funciona online, se omite offline
    const coordsOSRM = clientes.map(c => `${parseFloat(c.lng).toFixed(6)},${parseFloat(c.lat).toFixed(6)}`).join(';');
    fetch(`https://router.project-osrm.org/route/v1/driving/${coordsOSRM}?overview=full&geometries=geojson`)
        .then(r => r.json())
        .then(data => {
            if (data.code === 'Ok' && data.routes?.length) {
                const layer = L.geoJSON(data.routes[0].geometry, {
                    style: { color: '#f05010', weight: 4, opacity: 0.85 }
                }).addTo(map);
                map.fitBounds(layer.getBounds().pad(0.1));
                const distKm = (data.routes[0].distance / 1000).toFixed(1);
                const durMin = Math.round(data.routes[0].duration / 60);
                const rs = document.getElementById('routeStatus');
                if (rs) rs.innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i>Ruta calculada · <strong>${distKm} km</strong> · ~<strong>${durMin} min</strong>`;
            } else { mostrarLineaRecta(latlngs); }
        })
        .catch(() => mostrarLineaRecta(latlngs));

    // Botón Google Maps
    const gmParts = clientes.map(c => `${parseFloat(c.lat).toFixed(6)},${parseFloat(c.lng).toFixed(6)}`);
    const btnGM = document.getElementById('btnGoogleMaps');
    if (btnGM) btnGM.href = 'https://www.google.com/maps/dir/' + gmParts.join('/');
}

function mostrarLineaRecta(latlngs) {
    L.polyline(latlngs, { color: '#f05010', weight: 3, opacity: 0.7, dashArray: '8,6' }).addTo(map);
    const rs = document.getElementById('routeStatus');
    if (rs) rs.innerHTML = '<i class="bi bi-exclamation-circle text-warning me-1"></i>Ruta aproximada (línea recta)';
}

// ── Marcadores GPS de visitas ─────────────────────────────
function agregarMarcadorInicio(lat, lng) {
    const icon = L.divIcon({
        className: '',
        html: `<div style="background:#3b82f6;color:#fff;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.4)"><i class="bi bi-flag-fill"></i></div>`,
        iconSize: [28, 28], iconAnchor: [14, 14]
    });
    L.marker([lat, lng], { icon }).addTo(map).bindPopup('Inicio de ruta');
}

function agregarMarcadorVisita(clienteId, lat, lng, estado) {
    if (marcadoresVisita[clienteId]) map.removeLayer(marcadoresVisita[clienteId]);
    const isV = estado === 'visitado';
    const icon = L.divIcon({
        className: '',
        html: `<div style="background:${isV ? '#22c55e' : '#f59e0b'};width:14px;height:14px;border-radius:50%;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,0.4)"></div>`,
        iconSize: [14, 14], iconAnchor: [7, 7]
    });
    marcadoresVisita[clienteId] = L.marker([lat, lng], { icon }).addTo(map)
        .bindPopup(isV ? 'Visitado' : 'Ausente');
}

// Inicializar marcadores desde ruta activa existente
<?php if ($ruta_activa): ?>
<?php if ($ruta_activa['lat_inicio'] && $ruta_activa['lng_inicio']): ?>
agregarMarcadorInicio(<?= (float)$ruta_activa['lat_inicio'] ?>, <?= (float)$ruta_activa['lng_inicio'] ?>);
<?php endif; ?>
<?php foreach ($visitas_map as $cid => $v): ?>
<?php if ($v['lat'] && $v['lng']): ?>
agregarMarcadorVisita(<?= (int)$cid ?>, <?= (float)$v['lat'] ?>, <?= (float)$v['lng'] ?>, '<?= $v['estado'] === 'visitado' ? 'visitado' : 'ausente' ?>');
<?php endif; ?>
<?php endforeach; ?>
<?php endif; ?>

// ── Cola offline (localStorage) ───────────────────────────
const QUEUE_KEY = 'acces_ruta_q_' + idCircuito;
function getQueue() { return JSON.parse(localStorage.getItem(QUEUE_KEY) || '[]'); }
function saveQueue(q) { localStorage.setItem(QUEUE_KEY, JSON.stringify(q)); }

// ── Detección de conectividad real ────────────────────────
// navigator.onLine es true incluso en redes sin internet (WiFi con portal).
// Hacemos un ping al servidor para confirmar conectividad real.
async function checkConnectivity() {
    if (!navigator.onLine) return false;
    try {
        const ctrl = new AbortController();
        setTimeout(() => ctrl.abort(), 3000);
        const res = await fetch(BASE + 'ping?_acces_ping=1', {
            cache: 'no-store', signal: ctrl.signal
        });
        return res.ok;
    } catch { return false; }
}

function showOfflineBanner() { document.getElementById('bannerOffline').classList.remove('d-none'); }
function hideOfflineBanner() { document.getElementById('bannerOffline').classList.add('d-none'); }

window.addEventListener('offline', showOfflineBanner);
window.addEventListener('online',  async () => {
    const ok = await checkConnectivity();
    if (ok) {
        hideOfflineBanner();
        if (idRuta) syncQueue();
    }
});

// Al cargar la página, verificar conectividad real
window.addEventListener('load', async () => {
    const ok = await checkConnectivity();
    if (!ok) showOfflineBanner();
    else if (idRuta) syncQueue(); // sincronizar cola pendiente si hay ruta activa
});

// Aplicar visitas pendientes de la cola al cargar la página
getQueue().forEach(item => actualizarVisitaUI(item.cliente_id, item.estado));
actualizarContador();

// Sincronizar cola cuando hay conexión
async function syncQueue() {
    const q = getQueue();
    if (!q.length) return;
    const elSync = document.getElementById('estadoSync');
    if (elSync) elSync.classList.remove('d-none');
    const remaining = [];
    for (const item of q) {
        const fd = new FormData();
        fd.append('id_ruta',    item.id_ruta);
        fd.append('cliente_id', item.cliente_id);
        fd.append('lat',        item.lat ?? '');
        fd.append('lng',        item.lng ?? '');
        fd.append('estado',     item.estado);
        fd.append(csrfName,     csrfHash);
        try {
            const res = await fetch(BASE + 'rutas/visita', { method: 'POST', body: fd });
            if (!res.ok) { remaining.push(item); break; }
            const data = await res.json();
            if (data.ok) { csrfHash = data.csrf_hash; }
            else { remaining.push(item); }
        } catch { remaining.push(item); break; }
    }
    saveQueue(remaining);
    if (elSync) elSync.classList.add('d-none');
}

// ── Acciones de ruta ──────────────────────────────────────
async function comenzarRuta() {
    if (!navigator.onLine) {
        document.getElementById('bannerOffline').classList.remove('d-none');
        alert('Necesitás internet para comenzar la ruta.');
        return;
    }
    const btn = document.getElementById('btnComenzarRuta');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Iniciando...';

    let lat = null, lng = null;
    try {
        const pos = await new Promise((res, rej) =>
            navigator.geolocation.getCurrentPosition(res, rej, { timeout: 8000, enableHighAccuracy: true }));
        lat = pos.coords.latitude;
        lng = pos.coords.longitude;
    } catch {}

    const fd = new FormData();
    fd.append('id_circuito', idCircuito);
    fd.append('lat',         lat ?? '');
    fd.append('lng',         lng ?? '');
    fd.append(csrfName,      csrfHash);

    try {
        const res  = await fetch(BASE + 'rutas/iniciar', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.ok) {
            idRuta    = data.id_ruta;
            csrfHash  = data.csrf_hash;
            btn.classList.add('d-none');
            document.getElementById('btnFinalizarRuta').classList.remove('d-none');
            const ahora   = new Date();
            const horaStr = ahora.getHours().toString().padStart(2,'0') + ':' + ahora.getMinutes().toString().padStart(2,'0');
            let gpsHtml   = '';
            if (lat && lng) {
                const mapsUrl = `https://www.google.com/maps?q=${lat.toFixed(6)},${lng.toFixed(6)}`;
                gpsHtml = `<div class="small text-muted mt-1"><i class="bi bi-geo-alt-fill text-danger me-1"></i>` +
                          `<a href="${mapsUrl}" target="_blank" class="text-muted text-decoration-none">` +
                          `${lat.toFixed(5)}, ${lng.toFixed(5)}</a></div>`;
                agregarMarcadorInicio(lat, lng);
            } else {
                gpsHtml = `<div class="small text-warning mt-1"><i class="bi bi-exclamation-triangle me-1"></i>Sin GPS al iniciar</div>`;
            }
            document.getElementById('infoRuta').innerHTML =
                '<span class="badge bg-success-subtle text-success border border-success-subtle">' +
                '<i class="bi bi-circle-fill me-1" style="font-size:.45rem;vertical-align:middle"></i>Activa</span>' +
                ` Iniciada a las <strong>${horaStr}</strong>` + gpsHtml;
            actualizarContador();
            syncQueue();
        } else {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-play-fill me-1"></i>Comenzar Ruta';
        }
    } catch {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-play-fill me-1"></i>Comenzar Ruta';
        alert('Error de conexión.');
    }
}

async function finalizarRuta() {
    if (!confirm('¿Finalizar la ruta actual?')) return;
    if (!navigator.onLine) { alert('Necesitás conexión para finalizar la ruta.'); return; }
    const btn = document.getElementById('btnFinalizarRuta');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Finalizando...';

    const fd = new FormData();
    fd.append('id_ruta', idRuta);
    fd.append(csrfName,  csrfHash);

    try {
        const res  = await fetch(BASE + 'rutas/finalizar', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.ok) {
            csrfHash = data.csrf_hash;
            idRuta   = null;
            btn.classList.add('d-none');
            const btnCom = document.getElementById('btnComenzarRuta');
            btnCom.classList.remove('d-none');
            btnCom.disabled = false;
            btnCom.innerHTML = '<i class="bi bi-play-fill me-1"></i>Comenzar Ruta';
            document.getElementById('infoRuta').innerHTML =
                '<span class="text-muted"><i class="bi bi-circle me-1"></i>Sin ruta activa</span>';
        } else {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-stop-fill me-1"></i>Finalizar Ruta';
        }
    } catch {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-stop-fill me-1"></i>Finalizar Ruta';
        alert('Error al finalizar la ruta.');
    }
}

async function registrarVisita(clienteId, estado) {
    if (!idRuta) {
        alert('Primero comenzá la ruta con el botón "Comenzar Ruta".');
        return;
    }
    const ahora = new Date().toISOString().replace('T', ' ').slice(0, 19);

    let lat = null, lng = null;
    try {
        const pos = await new Promise((res, rej) =>
            navigator.geolocation.getCurrentPosition(res, rej, { timeout: 6000, enableHighAccuracy: true }));
        lat = pos.coords.latitude;
        lng = pos.coords.longitude;
    } catch {}

    // Sin conexión → encolar
    if (!navigator.onLine) {
        const q = getQueue();
        q.push({ id_ruta: idRuta, cliente_id: clienteId, estado, lat, lng, fecha_hora: ahora });
        saveQueue(q);
        actualizarVisitaUI(clienteId, estado);
        return;
    }

    const fd = new FormData();
    fd.append('id_ruta',    idRuta);
    fd.append('cliente_id', clienteId);
    fd.append('lat',        lat ?? '');
    fd.append('lng',        lng ?? '');
    fd.append('estado',     estado);
    fd.append(csrfName,     csrfHash);

    try {
        const res  = await fetch(BASE + 'rutas/visita', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.ok) {
            csrfHash = data.csrf_hash;
            actualizarVisitaUI(clienteId, estado);
            if (lat && lng) agregarMarcadorVisita(clienteId, lat, lng, estado);
        } else {
            alert('No se pudo registrar la visita.');
        }
    } catch {
        // Falla de red → encolar
        const q = getQueue();
        q.push({ id_ruta: idRuta, cliente_id: clienteId, estado, lat, lng, fecha_hora: ahora });
        saveQueue(q);
        actualizarVisitaUI(clienteId, estado);
    }
}

// ── UI helpers ────────────────────────────────────────────
function actualizarVisitaUI(clienteId, estado) {
    const ctrl = document.getElementById('visita-ctrl-' + clienteId);
    if (!ctrl) return;
    const isV  = estado === 'visitado';
    ctrl.innerHTML =
        `<span class="badge ${isV ? 'bg-success' : 'bg-warning text-dark'} py-1 px-2" style="font-size:.72rem">` +
        `<i class="bi bi-${isV ? 'check-circle' : 'person-x'} me-1"></i>${isV ? 'Visitado' : 'Ausente'}</span>`;
    const row = document.getElementById('cliente-row-' + clienteId);
    if (row) row.style.borderLeft = `4px solid ${isV ? '#22c55e' : '#f59e0b'}`;
}

function actualizarContador() {
    const cnt = document.querySelectorAll('[id^="visita-ctrl-"] .badge').length;
    const el  = document.getElementById('contadorVisitas');
    if (!el) return;
    if (cnt > 0) {
        el.classList.remove('d-none');
        document.getElementById('visitasCnt').textContent = cnt;
    }
}
</script>
<?= $this->endSection() ?>
