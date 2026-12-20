<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-6">
<div class="card">
    <div class="card-header"><i class="bi bi-percent me-2"></i><?= esc($titulo) ?></div>
    <div class="card-body">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <form action="<?= base_url('stock/apropiacion-setup/guardar') ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Aplica a</label>
                <select name="tipo_setup" id="selTipoSetup" class="form-select">
                    <option value="categoria">Una categoría completa</option>
                    <option value="producto">Un producto puntual</option>
                </select>
            </div>

            <div class="mb-3" id="grupoCategoria">
                <label class="form-label fw-semibold">Categoría</label>
                <select name="id_categoria" class="form-select">
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($categorias as $c): ?>
                    <option value="<?= $c['id_categoria'] ?>"><?= esc($c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3 d-none" id="grupoProducto">
                <label class="form-label fw-semibold">Producto</label>
                <select name="id_producto" class="form-select">
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($productos as $p): ?>
                    <option value="<?= $p['id_producto'] ?>"><?= esc($p['codigo'] . ' — ' . $p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Centro de costo <span class="text-danger">*</span></label>
                <select name="id_centro_costo" class="form-select" required>
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($centros as $c): ?>
                    <option value="<?= $c['id_centro_costo'] ?>"><?= esc($c['tipo_auxiliar'] . ' ' . $c['codigo'] . ' — ' . $c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Porcentaje <span class="text-danger">*</span></label>
                <input type="number" name="porcentaje" class="form-control" min="0.01" max="100" step="0.01" required>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url('stock/apropiacion-setup') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const selTipo = document.getElementById('selTipoSetup');
const grupoCategoria = document.getElementById('grupoCategoria');
const grupoProducto  = document.getElementById('grupoProducto');

selTipo.addEventListener('change', function() {
    const esProducto = this.value === 'producto';
    grupoCategoria.classList.toggle('d-none', esProducto);
    grupoProducto.classList.toggle('d-none', !esProducto);
    grupoCategoria.querySelector('select').disabled = esProducto;
    grupoProducto.querySelector('select').disabled = !esProducto;
});
selTipo.dispatchEvent(new Event('change'));
</script>
<?= $this->endSection() ?>
