<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Checklists</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Crear un checklist</div>
            <div class="help-item-desc">Un checklist es un formulario de control (por ejemplo, revisión diaria de un vehículo) con los parámetros que definas: respuesta corta, opción múltiple, escala, fecha, kilometraje, etc.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-truck"></i></div>
        <div>
            <div class="help-item-title">Asignar vehículos</div>
            <div class="help-item-desc">Con el botón "Vehículos" elegís a qué vehículos aplica el checklist, y si es obligatorio completarlo antes de iniciar un circuito.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-list-check"></i></div>
        <div>
            <div class="help-item-title">Respuestas</div>
            <div class="help-item-desc">Muestra el historial de checklists completados por los conductores, con sus respuestas, fotos y observaciones.</div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div></div>
    <?php if (session('rol_activo') !== 'conductor'): ?>
    <a href="<?= base_url('checklists/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Checklist
    </a>
    <?php endif; ?>
</div>

<?php if (empty($checklists)): ?>
<div class="card">
    <div class="card-body text-center py-5 text-muted">
        <i class="bi bi-clipboard-x" style="font-size:2.5rem;opacity:.3"></i>
        <p class="mt-3 mb-0">No hay checklists creados todavía.</p>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 datatable">
                <thead class="table-light">
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th class="text-center">Parámetros</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($checklists as $cl): ?>
                    <tr>
                        <td class="fw-semibold"><?= esc($cl['codigo']) ?></td>
                        <td>
                            <?= esc($cl['nombre']) ?>
                            <?php if ($cl['descripcion']): ?>
                            <div class="text-muted small"><?= esc(mb_substr($cl['descripcion'], 0, 60)) ?><?= mb_strlen($cl['descripcion']) > 60 ? '…' : '' ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-secondary"><?= $cl['total_parametros'] ?></span>
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1 flex-wrap">
                                <a href="<?= base_url('checklists/respuestas/'.$cl['id']) ?>"
                                   class="btn btn-sm btn-outline-info" title="Ver respuestas">
                                    <i class="bi bi-list-check me-1"></i>Respuestas
                                </a>
                                <a href="<?= base_url('checklists/vehiculos/'.$cl['id']) ?>"
                                   class="btn btn-sm btn-outline-secondary" title="Asignar vehículos">
                                    <i class="bi bi-truck me-1"></i>Vehículos
                                </a>
                                <a href="<?= base_url('checklists/editar/'.$cl['id']) ?>"
                                   class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="#"
                                   class="btn btn-sm btn-outline-danger btn-eliminar"
                                   data-url="<?= base_url('checklists/eliminar/'.$cl['id']) ?>"
                                   data-mensaje="¿Eliminar este checklist y todas sus respuestas? Esta acción no se puede deshacer.">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
