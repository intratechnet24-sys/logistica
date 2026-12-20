<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Novedades</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-calendar-event"></i></div>
        <div>
            <div class="help-item-title">Qué es esto</div>
            <div class="help-item-desc">Listado de novedades cargadas (licencias, vacaciones, etc.). La grilla calculada (con roster y guías) está en "Ver grilla".</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar-event me-2"></i>Novedades</span>
        <div class="d-flex gap-2">
            <a href="<?= base_url('novedades/grilla') ?>" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-grid-3x3 me-1"></i>Ver grilla
            </a>
            <?php if ($esAdmin): ?>
            <a href="<?= base_url('novedades/nuevo') ?>" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Nueva Novedad
            </a>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>Persona</th>
                    <th>Tipo</th>
                    <th>Desde</th>
                    <th>Hasta</th>
                    <th>Observaciones</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($novedades as $n): ?>
                <tr>
                    <td><?= esc($n['apellido'] . ', ' . $n['nombre']) ?></td>
                    <td><span class="badge" style="background:<?= esc($n['color']) ?>;color:#000"><?= esc($n['tipo_codigo']) ?></span> <?= esc($n['tipo_descripcion']) ?></td>
                    <td><?= date('d/m/Y', strtotime($n['fecha_desde'])) ?></td>
                    <td><?= date('d/m/Y', strtotime($n['fecha_hasta'])) ?></td>
                    <td><?= esc(mb_strimwidth($n['observaciones'] ?? '', 0, 60, '…')) ?></td>
                    <td>
                        <a href="<?= base_url('novedades/ver/'.$n['id_novedad']) ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
