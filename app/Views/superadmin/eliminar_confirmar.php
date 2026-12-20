<?= $this->extend('Layouts/superadmin') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-md-8 col-lg-6">

<div class="d-flex align-items-center gap-2 mb-3">
    <a href="<?= base_url('superadmin') ?>" class="text-muted"><i class="bi bi-arrow-left"></i></a>
    <h5 class="mb-0 fw-semibold">Eliminar cuenta</h5>
</div>

<div class="card border-danger">
    <div class="card-body p-4">

        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Esta acción es <strong>irreversible</strong>.
        </div>

        <p>
            Vas a eliminar definitivamente la cuenta <strong><?= esc($cuenta['nombre_cuenta']) ?></strong>
            (<?= (int) $total_usuarios ?> usuario<?= $total_usuarios === 1 ? '' : 's' ?>).
        </p>

        <p class="mb-1">Se eliminarán permanentemente:</p>
        <ul class="small text-muted">
            <li>Zonas, clientes, circuitos y checklists de esta cuenta</li>
            <li>Los usuarios quedan sin acceso a esta cuenta (no se borran sus cuentas de usuario si pertenecen a otra)</li>
        </ul>

        <p class="mb-1">NO se eliminan, pero quedan sin cuenta asociada:</p>
        <ul class="small text-muted">
            <li>Vehículos / Equipos, Accesorios, Documentación y Servicios</li>
        </ul>

        <form action="<?= base_url('superadmin/eliminar/' . $cuenta['id_cuenta']) ?>" method="post" id="formEliminar">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Escribí <code><?= esc($cuenta['nombre_cuenta']) ?></code> para confirmar
                </label>
                <input type="text" id="confirmarNombre" name="confirmar_nombre" class="form-control" autocomplete="off">
            </div>

            <div class="d-grid">
                <button type="submit" id="btnEliminar" class="btn btn-danger" disabled>
                    <i class="bi bi-trash3 me-2"></i>Eliminar definitivamente
                </button>
            </div>
        </form>

    </div>
</div>

</div>
</div>

<script>
(function() {
    var nombreEsperado = <?= json_encode($cuenta['nombre_cuenta']) ?>;
    var input = document.getElementById('confirmarNombre');
    var btn   = document.getElementById('btnEliminar');
    input.addEventListener('input', function() {
        btn.disabled = (input.value !== nombreEsperado);
    });
})();
</script>

<?= $this->endSection() ?>
