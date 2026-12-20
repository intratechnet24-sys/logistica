<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Tipos de Novedad</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-palette"></i></div>
        <div>
            <div class="help-item-title">Letra, color y uso</div>
            <div class="help-item-desc">Los tipos "En turno", "En descanso" y los de guía los pone el sistema automáticamente — acá solo se pueden editar su letra y color. Los tipos para carga manual (licencias, vacaciones, etc.) se crean y editan libremente.</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-palette me-2"></i>Tipos de Novedad</span>
        <a href="<?= base_url('configuracion/tipos-novedad/nuevo') ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Nuevo Tipo
        </a>
    </div>
    <div class="card-body">
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Descripción</th>
                    <th>Letra</th>
                    <th>Color</th>
                    <th>Uso</th>
                    <th>Flags</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tipos as $t): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($t['codigo']) ?></td>
                    <td><?= esc($t['descripcion']) ?></td>
                    <td><?= esc($t['letra'] ?? '—') ?></td>
                    <td><span class="d-inline-block rounded" style="width:1.2rem;height:1.2rem;background:<?= esc($t['color']) ?>;vertical-align:middle;border:1px solid #0002"></span> <?= esc($t['color']) ?></td>
                    <td><?= esc(ucfirst($t['uso'])) ?></td>
                    <td class="small">
                        <?php if ($t['afecta_disponibilidad']): ?><span class="badge bg-info text-dark">Afecta disp.</span><?php endif; ?>
                        <?php if ($t['informa_liquidacion']): ?><span class="badge bg-primary">Liquidación</span><?php endif; ?>
                    </td>
                    <td>
                        <?php if ($t['activo']): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= base_url('configuracion/tipos-novedad/editar/'.$t['id_tipo_novedad']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#"
                           class="btn btn-sm btn-outline-danger btn-eliminar"
                           data-url="<?= base_url('configuracion/tipos-novedad/eliminar/'.$t['id_tipo_novedad']) ?>"
                           data-mensaje="¿Eliminar el tipo <?= esc($t['descripcion']) ?>?" title="Eliminar">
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
