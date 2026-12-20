<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <a href="<?= base_url('rutas') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
    <div class="d-flex align-items-center gap-2">
        <span class="badge <?= $ruta['estado']==='activa' ? 'bg-success' : 'bg-secondary' ?> px-3 py-2">
            <?= $ruta['estado'] === 'activa' ? 'Activa' : 'Finalizada' ?>
        </span>
        <a href="<?= base_url('circuitos/ver/'.$ruta['id_circuito']) ?>"
           class="btn btn-sm btn-outline-primary">
            <i class="bi bi-map me-1"></i>Ver Circuito
        </a>
    </div>
</div>

<div class="row g-3 mb-3">
    <!-- Info de la ruta -->
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Datos de la Ruta</div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Circuito</dt>
                    <dd class="col-7 fw-semibold"><?= esc($ruta['nro_circuito'] ?? '—') ?></dd>

                    <?php if ($ruta['desc_circuito']): ?>
                    <dt class="col-5 text-muted">Descripción</dt>
                    <dd class="col-7"><?= esc($ruta['desc_circuito']) ?></dd>
                    <?php endif; ?>

                    <dt class="col-5 text-muted">Conductor</dt>
                    <dd class="col-7"><?= esc(trim(($ruta['nombre'] ?? '') . ' ' . ($ruta['apellido'] ?? ''))) ?: '—' ?></dd>

                    <dt class="col-5 text-muted">Inicio</dt>
                    <dd class="col-7">
                        <div class="fw-semibold"><?= date('d/m/Y', strtotime($ruta['fecha_inicio'])) ?></div>
                        <div class="text-muted" style="font-size:.8rem">
                            <i class="bi bi-clock me-1"></i><?= date('H:i:s', strtotime($ruta['fecha_inicio'])) ?>
                        </div>
                        <?php if ($ruta['lat_inicio'] && $ruta['lng_inicio']): ?>
                        <?php $mapsUrl = 'https://www.google.com/maps?q='.((float)$ruta['lat_inicio']).','.((float)$ruta['lng_inicio']); ?>
                        <div class="mt-1">
                            <a href="<?= $mapsUrl ?>" target="_blank"
                               class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none"
                               style="font-size:.7rem">
                                <i class="bi bi-geo-alt-fill me-1"></i>Ver GPS inicio
                            </a>
                            <div class="text-muted" style="font-size:.7rem;margin-top:2px">
                                <?= number_format((float)$ruta['lat_inicio'], 6) ?>,
                                <?= number_format((float)$ruta['lng_inicio'], 6) ?>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="small text-warning mt-1" style="font-size:.72rem">
                            <i class="bi bi-exclamation-triangle me-1"></i>Sin GPS al iniciar
                        </div>
                        <?php endif; ?>
                    </dd>

                    <?php if ($ruta['fecha_fin']): ?>
                    <?php
                        $seg = strtotime($ruta['fecha_fin']) - strtotime($ruta['fecha_inicio']);
                        $h   = floor($seg / 3600);
                        $m   = floor(($seg % 3600) / 60);
                        $dur = $h > 0 ? "{$h}h {$m}m" : "{$m}m";
                    ?>
                    <dt class="col-5 text-muted">Fin</dt>
                    <dd class="col-7"><?= date('d/m/Y H:i', strtotime($ruta['fecha_fin'])) ?></dd>

                    <dt class="col-5 text-muted">Duración</dt>
                    <dd class="col-7 fw-semibold"><?= $dur ?></dd>
                    <?php endif; ?>

                    <dt class="col-5 text-muted">Clientes</dt>
                    <dd class="col-7">
                        <?php
                            $total_clientes = count($clientes_circuito);
                            $visitados = 0; $ausentes = 0;
                            foreach ($clientes_circuito as $c) {
                                $v = $visitas_map[$c['cliente_id']] ?? null;
                                if (!$v) continue;
                                if ($v['estado'] === 'visitado') $visitados++;
                                else $ausentes++;
                            }
                            $pendientes = $total_clientes - $visitados - $ausentes;
                        ?>
                        <span class="badge bg-success me-1"><?= $visitados ?> visitados</span>
                        <?php if ($ausentes > 0): ?>
                        <span class="badge bg-warning text-dark me-1"><?= $ausentes ?> ausentes</span>
                        <?php endif; ?>
                        <?php if ($pendientes > 0): ?>
                        <span class="badge bg-secondary"><?= $pendientes ?> pendientes</span>
                        <?php endif; ?>
                    </dd>

                </dl>
            </div>
        </div>
    </div>

    <!-- Mapa -->
    <div class="col-md-8">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-map me-2"></i>Recorrido GPS</div>
            <div class="card-body p-0">
                <div id="map" style="height:380px;border-radius:0 0 12px 12px"></div>
            </div>
        </div>
    </div>
</div>

<!-- Tabla: todos los clientes del circuito + datos de visita si existen -->
<div class="card">
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-list-check me-1"></i>Clientes del Circuito
        <span class="badge bg-secondary ms-1"><?= count($clientes_circuito) ?></span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($clientes_circuito)): ?>
        <div class="text-muted text-center py-4 small">
            <i class="bi bi-inbox me-2"></i>Este circuito no tiene clientes asignados.
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th style="width:36px">#</th>
                        <th>Cliente</th>
                        <th>Dirección</th>
                        <th style="width:110px">Estado</th>
                        <th style="width:80px">Hora</th>
                        <th style="width:46px" class="text-center">GPS</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Fila inicio de ruta -->
                    <tr class="table-primary bg-opacity-25" style="border-left:4px solid #3b82f6">
                        <td class="text-center">
                            <i class="bi bi-flag-fill text-primary"></i>
                        </td>
                        <td class="fw-semibold text-primary">Inicio de Ruta</td>
                        <td class="text-muted" style="font-size:.78rem">
                            <?php if ($ruta['lat_inicio'] && $ruta['lng_inicio']): ?>
                            <a href="https://www.google.com/maps?q=<?= (float)$ruta['lat_inicio'] ?>,<?= (float)$ruta['lng_inicio'] ?>"
                               target="_blank" class="text-muted text-decoration-none">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i><?= number_format((float)$ruta['lat_inicio'],5) ?>, <?= number_format((float)$ruta['lng_inicio'],5) ?>
                            </a>
                            <?php else: ?>
                            <span class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Sin GPS</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                <i class="bi bi-play-fill me-1"></i>Iniciada
                            </span>
                        </td>
                        <td class="text-muted" style="white-space:nowrap">
                            <div><?= date('d/m/Y', strtotime($ruta['fecha_inicio'])) ?></div>
                            <div style="font-size:.75rem"><?= date('H:i:s', strtotime($ruta['fecha_inicio'])) ?></div>
                        </td>
                        <td class="text-center">
                            <?php if ($ruta['lat_inicio'] && $ruta['lng_inicio']): ?>
                            <a href="https://www.google.com/maps?q=<?= (float)$ruta['lat_inicio'] ?>,<?= (float)$ruta['lng_inicio'] ?>"
                               target="_blank"
                               class="badge bg-light text-dark border text-decoration-none"
                               style="font-size:.68rem"
                               title="<?= number_format((float)$ruta['lat_inicio'],5) ?>, <?= number_format((float)$ruta['lng_inicio'],5) ?>">
                                <i class="bi bi-geo-alt-fill text-primary"></i>
                            </a>
                            <?php else: ?>
                            <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php foreach ($clientes_circuito as $i => $c): ?>
                    <?php $v = $visitas_map[(int)$c['cliente_id']] ?? null; ?>
                    <tr class="<?= $v ? ($v['estado']==='visitado' ? 'table-success bg-opacity-25' : 'table-warning bg-opacity-25') : '' ?>">
                        <td class="text-muted fw-semibold"><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= esc($c['razon_social'] ?? '—') ?></td>
                        <td class="text-muted"><?= esc($c['direccion'] ?? '—') ?></td>
                        <td>
                            <?php if ($v): ?>
                                <?php if ($v['estado'] === 'visitado'): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-check-circle me-1"></i>Visitado
                                </span>
                                <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                    <i class="bi bi-person-x me-1"></i>Ausente
                                </span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted" style="font-size:.75rem">Sin visita</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted" style="white-space:nowrap">
                            <?php if ($v): ?>
                            <div><?= date('d/m/Y', strtotime($v['fecha_hora'])) ?></div>
                            <div style="font-size:.75rem"><?= date('H:i:s', strtotime($v['fecha_hora'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($v && $v['lat'] && $v['lng']): ?>
                            <span class="badge bg-light text-dark border" style="font-size:.68rem"
                                  title="<?= number_format((float)$v['lat'],5) ?>, <?= number_format((float)$v['lng'],5) ?>">
                                <i class="bi bi-geo-alt-fill text-danger"></i>
                            </span>
                            <?php else: ?>
                            <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('map');
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
}).addTo(map);

const puntos  = <?= $puntos_json ?>;
const bounds  = [];

// Marcador de inicio
<?php if ($ruta['lat_inicio'] && $ruta['lng_inicio']): ?>
const inicioLatLng = [<?= (float)$ruta['lat_inicio'] ?>, <?= (float)$ruta['lng_inicio'] ?>];
bounds.push(inicioLatLng);
L.marker(inicioLatLng, {
    icon: L.divIcon({
        className: '',
        html: `<div style="background:#3b82f6;color:#fff;width:28px;height:28px;border-radius:50%;
               display:flex;align-items:center;justify-content:center;font-size:13px;
               border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.4)">
               <i class="bi bi-flag-fill"></i></div>`,
        iconSize: [28, 28], iconAnchor: [14, 14]
    })
}).addTo(map).bindPopup('<strong>Inicio de ruta</strong><br><?= date('d/m/Y', strtotime($ruta['fecha_inicio'])) ?> <strong><?= date('H:i:s', strtotime($ruta['fecha_inicio'])) ?></strong><?php if ($ruta['lat_inicio'] && $ruta['lng_inicio']): ?><br><small><?= number_format((float)$ruta['lat_inicio'],5) ?>, <?= number_format((float)$ruta['lng_inicio'],5) ?></small><?php endif; ?>');
<?php endif; ?>

// Marcadores de visitas y polilínea
const lineaPuntos = <?php if ($ruta['lat_inicio'] && $ruta['lng_inicio']): ?>
    [[<?= (float)$ruta['lat_inicio'] ?>, <?= (float)$ruta['lng_inicio'] ?>]]
<?php else: ?>[]<?php endif; ?>;

puntos.forEach((p, i) => {
    const isV  = p.estado === 'visitado';
    const latlng = [parseFloat(p.lat), parseFloat(p.lng)];
    bounds.push(latlng);
    lineaPuntos.push(latlng);

    const icon = L.divIcon({
        className: '',
        html: `<div style="background:${isV ? '#22c55e' : '#f59e0b'};color:#fff;
               width:26px;height:26px;border-radius:50%;
               display:flex;align-items:center;justify-content:center;
               font-size:11px;font-weight:700;border:2px solid #fff;
               box-shadow:0 2px 5px rgba(0,0,0,0.35)">${i+1}</div>`,
        iconSize: [26, 26], iconAnchor: [13, 13]
    });

    L.marker(latlng, { icon }).addTo(map)
        .bindPopup(`<strong>${p.razon_social || 'Cliente'}</strong><br>
            ${isV ? '✅ Visitado' : '⚠️ Ausente'}<br>
            <small class="text-muted">${p.fecha_hora?.slice(11,16) || ''}</small>`);
});

// Polilínea del recorrido
if (lineaPuntos.length > 1) {
    L.polyline(lineaPuntos, { color: '#3b82f6', weight: 3, opacity: 0.7, dashArray: '6,4' }).addTo(map);
}

// Ajustar vista
if (bounds.length > 0) {
    map.fitBounds(L.latLngBounds(bounds).pad(0.15));
} else {
    map.setView([-34.6, -58.4], 5);
    map.getContainer().insertAdjacentHTML('afterend',
        '<div class="text-muted text-center py-3 small"><i class="bi bi-geo-alt me-1"></i>Sin puntos GPS registrados.</div>');
}
</script>
<?= $this->endSection() ?>
