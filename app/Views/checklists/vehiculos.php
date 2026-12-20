<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<a href="<?= base_url('checklists') ?>" class="btn btn-sm btn-outline-secondary mb-3">
    <i class="bi bi-arrow-left me-1"></i>Volver
</a>

<div class="card mb-3">
    <div class="card-header">
        <i class="bi bi-clipboard-check me-2"></i>
        <strong><?= esc($checklist['codigo']) ?></strong> — <?= esc($checklist['nombre']) ?>
    </div>
</div>

<form method="post" action="<?= base_url('checklists/guardar-vehiculos/'.$checklist['id']) ?>">
    <?= csrf_field() ?>

    <div class="card">
        <div class="card-header"><i class="bi bi-truck me-2"></i>Vehículos asignados</div>
        <?php if (empty($equipos)): ?>
        <div class="card-body text-muted text-center py-4">Sin vehículos en la cuenta.</div>
        <?php else: ?>
        <div class="card-body p-0">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px"></th>
                        <th>Código</th>
                        <th>Dominio</th>
                        <th>Descripción</th>
                        <th class="text-center">Obligatorio</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($equipos as $eq): ?>
                    <?php $asig = $asig_map[$eq['id_equipo']] ?? null; ?>
                    <tr>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input equipo-check"
                                   name="equipo_ids[]" value="<?= $eq['id_equipo'] ?>"
                                   id="eq_<?= $eq['id_equipo'] ?>"
                                   <?= $asig ? 'checked' : '' ?>
                                   data-eq="<?= $eq['id_equipo'] ?>">
                        </td>
                        <td><label for="eq_<?= $eq['id_equipo'] ?>" class="fw-semibold mb-0"><?= esc($eq['codigo']) ?></label></td>
                        <td>
                            <?php if (!empty($eq['dominio'])): ?>
                            <span class="badge bg-dark"><?= esc($eq['dominio']) ?></span>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td class="text-muted small"><?= esc($eq['descripcion'] ?? '—') ?></td>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input oblig-check"
                                   name="obligatorio[]" value="<?= $eq['id_equipo'] ?>"
                                   <?= ($asig && $asig['obligatorio']) ? 'checked' : '' ?>
                                   <?= !$asig ? 'disabled' : '' ?>>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="d-flex gap-2 justify-content-end mt-3">
        <a href="<?= base_url('checklists') ?>" class="btn btn-outline-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1"></i>Guardar asignación
        </button>
    </div>
</form>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// Habilitar/deshabilitar checkbox de obligatorio según si el equipo está seleccionado
document.querySelectorAll('.equipo-check').forEach(function(chk) {
    chk.addEventListener('change', function() {
        const eqId   = this.dataset.eq;
        const obligEl = document.querySelector('.oblig-check[value="' + eqId + '"]');
        if (obligEl) {
            obligEl.disabled = !this.checked;
            if (!this.checked) obligEl.checked = false;
        }
    });
});
</script>
<?= $this->endSection() ?>
