<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header"><i class="bi bi-box-seam me-2"></i><?= esc($titulo) ?></div>
    <div class="card-body">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <?php
            $action = $producto
                ? base_url('stock/productos/actualizar/'.$producto['id_producto'])
                : base_url('stock/productos/guardar');
        ?>

        <form action="<?= $action ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Código <span class="text-danger">*</span></label>
                    <input type="text" name="codigo" class="form-control"
                           value="<?= esc($producto['codigo'] ?? old('codigo')) ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Código de barras</label>
                    <input type="text" name="codigo_barras" class="form-control"
                           value="<?= esc($producto['codigo_barras'] ?? old('codigo_barras')) ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Unidad de medida</label>
                    <select name="unidad_medida" class="form-select">
                        <?php $unidadActual = $producto['unidad_medida'] ?? 'unidad'; ?>
                        <?php foreach (['unidad', 'litro', 'kg', 'metro', 'caja', 'par'] as $u): ?>
                        <option value="<?= $u ?>" <?= $unidadActual === $u ? 'selected' : '' ?>><?= ucfirst($u) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                <input type="text" name="nombre" class="form-control"
                       value="<?= esc($producto['nombre'] ?? old('nombre')) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="2"><?= esc($producto['descripcion'] ?? old('descripcion')) ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Categoría</label>
                    <select name="id_categoria" class="form-select">
                        <option value="">-- Sin categoría --</option>
                        <?php foreach ($categorias as $c): ?>
                        <option value="<?= $c['id_categoria'] ?>" <?= (($producto['id_categoria'] ?? '') == $c['id_categoria']) ? 'selected' : '' ?>>
                            <?= esc($c['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Imagen</label>
                    <input type="file" name="imagen" class="form-control" accept="image/*">
                    <?php if (!empty($producto['imagen'])): ?>
                    <div class="form-text">Imagen actual: <?= esc($producto['imagen']) ?> (subí una nueva para reemplazarla)</div>
                    <?php endif; ?>
                </div>
            </div>

            <hr class="my-3">
            <div class="fw-semibold text-muted mb-3" style="font-size:0.78rem;text-transform:uppercase;letter-spacing:1px">Precios y stock</div>

            <div class="row">
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Precio costo</label>
                    <input type="text" name="precio_costo" class="form-control"
                           value="<?= esc($producto['precio_costo'] ?? old('precio_costo') ?? '0') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Precio venta</label>
                    <input type="text" name="precio_venta" class="form-control"
                           value="<?= esc($producto['precio_venta'] ?? old('precio_venta') ?? '0') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Stock mínimo</label>
                    <input type="text" name="stock_minimo" class="form-control"
                           value="<?= esc($producto['stock_minimo'] ?? old('stock_minimo') ?? '0') ?>">
                    <div class="form-text">Para la alerta de stock bajo.</div>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-semibold">Stock máximo</label>
                    <input type="text" name="stock_maximo" class="form-control"
                           value="<?= esc($producto['stock_maximo'] ?? old('stock_maximo') ?? '') ?>">
                </div>
            </div>

            <?php if ($producto): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Estado</label>
                <select name="estado" class="form-select">
                    <option value="1" <?= $producto['estado'] ? 'selected' : '' ?>>Activo</option>
                    <option value="0" <?= !$producto['estado'] ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url('stock/productos') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>
