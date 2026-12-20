<?= $this->extend('Layouts/superadmin') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-md-9 col-lg-8">

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= base_url('superadmin') ?>" class="text-muted"><i class="bi bi-arrow-left"></i></a>
    <h5 class="mb-0 fw-semibold">Prueba de alertas — <?= esc($cuenta['nombre_cuenta']) ?></h5>
</div>

<div class="alert alert-info">
    Se ejecutó <code>alertas:vencimientos</code> filtrado <strong>solo</strong> a esta cuenta.
    Si hubo coincidencias, ya se mandaron los mails reales a los administradores de
    <strong><?= esc($cuenta['nombre_cuenta']) ?></strong>. El resto de las cuentas no se tocó.
</div>

<div class="card">
    <div class="card-body p-4">
        <pre class="mb-0 small" style="white-space:pre-wrap;word-break:break-word;"><?= esc($salida !== '' ? $salida : '(sin salida — no hubo ninguna coincidencia)') ?></pre>
    </div>
</div>

<a href="<?= base_url('superadmin/probar-alertas/' . $cuenta['id_cuenta']) ?>" class="btn btn-outline-secondary btn-sm mt-3">
    <i class="bi bi-arrow-clockwise me-1"></i>Volver a correr
</a>

</div>
</div>

<?= $this->endSection() ?>
