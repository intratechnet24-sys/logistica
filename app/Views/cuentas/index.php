<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<!-- Ayuda de página -->
<div id="pageHelpTitle" class="d-none">Mis Cuentas</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-buildings"></i></div>
        <div>
            <div class="help-item-title">¿Qué es una cuenta?</div>
            <div class="help-item-desc">Una cuenta representa una empresa u organización. Podés pertenecer a varias cuentas y cambiar entre ellas desde el menú de perfil.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-person-check"></i></div>
        <div>
            <div class="help-item-title">Activar una cuenta</div>
            <div class="help-item-desc">Hacé click en "Activar" para trabajar con esa cuenta. Todos los datos (vehículos, accesorios, certificados) corresponden a la cuenta activa.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-people"></i></div>
        <div>
            <div class="help-item-title">Gestionar usuarios</div>
            <div class="help-item-desc">Como administrador podés ver y gestionar los usuarios de tu cuenta desde el botón "Usuarios". Podés invitar nuevas personas por email.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-toggles"></i></div>
        <div>
            <div class="help-item-title">Módulos disponibles</div>
            <div class="help-item-desc">Qué módulos y widgets ves en el menú depende de lo que haya habilitado para tu cuenta el administrador del sistema.</div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div></div>
    <a href="<?= base_url('cuentas/nueva') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nueva Cuenta
    </a>
</div>

<div class="row g-3">
    <?php foreach ($cuentas as $cuenta): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card h-100 <?= $cuenta['id_cuenta'] == session('id_cuenta') ? 'border-primary' : '' ?>">
            <?php if ($cuenta['id_cuenta'] == session('id_cuenta')): ?>
            <div class="card-header py-2 bg-primary text-white" style="font-size:0.78rem">
                <i class="bi bi-check-circle me-1"></i>Cuenta activa
            </div>
            <?php endif; ?>
            <div class="card-body">
                <h6 class="fw-bold mb-1"><?= esc($cuenta['nombre_cuenta']) ?></h6>
                <div class="mb-2">
                    <span class="badge <?= $cuenta['rol'] == 'administrador' ? 'bg-primary' : 'bg-secondary' ?>">
                        <?= ucfirst($cuenta['rol']) ?>
                    </span>
                    <span class="badge bg-light text-dark ms-1"><?= esc($cuenta['nombre_plan']) ?></span>
                    <?php if ($cuenta['monto'] > 0): ?>
                    <span class="text-muted ms-1" style="font-size:0.78rem">
                        $<?= number_format($cuenta['monto'], 0, ',', '.') ?>/mes
                    </span>
                    <?php else: ?>
                    <span class="badge bg-success ms-1">Gratis</span>
                    <?php endif; ?>
                </div>
                <div class="text-muted" style="font-size:0.78rem">
                    <i class="bi bi-calendar3 me-1"></i>Desde <?= date('d/m/Y', strtotime($cuenta['created_at'])) ?>
                </div>
            </div>
            <div class="card-footer bg-transparent d-flex gap-2 flex-wrap">
                <?php if ($cuenta['id_cuenta'] != session('id_cuenta')): ?>
                <a href="<?= base_url('cuentas/activar/'.$cuenta['id_cuenta']) ?>"
                   class="btn btn-sm btn-outline-primary flex-grow-1">
                    <i class="bi bi-check2-circle me-1"></i>Activar
                </a>
                <?php endif; ?>
                <?php if ($cuenta['rol'] == 'administrador'): ?>
                <a href="<?= base_url('cuentas/usuarios/'.$cuenta['id_cuenta']) ?>"
                   class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-people me-1"></i>Usuarios
                </a>
                <button type="button" class="btn btn-sm btn-outline-warning"
                    data-bs-toggle="modal" data-bs-target="#modalCambiarPlan"
                    data-id="<?= $cuenta['id_cuenta'] ?>"
                    data-plan="<?= $cuenta['id_plan'] ?>"
                    data-nombre="<?= esc($cuenta['nombre_cuenta']) ?>">
                    <i class="bi bi-arrow-up-circle me-1"></i>Plan
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if (empty($cuentas)): ?>
    <div class="col-12">
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-building" style="font-size:3rem;opacity:0.3"></i>
                <p class="mt-2">No pertenecés a ninguna cuenta todavía.</p>
                <a href="<?= base_url('cuentas/nueva') ?>" class="btn btn-primary">Crear cuenta</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Cambiar Plan -->
<div class="modal fade" id="modalCambiarPlan" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" id="formCambiarPlan">
            <?= csrf_field() ?>
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-arrow-up-circle me-2"></i>Cambiar Plan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3">Cuenta: <strong id="modalNombreCuenta"></strong></p>
                    <label class="form-label fw-semibold">Seleccioná el nuevo plan</label>
                    <div class="row g-2" id="planesContainer">
                        <?php foreach ($planes as $plan): ?>
                        <div class="col-12">
                            <label class="plan-option d-flex align-items-center gap-3 p-3 border rounded cursor-pointer"
                                   style="cursor:pointer" id="plan-option-<?= $plan['id_plan'] ?>">
                                <input type="radio" name="id_plan" value="<?= $plan['id_plan'] ?>"
                                       class="form-check-input mt-0 flex-shrink-0">
                                <div class="flex-grow-1">
                                    <div class="fw-semibold"><?= esc($plan['nombre']) ?></div>
                                    <div class="text-muted" style="font-size:0.8rem">
                                        <?php if ($plan['monto'] > 0): ?>
                                            $ <?= number_format($plan['monto'], 0, ',', '.') ?>/mes
                                        <?php else: ?>
                                            <span class="text-success">Gratis</span>
                                        <?php endif; ?>
                                        &nbsp;·&nbsp;
                                        <?= $plan['max_equipos'] > 0 ? $plan['max_equipos'].' vehículos' : 'Ilimitado' ?>
                                        &nbsp;·&nbsp;
                                        <?= $plan['max_usuarios'] > 0 ? $plan['max_usuarios'].' usuarios' : 'Ilimitado' ?>
                                    </div>
                                </div>
                                <?php if ($plan['monto'] > 0): ?>
                                <span class="badge" style="background:var(--accent)">Pago</span>
                                <?php else: ?>
                                <span class="badge bg-success">Gratis</span>
                                <?php endif; ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="avisoPlanosPago" class="alert alert-info mt-3 d-none" style="font-size:0.82rem">
                        <i class="bi bi-info-circle me-1"></i>
                        Al seleccionar un plan de pago serás redirigido a MercadoPago para completar el pago mensual.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-check-lg me-1"></i>Confirmar cambio
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?= $this->section('scripts') ?>
<script>
document.getElementById('modalCambiarPlan').addEventListener('show.bs.modal', function(e) {
    const btn      = e.relatedTarget;
    const idCuenta = btn.dataset.id;
    const idPlan   = btn.dataset.plan;
    const nombre   = btn.dataset.nombre;

    document.getElementById('modalNombreCuenta').textContent = nombre;
    document.getElementById('formCambiarPlan').action = '<?= base_url('cuentas/cambiar-plan/') ?>' + idCuenta;

    // Marcar plan actual
    const radios = document.querySelectorAll('input[name="id_plan"]');
    radios.forEach(r => {
        r.checked = (r.value == idPlan);
        actualizarEstiloOption(r);
    });
    actualizarAvisoPlanes();
});

document.querySelectorAll('input[name="id_plan"]').forEach(r => {
    r.addEventListener('change', function() {
        document.querySelectorAll('input[name="id_plan"]').forEach(actualizarEstiloOption);
        actualizarAvisoPlanes();
    });
});

function actualizarEstiloOption(radio) {
    const label = radio.closest('label');
    if (radio.checked) {
        label.style.borderColor = 'var(--accent)';
        label.style.background  = '#fff8f5';
    } else {
        label.style.borderColor = '';
        label.style.background  = '';
    }
}

function actualizarAvisoPlanes() {
    const seleccionado = document.querySelector('input[name="id_plan"]:checked');
    const aviso = document.getElementById('avisoPlanosPago');
    if (!seleccionado) { aviso.classList.add('d-none'); return; }
    const label = seleccionado.closest('label');
    const esPago = label.querySelector('.badge') && label.querySelector('.badge').textContent.trim() === 'Pago';
    aviso.classList.toggle('d-none', !esPago);
}
</script>
<?= $this->endSection() ?>

<?= $this->endSection() ?>
