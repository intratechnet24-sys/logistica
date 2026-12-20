<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-md-7 col-lg-6">

    <div class="card">
        <div class="card-header">
            <i class="bi bi-arrow-up-circle me-2"></i>Confirmación de cambio de plan
        </div>
        <div class="card-body">

            <!-- Comparativa de planes -->
            <div class="row g-3 mb-4">
                <div class="col-6">
                    <div class="border rounded p-3 text-center bg-light">
                        <div class="text-muted mb-1" style="font-size:0.75rem">PLAN ACTUAL</div>
                        <div class="fw-bold"><?= esc($cuenta['nombre_plan']) ?></div>
                        <div class="text-muted" style="font-size:0.85rem">
                            <?= $cuenta['monto'] > 0 ? '$ '.number_format($cuenta['monto'],0,',','.'). '/mes' : 'Gratis' ?>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="border rounded p-3 text-center" style="border-color:var(--accent)!important;background:#fff8f5">
                        <div class="mb-1" style="font-size:0.75rem;color:var(--accent)">NUEVO PLAN</div>
                        <div class="fw-bold"><?= esc($planNuevo['nombre']) ?></div>
                        <div class="text-muted" style="font-size:0.85rem">
                            <?= $planNuevo['monto'] > 0 ? '$ '.number_format($planNuevo['monto'],0,',','.').'/mes' : 'Gratis' ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Info de facturación -->
            <?php if ($esPago): ?>
                <?php if ($gracia): ?>
                <div class="alert alert-info">
                    <i class="bi bi-calendar-check me-2"></i>
                    <strong>Sin cargo este mes.</strong><br>
                    Como el cambio se realiza después del día 10, el primer pago vence el
                    <strong>10 de <?= $mesPago ?></strong>.<br>
                    Podés operar normalmente hasta esa fecha.
                </div>
                <?php else: ?>
                <div class="alert alert-warning">
                    <i class="bi bi-credit-card me-2"></i>
                    <strong>Se requiere pago para este mes.</strong><br>
                    El cambio es efectivo inmediatamente. Serás redirigido a MercadoPago
                    para abonar <strong>$ <?= number_format($planNuevo['monto'],0,',','.') ?></strong>
                    correspondiente a <strong><?= $mesPago ?></strong>.
                </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle me-2"></i>
                    <strong>Plan gratuito.</strong> No se requiere ningún pago. El cambio es inmediato.
                </div>
            <?php endif; ?>

            <!-- Detalles del nuevo plan -->
            <h6 class="fw-semibold mb-2">Detalles del nuevo plan</h6>
            <table class="table table-sm table-borderless">
                <tr>
                    <td class="text-muted">Vehículos</td>
                    <td><?= $planNuevo['max_equipos'] > 0 ? $planNuevo['max_equipos'] : 'Ilimitado' ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Accesorios</td>
                    <td><?= $planNuevo['max_accesorios'] > 0 ? $planNuevo['max_accesorios'] : 'Ilimitado' ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Usuarios</td>
                    <td><?= $planNuevo['max_usuarios'] > 0 ? $planNuevo['max_usuarios'] : 'Ilimitado' ?></td>
                </tr>
                <tr>
                    <td class="text-muted">Costo mensual</td>
                    <td><?= $planNuevo['monto'] > 0 ? '$ '.number_format($planNuevo['monto'],0,',','.') : 'Gratis' ?></td>
                </tr>
                <?php if ($esPago && !$gracia): ?>
                <tr>
                    <td class="text-muted">Primer pago</td>
                    <td><strong><?= $mesPago ?></strong></td>
                </tr>
                <?php elseif ($esPago && $gracia): ?>
                <tr>
                    <td class="text-muted">Primer pago</td>
                    <td><strong>10 de <?= $mesPago ?></strong></td>
                </tr>
                <?php endif; ?>
            </table>

        </div>
        <div class="card-footer d-flex justify-content-between">
            <a href="<?= base_url('cuentas') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Cancelar
            </a>
            <form method="post" action="<?= base_url('cuentas/confirmar-plan/'.$id_cuenta) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id_plan" value="<?= $planNuevo['id_plan'] ?>">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-check-lg me-1"></i>
                    <?= $esPago && !$gracia ? 'Confirmar y pagar' : 'Confirmar cambio' ?>
                </button>
            </form>
        </div>
    </div>

</div>
</div>

<?= $this->endSection() ?>
