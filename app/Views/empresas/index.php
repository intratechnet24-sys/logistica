<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Empresas</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-building"></i></div>
        <div>
            <div class="help-item-title">¿Qué es?</div>
            <div class="help-item-desc">Las empresas de la cuenta (ej. la razón social que presta el servicio) tienen su propia documentación — contrato social, ART, habilitaciones — igual que vehículos y personal.</div>
        </div>
    </div>
</div>

<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="empGlobalSearch" class="form-control" placeholder="Buscar empresas..." autocomplete="off">
        </div>
    </div>
    <a href="<?= base_url('empresas/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nueva Empresa
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($empresas)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-building fs-1 d-block mb-2"></i>
            Sin empresas registradas.
        </div>
        <?php else: ?>
        <table class="table table-hover datatable-emp w-100 mb-0">
            <thead class="table-light">
                <tr>
                    <th>Razón Social</th>
                    <th>CUIT</th>
                    <th>Estado</th>
                    <th class="no-export text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($empresas as $e): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($e['razon_social']) ?></td>
                    <td><?= esc($e['cuit']) ?></td>
                    <td>
                        <?php if ($e['activo']): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Activa</span>
                        <?php else: ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactiva</span>
                        <?php endif; ?>
                    </td>
                    <td class="no-export text-end text-nowrap">
                        <a href="<?= base_url('empresas/' . $e['id_empresa'] . '/documentos') ?>" class="btn btn-sm btn-outline-info" title="Documentos">
                            <i class="bi bi-folder2-open"></i>
                        </a>
                        <a href="<?= base_url('empresas/editar/' . $e['id_empresa']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                           data-url="<?= base_url('empresas/eliminar/' . $e['id_empresa']) ?>"
                           data-mensaje="¿Eliminar la empresa <?= esc($e['razon_social']) ?>?">
                            <i class="bi bi-trash"></i>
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
    const dtEmp = $('.datatable-emp').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 25,
        dom: 'rtip',
        order: [[0, 'asc']],
    });
    document.getElementById('empGlobalSearch')?.addEventListener('input', function() {
        dtEmp.search(this.value).draw();
    });
});
</script>
<?= $this->endSection() ?>
