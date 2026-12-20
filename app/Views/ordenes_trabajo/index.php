<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $badgeEstado = ['abierta' => 'bg-secondary', 'en_ejecucion' => 'bg-primary', 'cerrada' => 'bg-success', 'anulada' => 'bg-danger'];
    $labelEstado = ['abierta' => 'Abierta', 'en_ejecucion' => 'En ejecución', 'cerrada' => 'Cerrada', 'anulada' => 'Anulada'];
?>

<div id="pageHelpTitle" class="d-none">Órdenes de Trabajo</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-wrench"></i></div>
        <div>
            <div class="help-item-title">¿Qué es una OT?</div>
            <div class="help-item-desc">Un trabajo de mantenimiento sobre un vehículo: preventivo (resuelve uno o más Servicios vencidos), correctivo, reparación u otro. Agrupa tareas por sector, horas de mano de obra, repuestos y terceros.</div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0"><i class="bi bi-wrench me-2"></i><?= esc($titulo) ?></h5>
    <a href="<?= base_url('ordenes-trabajo/nueva') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nueva OT
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($ordenes)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-wrench fs-1 d-block mb-2"></i>
            Sin órdenes de trabajo registradas.
        </div>
        <?php else: ?>
        <table id="tablaOt" class="table table-hover mb-0 w-100">
            <thead class="table-light">
                <tr>
                    <th>N°</th>
                    <th>Vehículo</th>
                    <th>Tipo</th>
                    <th>Centro de costo</th>
                    <th>Ingreso</th>
                    <th>Estado</th>
                    <th class="no-export text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ordenes as $o): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($o['numero']) ?></td>
                    <td><?= esc($o['equipo_codigo']) ?> — <?= esc($o['equipo_dominio']) ?></td>
                    <td><?= esc($o['tipo_nombre']) ?></td>
                    <td><?= esc($o['centro_costo_nombre']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($o['fecha_ingreso'])) ?></td>
                    <td><span class="badge <?= $badgeEstado[$o['estado']] ?>"><?= $labelEstado[$o['estado']] ?></span></td>
                    <td class="no-export text-end">
                        <a href="<?= base_url('ordenes-trabajo/' . $o['id_ot']) ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    $('#tablaOt').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
        columnDefs: [{ orderable: false, targets: -1 }],
        order: [[0, 'desc']],
        pageLength: 25,
    });
});
</script>
<?= $this->endSection() ?>
