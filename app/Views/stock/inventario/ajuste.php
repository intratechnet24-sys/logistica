<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-7">
<div class="card">
    <div class="card-header"><i class="bi bi-sliders me-2"></i>Ajuste de Stock</div>
    <div class="card-body">
        <p class="text-muted">El ajuste modifica el stock de un producto en un almacén de forma directa. Queda registrado en el historial como un movimiento de tipo "Ajuste".</p>

        <form action="<?= base_url('stock/inventario/ajuste/guardar') ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Almacén <span class="text-danger">*</span></label>
                <select name="almacen_id" class="form-select" required>
                    <option value="">-- Seleccionar almacén --</option>
                    <?php foreach ($almacenes as $a): ?>
                    <option value="<?= $a['id_almacen'] ?>"><?= esc($a['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Producto <span class="text-danger">*</span></label>
                <input type="text" id="buscarProducto" class="form-control" placeholder="Buscar por código o nombre..." autocomplete="off">
                <input type="hidden" name="producto_id" id="productoId" required>
                <div id="sugerencias" class="list-group position-relative" style="z-index:10"></div>
                <div class="form-text" id="productoSeleccionado"></div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Tipo de ajuste <span class="text-danger">*</span></label>
                    <select name="tipo" class="form-select" required>
                        <option value="establecer">Establecer cantidad exacta</option>
                        <option value="sumar">Sumar al stock actual</option>
                        <option value="restar">Restar del stock actual</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Cantidad <span class="text-danger">*</span></label>
                    <input type="number" name="cantidad" class="form-control" min="0" step="0.01" required>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Aplicar ajuste</button>
                <a href="<?= base_url('stock/inventario') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const inputBuscar = document.getElementById('buscarProducto');
const inputId      = document.getElementById('productoId');
const sugerencias  = document.getElementById('sugerencias');
const seleccionado = document.getElementById('productoSeleccionado');

let timeoutId = null;
inputBuscar.addEventListener('input', function() {
    inputId.value = '';
    clearTimeout(timeoutId);
    const q = this.value.trim();
    if (q.length < 2) { sugerencias.innerHTML = ''; return; }

    timeoutId = setTimeout(() => {
        fetch('<?= base_url('stock/productos/buscar') ?>?q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(data => {
                sugerencias.innerHTML = '';
                data.forEach(p => {
                    const item = document.createElement('a');
                    item.href = '#';
                    item.className = 'list-group-item list-group-item-action';
                    item.textContent = p.codigo + ' — ' + p.nombre;
                    item.addEventListener('click', e => {
                        e.preventDefault();
                        inputId.value = p.id_producto;
                        inputBuscar.value = p.codigo + ' — ' + p.nombre;
                        seleccionado.textContent = 'Producto seleccionado: ' + p.nombre;
                        sugerencias.innerHTML = '';
                    });
                    sugerencias.appendChild(item);
                });
            });
    }, 250);
});
</script>
<?= $this->endSection() ?>
