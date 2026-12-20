<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-person-vcard me-2"></i><?= esc($titulo) ?>
            </div>
            <div class="card-body">

                <?php if (isset($validation)): ?>
                <div class="alert alert-danger py-2">
                    <?= $validation->listErrors() ?>
                </div>
                <?php endif; ?>

                <form action="<?= $cliente
                    ? base_url('clientes/actualizar/'.$cliente['id'])
                    : base_url('clientes/guardar') ?>"
                    method="post">
                    <?= csrf_field() ?>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Código Cliente <span class="text-danger">*</span></label>
                            <input type="text" name="cod_cliente" class="form-control"
                                   value="<?= esc($cliente['cod_cliente'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Razón Social <span class="text-danger">*</span></label>
                            <input type="text" name="razon_social" class="form-control"
                                   value="<?= esc($cliente['razon_social'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">CUIT <span class="text-danger">*</span></label>
                            <input type="text" name="cuit" id="cuit" class="form-control"
                                   placeholder="20-12345678-9" inputmode="numeric" maxlength="13"
                                   pattern="\d{2}-\d{8}-\d{1}" title="Formato: 20-12345678-9"
                                   value="<?= esc($cliente['cuit'] ?? '') ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Dirección</label>
                            <input type="text" name="direccion" class="form-control"
                                   placeholder="Ej: Av. Corrientes 1234"
                                   value="<?= esc($cliente['direccion'] ?? '') ?>">
                        </div>
                    </div>

                    <hr class="my-4">
                    <div class="fw-semibold text-muted mb-3" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">
                        Ubicación
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Provincia</label>
                            <select name="id_provincia" id="selectProvincia" class="form-select">
                                <option value="">-- Seleccionar provincia --</option>
                                <?php foreach ($provincias as $prov): ?>
                                <option value="<?= $prov['id_provincia'] ?>"
                                        data-nombre="<?= esc($prov['provincia']) ?>"
                                    <?= (!empty($cliente['id_provincia']) && $cliente['id_provincia'] == $prov['id_provincia']) ? 'selected' : '' ?>>
                                    <?= esc($prov['provincia']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Localidad</label>
                            <select name="id_localidad" id="selectLocalidad" class="form-select">
                                <option value="">-- Seleccionar localidad --</option>
                                <?php foreach ($localidades as $loc): ?>
                                <option value="<?= $loc['id_localidad'] ?>"
                                        data-nombre="<?= esc($loc['localidad']) ?>"
                                    <?= (!empty($cliente['id_localidad']) && $cliente['id_localidad'] == $loc['id_localidad']) ? 'selected' : '' ?>>
                                    <?= esc($loc['localidad']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-2">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label fw-semibold mb-0">
                                <i class="bi bi-geo-alt me-1 text-danger"></i>Punto GPS
                                <span class="text-muted fw-normal small">(click en el mapa o arrastrá el marcador)</span>
                            </label>
                            <button type="button" id="btnGeocodificar" class="btn btn-sm btn-outline-primary"
                                    onclick="geocodificarDireccion()">
                                <i class="bi bi-search me-1"></i>Geocodificar dirección
                            </button>
                        </div>

                        <div id="map" style="height:350px;border-radius:8px;border:1px solid #dee2e6"></div>

                        <input type="hidden" name="lat" id="lat" value="<?= esc($cliente['lat'] ?? '') ?>">
                        <input type="hidden" name="lng" id="lng" value="<?= esc($cliente['lng'] ?? '') ?>">

                        <div class="mt-2 d-flex gap-3 align-items-center">
                            <small class="text-muted">
                                Lat: <span id="latDisplay"><?= ($cliente['lat'] ?? '') ?: '—' ?></span>
                                &nbsp;Lng: <span id="lngDisplay"><?= ($cliente['lng'] ?? '') ?: '—' ?></span>
                            </small>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="limpiarGPS()">
                                <i class="bi bi-x-circle me-1"></i>Quitar punto
                            </button>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <a href="<?= base_url('clientes') ?>" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
// ── Máscara CUIT (20-12345678-9) ───────────────────────────────
document.getElementById('cuit').addEventListener('input', function(e) {
    let digits = e.target.value.replace(/\D/g, '').slice(0, 11);
    let formateado = digits;
    if (digits.length > 2)  formateado = digits.slice(0, 2) + '-' + digits.slice(2);
    if (digits.length > 10) formateado = digits.slice(0, 2) + '-' + digits.slice(2, 10) + '-' + digits.slice(10);
    e.target.value = formateado;
});

// ── Mapa ──────────────────────────────────────────────────────
const initLat  = <?= ($cliente && $cliente['lat']) ? (float)$cliente['lat'] : -34.6 ?>;
const initLng  = <?= ($cliente && $cliente['lng']) ? (float)$cliente['lng'] : -58.4 ?>;
const initZoom = <?= ($cliente && $cliente['lat']) ? 14 : 5 ?>;

const map = L.map('map').setView([initLat, initLng], initZoom);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
}).addTo(map);

let marker = null;

<?php if ($cliente && $cliente['lat'] && $cliente['lng']): ?>
marker = L.marker([<?= (float)$cliente['lat'] ?>, <?= (float)$cliente['lng'] ?>], { draggable: true }).addTo(map);
marker.on('dragend', e => setCoordenadas(e.target.getLatLng().lat, e.target.getLatLng().lng));
<?php endif; ?>

map.on('click', function(e) {
    if (marker) {
        marker.setLatLng(e.latlng);
    } else {
        marker = L.marker(e.latlng, { draggable: true }).addTo(map);
        marker.on('dragend', e => setCoordenadas(e.target.getLatLng().lat, e.target.getLatLng().lng));
    }
    setCoordenadas(e.latlng.lat, e.latlng.lng);
});

function setCoordenadas(lat, lng) {
    document.getElementById('lat').value = lat.toFixed(8);
    document.getElementById('lng').value = lng.toFixed(8);
    document.getElementById('latDisplay').textContent = lat.toFixed(6);
    document.getElementById('lngDisplay').textContent = lng.toFixed(6);
}

function limpiarGPS() {
    if (marker) { map.removeLayer(marker); marker = null; }
    document.getElementById('lat').value = '';
    document.getElementById('lng').value = '';
    document.getElementById('latDisplay').textContent = '—';
    document.getElementById('lngDisplay').textContent = '—';
}

// ── Nominatim: solo centrar mapa (sin colocar marcador) ───────
async function centrarMapa(query, zoom) {
    try {
        const url = 'https://nominatim.openstreetmap.org/search?'
            + new URLSearchParams({ q: query, countrycodes: 'ar', format: 'json', limit: 1 });
        const resp = await fetch(url, { headers: { 'Accept-Language': 'es' } });
        const data = await resp.json();
        if (data.length > 0) {
            map.setView([parseFloat(data[0].lat), parseFloat(data[0].lon)], zoom);
        }
    } catch(e) {}
}

// ── Nominatim: geocodificar y colocar marcador ────────────────
async function geocodificarDireccion() {
    const dir     = document.querySelector('[name="direccion"]').value.trim();
    const selProv = document.getElementById('selectProvincia');
    const selLoc  = document.getElementById('selectLocalidad');
    const nomProv = selProv.options[selProv.selectedIndex]?.dataset.nombre ?? '';
    const nomLoc  = selLoc.options[selLoc.selectedIndex]?.dataset.nombre ?? '';

    if (!dir && !nomLoc && !nomProv) {
        alert('Completá al menos la dirección o seleccioná provincia/localidad.');
        return;
    }

    const btn   = document.getElementById('btnGeocodificar');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Buscando...';

    const nominatim = async (params) => {
        const r = await fetch(
            'https://nominatim.openstreetmap.org/search?' + new URLSearchParams(params),
            { headers: { 'Accept-Language': 'es' } }
        );
        return r.json();
    };

    // Returns true if result's state matches nomProv (tolerates accents/case)
    const enProvincia = (result, prov) => {
        if (!prov) return true;
        const st = (result.address?.state ?? result.display_name ?? '').toLowerCase();
        const p  = prov.toLowerCase();
        return st.includes(p) || p.includes(st.split(' ')[0]);
    };

    try {
        const BASE = { countrycodes: 'ar', format: 'json', limit: 5, addressdetails: 1 };
        let resultado = null;

        if (nomProv) {
            // 1. Structured search: street + city + state
            let data = await nominatim({ ...BASE,
                ...(dir    ? { street: dir }    : {}),
                ...(nomLoc ? { city: nomLoc }   : {}),
                state: nomProv, country: 'Argentina'
            });
            resultado = data.find(r => enProvincia(r, nomProv)) ?? null;

            // 2. Fallback: free-text with province, filter by state
            if (!resultado) {
                const q = [dir, nomLoc, nomProv, 'Argentina'].filter(Boolean).join(', ');
                data = await nominatim({ ...BASE, q });
                resultado = data.find(r => enProvincia(r, nomProv)) ?? data[0] ?? null;
            }
        } else {
            const q = [dir, nomLoc, 'Argentina'].filter(Boolean).join(', ');
            const data = await nominatim({ ...BASE, q });
            resultado = data[0] ?? null;
        }

        if (resultado) {
            const lat = parseFloat(resultado.lat);
            const lng = parseFloat(resultado.lon);
            map.setView([lat, lng], 16);
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', e => setCoordenadas(e.target.getLatLng().lat, e.target.getLatLng().lng));
            }
            setCoordenadas(lat, lng);
            marker.bindPopup('Ubicación encontrada.<br><small>Arrastrá el marcador para ajustar.</small>').openPopup();
        } else {
            alert('No se encontró la dirección. Intentá con menos detalle o hacé click directamente en el mapa.');
        }
    } catch(e) {
        alert('Error al buscar la dirección. Verificá tu conexión a internet.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-search me-1"></i>Geocodificar dirección';
    }
}

// ── Al cargar: centrar mapa en provincia/localidad guardada ───
window.addEventListener('load', function() {
    <?php if (!($cliente && !empty($cliente['lat']))): ?>
    // Sin GPS guardado → centrar según provincia/localidad si están seleccionadas
    const selProv = document.getElementById('selectProvincia');
    const selLoc  = document.getElementById('selectLocalidad');
    const nomProv = selProv.options[selProv.selectedIndex]?.dataset.nombre ?? '';
    const nomLoc  = selLoc.options[selLoc.selectedIndex]?.dataset.nombre ?? '';

    if (nomLoc && nomProv) {
        centrarMapa(nomLoc + ', ' + nomProv + ', Argentina', 12);
    } else if (nomProv) {
        centrarMapa(nomProv + ', Argentina', 8);
    }
    <?php endif; ?>
});

// ── Provincia → cargar localidades + centrar mapa ─────────────
document.getElementById('selectProvincia').addEventListener('change', function() {
    const id     = this.value;
    const nombre = this.options[this.selectedIndex]?.dataset.nombre ?? '';
    const sel    = document.getElementById('selectLocalidad');

    sel.innerHTML = '<option value="">Cargando...</option>';

    if (!id) {
        sel.innerHTML = '<option value="">-- Seleccionar localidad --</option>';
        return;
    }

    if (nombre) centrarMapa(nombre + ', Argentina', 8);

    fetch('<?= base_url('proveedores/localidades') ?>/' + id)
        .then(r => r.json())
        .then(data => {
            sel.innerHTML = '<option value="">-- Seleccionar localidad --</option>';
            data.forEach(l => {
                const opt = document.createElement('option');
                opt.value = l.id_localidad;
                opt.dataset.nombre = l.localidad;
                opt.textContent = l.localidad;
                sel.appendChild(opt);
            });
        });
});

// ── Localidad → centrar mapa ──────────────────────────────────
document.getElementById('selectLocalidad').addEventListener('change', function() {
    const nomLoc  = this.options[this.selectedIndex]?.dataset.nombre ?? '';
    const nomProv = document.getElementById('selectProvincia').options[
        document.getElementById('selectProvincia').selectedIndex
    ]?.dataset.nombre ?? '';

    if (nomLoc && nomProv) {
        centrarMapa(nomLoc + ', ' + nomProv + ', Argentina', 12);
    } else if (nomLoc) {
        centrarMapa(nomLoc + ', Argentina', 12);
    }
});
</script>
<?= $this->endSection() ?>
