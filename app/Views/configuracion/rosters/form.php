<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-6">
<div class="card">
    <div class="card-header"><i class="bi bi-calendar-range me-2"></i><?= esc($titulo) ?></div>
    <div class="card-body">

        <?php
            $action = $roster
                ? base_url('configuracion/rosters/actualizar/'.$roster['id_roster'])
                : base_url('configuracion/rosters/guardar');
            $dias = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];
            $diasSemanaActual = $roster['dias_semana'] ?? '0000000';
        ?>

        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Código <span class="text-danger">*</span></label>
                    <input type="text" name="codigo" class="form-control"
                           placeholder="Ej: 14x14 A"
                           value="<?= esc($roster['codigo'] ?? '') ?>"
                           <?= $roster ? 'disabled' : 'required' ?>>
                    <?php if ($roster): ?><div class="form-text">No se puede editar una vez creado.</div><?php endif; ?>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Modo <span class="text-danger">*</span></label>
                    <select name="modo" id="selModo" class="form-select" required>
                        <option value="ciclo" <?= ($roster['modo'] ?? '') === 'ciclo' ? 'selected' : '' ?>>Ciclo (N trabajo + M descanso)</option>
                        <option value="semanal" <?= ($roster['modo'] ?? '') === 'semanal' ? 'selected' : '' ?>>Semanal (días fijos)</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Descripción</label>
                <input type="text" name="descripcion" class="form-control" value="<?= esc($roster['descripcion'] ?? '') ?>">
            </div>

            <div id="grupoCiclo" class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Días de trabajo</label>
                    <input type="number" name="dias_trabajo" class="form-control" min="1" value="<?= esc($roster['dias_trabajo'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Días de descanso</label>
                    <input type="number" name="dias_descanso" class="form-control" min="0" value="<?= esc($roster['dias_descanso'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Inicio de ciclo</label>
                    <input type="date" name="inicio_ciclo" class="form-control" value="<?= esc($roster['inicio_ciclo'] ?? '') ?>">
                    <div class="form-text">Primer día de trabajo del ciclo.</div>
                </div>
            </div>

            <div id="grupoSemanal" class="mb-3 d-none">
                <label class="form-label fw-semibold">Días de trabajo en la semana</label>
                <div class="d-flex gap-3">
                    <?php foreach ($dias as $i => $d): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="dias_semana_check[]" value="<?= $i ?>" id="dia<?= $i ?>"
                               <?= $diasSemanaActual[$i] === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="dia<?= $i ?>"><?= $d ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="dias_semana" id="diasSemanaHidden" value="<?= esc($diasSemanaActual) ?>">
            </div>

            <?php if ($roster): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Estado</label>
                <select name="activo" class="form-select">
                    <option value="1" <?= $roster['activo'] ? 'selected' : '' ?>>Activo</option>
                    <option value="0" <?= !$roster['activo'] ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url('configuracion/rosters') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const selModo = document.getElementById('selModo');
const grupoCiclo = document.getElementById('grupoCiclo');
const grupoSemanal = document.getElementById('grupoSemanal');

function actualizarModo() {
    const esSemanal = selModo.value === 'semanal';
    grupoCiclo.classList.toggle('d-none', esSemanal);
    grupoSemanal.classList.toggle('d-none', !esSemanal);
}
selModo.addEventListener('change', actualizarModo);
actualizarModo();

const checks = document.querySelectorAll('input[name="dias_semana_check[]"]');
const hidden = document.getElementById('diasSemanaHidden');
function actualizarDiasSemana() {
    let mask = ['0','0','0','0','0','0','0'];
    checks.forEach(c => { if (c.checked) mask[parseInt(c.value, 10)] = '1'; });
    hidden.value = mask.join('');
}
checks.forEach(c => c.addEventListener('change', actualizarDiasSemana));

document.querySelector('form').addEventListener('submit', function() {
    if (selModo.value === 'semanal') actualizarDiasSemana();
});
</script>
<?= $this->endSection() ?>
