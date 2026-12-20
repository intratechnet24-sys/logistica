<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-7">

<?php if (isset($validation)): ?>
<div class="alert alert-danger"><?= $validation->listErrors() ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <i class="bi bi-file-earmark-text me-2"></i><?= esc($titulo) ?>
    </div>
    <div class="card-body">
        <form action="<?= $doc
            ? base_url('documentaciones/actualizar/' . $doc['iddocumentacion'])
            : base_url('documentaciones/guardar') ?>" method="post">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Equipo <span class="text-danger">*</span></label>
                <select name="id_equipo" class="form-select" required>
                    <option value="">— Seleccioná un equipo —</option>
                    <?php foreach ($equipos as $eq): ?>
                    <option value="<?= $eq['id_equipo'] ?>"
                        <?= ($doc['id_equipo'] ?? $id_equipo) == $eq['id_equipo'] ? 'selected' : '' ?>>
                        <?= esc($eq['codigo']) ?> — <?= esc($eq['descripcion']) ?>
                        <?= $eq['dominio'] ? '(' . esc($eq['dominio']) . ')' : '' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Tipo de documentación <span class="text-danger">*</span></label>
                <select name="idtipodocumentacion" class="form-select" required>
                    <option value="">— Seleccioná un tipo —</option>
                    <?php foreach ($tipos as $t): ?>
                    <option value="<?= $t['idtipodocumentacion'] ?>"
                        <?= ($doc['idtipodocumentacion'] ?? '') == $t['idtipodocumentacion'] ? 'selected' : '' ?>>
                        [<?= esc($t['codigo']) ?>] <?= esc($t['descripcion']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">
                    <a href="<?= base_url('tipo-documentaciones') ?>" target="_blank">
                        <i class="bi bi-plus-circle me-1"></i>Administrar tipos
                    </a>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Fecha de emisión <span class="text-danger">*</span></label>
                    <input type="date" name="fecha" class="form-control"
                           value="<?= esc($doc['fecha'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Fecha de vencimiento</label>
                    <input type="date" name="fecha_vencimiento" class="form-control"
                           value="<?= esc($doc['fecha_vencimiento'] ?? '') ?>">
                    <div class="form-text">Dejá vacío si no vence.</div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="3"
                          placeholder="Observaciones, número de expediente, etc."><?= esc($doc['descripcion'] ?? '') ?></textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Guardar
                </button>
                <a href="<?= base_url('documentaciones') ?>" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>

</div>
</div>

<?= $this->endSection() ?>
