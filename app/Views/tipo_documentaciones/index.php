<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Tipos de Documentación</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Agregar tipo</div>
            <div class="help-item-desc">Cada tipo pertenece a un titular (Vehículo, Personal o Empresa), define si vence y cada cuántos días avisar antes del vencimiento. Se puede agregar "datos extra" (ej: aseguradora, número de póliza) que se piden al cargar el documento.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-globe"></i></div>
        <div>
            <div class="help-item-title">Tipos "Base"</div>
            <div class="help-item-desc">Los tipos con badge "Base" son compartidos por todas las cuentas y no se pueden editar ni eliminar desde acá — son el punto de partida. Los propios de tu cuenta sí.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-trash"></i></div>
        <div>
            <div class="help-item-title">Eliminar</div>
            <div class="help-item-desc">Un tipo con documentos cargados no se puede eliminar, solo desactivar.</div>
        </div>
    </div>
</div>

<?php
    $labelTitular = ['vehiculo' => 'Vehículo', 'personal' => 'Personal', 'empresa' => 'Empresa', 'proveedor' => 'Proveedor'];
    $badgeTitular = ['vehiculo' => 'bg-primary', 'personal' => 'bg-info text-dark', 'empresa' => 'bg-dark', 'proveedor' => 'bg-success'];
?>

<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="tdGlobalSearch" class="form-control" placeholder="Buscar tipos..." autocomplete="off">
        </div>
    </div>
    <select id="tdFTitular" class="form-select form-select-sm" style="max-width:180px">
        <option value="">Todos los titulares</option>
        <option value="vehiculo">Vehículo</option>
        <option value="personal">Personal</option>
        <option value="empresa">Empresa</option>
        <option value="proveedor">Proveedor</option>
    </select>
    <a href="<?= base_url('tipo-documentaciones/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Tipo
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($tipos)): ?>
        <div class="text-center text-muted py-5">Sin tipos cargados.</div>
        <?php else: ?>
        <table class="table table-hover datatable-td w-100 mb-0">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Descripción</th>
                    <th>Titular</th>
                    <th>Vencimiento</th>
                    <th class="text-center">Preaviso</th>
                    <th>Origen</th>
                    <th>Estado</th>
                    <th class="no-export text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tipos as $t): ?>
                <?php $esBase = $t['id_cuenta'] === null; ?>
                <tr>
                    <td><span class="badge bg-light text-dark border"><?= esc($t['codigo']) ?></span></td>
                    <td class="fw-semibold"><?= esc($t['descripcion']) ?></td>
                    <td><span class="badge <?= $badgeTitular[$t['titular_tipo']] ?? 'bg-secondary' ?>"><?= $labelTitular[$t['titular_tipo']] ?? esc($t['titular_tipo']) ?></span></td>
                    <td>
                        <?php if ($t['maneja_vencimiento']): ?>
                            Sí<?= $t['vigencia_meses'] ? ' (' . (int)$t['vigencia_meses'] . ' meses)' : '' ?>
                        <?php else: ?>
                            <span class="text-muted">No</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center"><?= (int) $t['dias_preaviso'] ?> días</td>
                    <td>
                        <?php if ($esBase): ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Base</span>
                        <?php else: ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Propio</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($t['activo']): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td class="no-export text-end text-nowrap">
                        <?php if (!$esBase): ?>
                        <a href="<?= base_url('tipo-documentaciones/editar/' . $t['idtipodocumentacion']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                           data-url="<?= base_url('tipo-documentaciones/eliminar/' . $t['idtipodocumentacion']) ?>"
                           data-mensaje="¿Eliminar el tipo <?= esc($t['descripcion']) ?>?">
                            <i class="bi bi-trash"></i>
                        </a>
                        <?php else: ?>
                        <span class="text-muted small">—</span>
                        <?php endif; ?>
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
function tdStrip(s) { return s.replace(/<[^>]*>/g, '').trim().toLowerCase(); }

$.fn.dataTable.ext.search.push(function(settings, data) {
    if (!$(settings.nTable).hasClass('datatable-td')) return true;
    const titular = (document.getElementById('tdFTitular')?.value || '').toLowerCase();
    if (titular) {
        const label = { vehiculo: 'vehículo', personal: 'personal', empresa: 'empresa', proveedor: 'proveedor' }[titular] || titular;
        if (!tdStrip(data[2]).includes(label)) return false;
    }
    return true;
});

$(document).ready(function() {
    const dtTd = $('.datatable-td').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 25,
        dom: 'rtip',
        order: [[2, 'asc'], [1, 'asc']],
        columnDefs: [{ orderable: false, targets: -1 }],
    });
    document.getElementById('tdGlobalSearch')?.addEventListener('input', function() {
        dtTd.search(this.value).draw();
    });
    document.getElementById('tdFTitular')?.addEventListener('change', function() {
        dtTd.draw();
    });
});
</script>
<?= $this->endSection() ?>
