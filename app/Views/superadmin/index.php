<?= $this->extend('Layouts/superadmin') ?>
<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-semibold">Cuentas</h5>
    <a href="<?= base_url('superadmin/nueva-cuenta') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nueva cuenta
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>Cuenta</th>
                    <th>Administrador</th>
                    <th>Usuarios</th>
                    <th>Creada</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cuentas)): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Todavía no hay cuentas creadas.</td></tr>
                <?php else: ?>
                <?php foreach ($cuentas as $c): ?>
                <tr class="<?= $c['activa'] ? '' : 'opacity-50' ?>">
                    <td class="fw-semibold">
                        <?= esc($c['nombre_cuenta']) ?>
                        <?php if (!$c['activa']): ?>
                            <span class="badge bg-secondary ms-1">Inactiva</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($c['admin']): ?>
                            <?= esc($c['admin']['nombre'] . ' ' . $c['admin']['apellido']) ?>
                            <div class="text-muted small"><?= esc($c['admin']['email']) ?></div>
                        <?php else: ?>
                            <span class="text-muted">Sin administrador</span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $c['total_usuarios'] ?></td>
                    <td class="text-muted small"><?= esc($c['created_at']) ?></td>
                    <td class="text-end">
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                Acciones
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?= base_url('superadmin/editar-datos/' . $c['id_cuenta']) ?>">
                                    <i class="bi bi-pencil me-2"></i>Datos
                                </a></li>
                                <li><a class="dropdown-item" href="<?= base_url('superadmin/editar-modulos/' . $c['id_cuenta']) ?>">
                                    <i class="bi bi-toggles me-2"></i>Módulos / Widgets
                                </a></li>
                                <li><a class="dropdown-item" href="<?= base_url('superadmin/probar-alertas/' . $c['id_cuenta']) ?>">
                                    <i class="bi bi-envelope-exclamation me-2"></i>Probar alertas
                                </a></li>
                                <li><a class="dropdown-item" href="<?= base_url('superadmin/toggle-activa/' . $c['id_cuenta']) ?>">
                                    <?php if ($c['activa']): ?>
                                        <i class="bi bi-pause-circle me-2"></i>Desactivar
                                    <?php else: ?>
                                        <i class="bi bi-play-circle me-2"></i>Reactivar
                                    <?php endif; ?>
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="<?= base_url('superadmin/eliminar/' . $c['id_cuenta']) ?>">
                                    <i class="bi bi-trash3 me-2"></i>Eliminar
                                </a></li>
                            </ul>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
