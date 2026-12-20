<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Rosters</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-calendar-range"></i></div>
        <div>
            <div class="help-item-title">Modo ciclo vs. semanal</div>
            <div class="help-item-desc">"Ciclo" es N días de trabajo + M de descanso, repitiéndose desde una fecha de inicio (ej. 14x14). "Semanal" son días fijos de la semana (ej. 5x2, de lunes a viernes).</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar-range me-2"></i>Rosters</span>
        <a href="<?= base_url('configuracion/rosters/nuevo') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Nuevo Roster
        </a>
    </div>
    <div class="card-body">
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Descripción</th>
                    <th>Modo</th>
                    <th>Detalle</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rosters as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($r['codigo']) ?></td>
                    <td><?= esc($r['descripcion'] ?? '—') ?></td>
                    <td><?= $r['modo'] === 'ciclo' ? 'Ciclo' : 'Semanal' ?></td>
                    <td>
                        <?php if ($r['modo'] === 'ciclo'): ?>
                        <?= (int) $r['dias_trabajo'] ?>x<?= (int) $r['dias_descanso'] ?>, desde <?= date('d/m/Y', strtotime($r['inicio_ciclo'])) ?>
                        <?php else: ?>
                        <?php
                            $dias = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];
                            $activos = [];
                            foreach (str_split($r['dias_semana']) as $i => $v) { if ($v === '1') $activos[] = $dias[$i]; }
                        ?>
                        <?= implode(' ', $activos) ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($r['activo']): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= base_url('configuracion/rosters/editar/'.$r['id_roster']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#"
                           class="btn btn-sm btn-outline-danger btn-eliminar"
                           data-url="<?= base_url('configuracion/rosters/eliminar/'.$r['id_roster']) ?>"
                           data-mensaje="¿Desactivar el roster <?= esc($r['codigo']) ?>?" title="Desactivar">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
