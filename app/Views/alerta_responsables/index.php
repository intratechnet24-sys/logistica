<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Responsables de Alertas</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-bell"></i></div>
        <div>
            <div class="help-item-title">¿Para qué sirve?</div>
            <div class="help-item-desc">Define quién recibe el mail diario de documentación vencida/por vencer, según el titular (Vehículo, Personal o Empresa). Si un titular no tiene responsables configurados, el aviso va a todos los administradores de la cuenta.</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Nuevo Responsable</div>
            <div class="card-body">
                <form action="<?= base_url('alerta-responsables/guardar') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Titular <span class="text-danger">*</span></label>
                        <select name="titular_tipo" class="form-select" required>
                            <option value="">-- Seleccionar --</option>
                            <?php foreach ($titulares as $val => $label): ?>
                            <option value="<?= $val ?>"><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Usuario <span class="text-danger">*</span></label>
                        <select name="id_usuario" class="form-select" required>
                            <option value="">-- Seleccionar --</option>
                            <?php foreach ($usuarios as $u): ?>
                            <option value="<?= $u['id_usuario'] ?>"><?= esc($u['nombre'] . ' ' . $u['apellido']) ?> (<?= esc($u['rol']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Solo administradores y colaboradores de la cuenta.</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus-lg me-1"></i>Agregar
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-list-ul me-2"></i>Responsables Configurados</div>
            <div class="card-body p-0">
                <?php if (empty($responsables)): ?>
                <div class="text-center text-muted py-4">
                    Sin responsables configurados — las alertas van a todos los administradores.
                </div>
                <?php else: ?>
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Titular</th>
                            <th>Usuario</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($responsables as $r): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= $titulares[$r['titular_tipo']] ?? esc($r['titular_tipo']) ?></span></td>
                            <td>
                                <span class="fw-semibold"><?= esc($r['nombre'] . ' ' . $r['apellido']) ?></span>
                                <div class="text-muted small"><?= esc($r['email']) ?></div>
                            </td>
                            <td class="text-end">
                                <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Quitar"
                                   data-url="<?= base_url('alerta-responsables/eliminar/' . $r['id']) ?>"
                                   data-mensaje="¿Quitar a <?= esc($r['nombre'] . ' ' . $r['apellido']) ?> como responsable de <?= esc($titulares[$r['titular_tipo']] ?? $r['titular_tipo']) ?>?">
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
    </div>
</div>

<?= $this->endSection() ?>
