<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header">
        <i class="bi bi-gear-wide-connected me-2"></i><?= esc($titulo) ?>
    </div>
    <div class="card-body">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger">
            <?= $validation->listErrors() ?>
        </div>
        <?php endif; ?>

        <?php
            $action = $componente
                ? base_url('componentes/actualizar/'.$componente['id_componente'])
                : base_url('componentes/guardar');
        ?>

        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>

            <div class="fw-semibold text-muted mb-3" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">
                Asignacion
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Vehiculo / Equipo <span class="text-danger">*</span></label>
                <select name="id_equipo" class="form-select" required>
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($equipos as $eq): ?>
                    <option value="<?= $eq['id_equipo'] ?>"
                        <?= (($componente['id_equipo'] ?? $id_equipo) == $eq['id_equipo']) ? 'selected' : '' ?>>
                        <?= esc($eq['codigo']) ?><?= !empty($eq['dominio']) ? ' ('.$eq['dominio'].')' : '' ?> — <?= esc($eq['descripcion']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Descripcion</label>
                <input type="text" name="descripcion" class="form-control"
                       placeholder="Ej: Bateria 12V 100Ah"
                       value="<?= esc($componente['descripcion'] ?? old('descripcion')) ?>">
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Tipo de Accesorio / Componente <span class="text-danger">*</span></label>
                    <select name="tipo" id="selectTipo" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($tipos as $t): ?>
                        <option value="<?= $t['id_tipo_accesorio'] ?>"
                            <?= (($componente['tipo'] ?? old('tipo')) == $t['id_tipo_accesorio']) ? 'selected' : '' ?>>
                            <?= esc($t['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Seccion <span class="text-danger">*</span></label>
                    <select name="seccion" class="form-select" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($secciones as $s): ?>
                        <option value="<?= $s['id_seccion'] ?>"
                            <?= (($componente['seccion'] ?? old('seccion')) == $s['id_seccion']) ? 'selected' : '' ?>>
                            <?= esc($s['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <hr class="my-3">
            <div class="fw-semibold text-muted mb-3" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">
                Marca y Proveedor
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Marca</label>
                    <select name="id_marca" id="selectMarca" class="form-select">
                        <option value="">-- Sin especificar --</option>
                        <?php foreach ($marcas as $m): ?>
                        <option value="<?= $m['id_marca'] ?>"
                            <?= (($componente['id_marca'] ?? old('id_marca')) == $m['id_marca']) ? 'selected' : '' ?>>
                            <?= esc($m['marca']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">
                        <a href="<?= base_url('marcas') ?>" target="_blank">
                            <i class="bi bi-plus-circle me-1"></i>Agregar nueva marca
                        </a>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Proveedor</label>
                    <select name="id_proveedor" id="selectProveedor" class="form-select">
                        <option value="">-- Sin especificar --</option>
                        <?php foreach ($proveedores as $p): ?>
                        <option value="<?= $p['id_proveedor'] ?>"
                            <?= (($componente['id_proveedor'] ?? old('id_proveedor')) == $p['id_proveedor']) ? 'selected' : '' ?>>
                            <?= esc($p['razon_social']) ?><?= !empty($p['cuit_cuil_dni']) ? ' — '.$p['cuit_cuil_dni'] : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">
                        <a href="<?= base_url('proveedores/nuevo') ?>" target="_blank">
                            <i class="bi bi-plus-circle me-1"></i>Agregar nuevo proveedor
                        </a>
                    </div>
                </div>
            </div>

            <hr class="my-3">
            <div class="fw-semibold text-muted mb-3" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">
                Identificacion y Vencimiento
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Codigo de Trazabilidad</label>
                    <input type="text" name="codigo_trazabilidad" class="form-control"
                           placeholder="Ej: TRAZ-2024-001"
                           value="<?= esc($componente['codigo_trazabilidad'] ?? old('codigo_trazabilidad')) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Fecha de Vencimiento <span class="text-danger">*</span></label>
                <input type="date" name="fecha_vencimiento" class="form-control"
                       value="<?= esc($componente['fecha_vencimiento'] ?? old('fecha_vencimiento')) ?>" required>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Guardar
                </button>
                <a href="<?= base_url('componentes') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Volver
                </a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const MARCAS_ALL = <?= json_encode(array_map(fn($m) => ['id' => $m['id_marca'], 'nombre' => $m['marca']], $marcas)) ?>;
const MARCA_ACTUAL = <?= (int)(($componente['id_marca'] ?? 0)) ?>;
const TIPO_ACTUAL  = <?= (int)(($componente['tipo'] ?? 0)) ?>;

const selTipo  = document.getElementById('selectTipo');
const selMarca = document.getElementById('selectMarca');

function actualizarMarcas(idTipo, mantenerSeleccion) {
    if (!idTipo) {
        poblarMarcas(MARCAS_ALL, mantenerSeleccion ? MARCA_ACTUAL : 0);
        return;
    }
    fetch('<?= base_url('marcas/por-tipo/') ?>' + idTipo)
        .then(r => r.json())
        .then(data => {
            poblarMarcas(data.length ? data : MARCAS_ALL, mantenerSeleccion ? MARCA_ACTUAL : 0);
            if (!data.length) {
                selMarca.closest('.mb-3').querySelector('.form-text').textContent =
                    'Sin marcas para este tipo — se muestran todas.';
            } else {
                selMarca.closest('.mb-3').querySelector('.form-text a') &&
                    (selMarca.closest('.mb-3').querySelector('.form-text').innerHTML =
                        '<a href="<?= base_url('marcas') ?>" target="_blank"><i class="bi bi-plus-circle me-1"></i>Agregar nueva marca</a>');
            }
        });
}

function poblarMarcas(lista, seleccionado) {
    selMarca.innerHTML = '<option value="">-- Sin especificar --</option>';
    lista.forEach(m => {
        const id     = m.id_marca ?? m.id;
        const nombre = m.marca   ?? m.nombre;
        const opt = document.createElement('option');
        opt.value = id;
        opt.textContent = nombre;
        if (id == seleccionado) opt.selected = true;
        selMarca.appendChild(opt);
    });
}

selTipo.addEventListener('change', () => actualizarMarcas(selTipo.value, false));

// Al cargar, si hay tipo pre-seleccionado, filtrar marcas manteniendo la marca actual
if (TIPO_ACTUAL) actualizarMarcas(TIPO_ACTUAL, true);

</script>
<?= $this->endSection() ?>
