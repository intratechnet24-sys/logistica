<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-6">
<div class="card">
    <div class="card-header"><i class="bi bi-person me-2"></i><?= esc($titulo) ?></div>
    <div class="card-body">

        <?php if (isset($validation)): ?>
        <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
        <?php endif; ?>

        <?php
            $action = $persona
                ? base_url('personal/actualizar/' . $persona['id_personal'])
                : base_url('personal/guardar');
        ?>

        <form action="<?= $action ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="mb-3 text-center">
                <?php $fotoUrl = !empty($persona['foto']) ? base_url('uploads/personal/' . $persona['foto']) : null; ?>
                <img id="fotoPreview" src="<?= $fotoUrl ?: '#' ?>" alt="Foto"
                     class="rounded-circle <?= $fotoUrl ? '' : 'd-none' ?>"
                     style="width:110px;height:110px;object-fit:cover;border:2px solid #e9ecef">
                <div id="fotoSilueta" class="rounded-circle d-flex align-items-center justify-content-center bg-light border mx-auto <?= $fotoUrl ? 'd-none' : '' ?>"
                     style="width:110px;height:110px">
                    <i class="bi bi-person-fill text-secondary" style="font-size:3rem"></i>
                </div>
                <div class="mt-2">
                    <input type="file" name="foto" id="fotoInput" class="form-control form-control-sm mx-auto" accept=".jpg,.jpeg,.png" style="max-width:260px">
                    <div class="form-text">JPG o PNG, hasta 3 MB. Opcional.</div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Apellido <span class="text-danger">*</span></label>
                    <input type="text" name="apellido" class="form-control"
                           value="<?= esc($persona['apellido'] ?? old('apellido')) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" name="nombre" class="form-control"
                           value="<?= esc($persona['nombre'] ?? old('nombre')) ?>" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">DNI <span class="text-danger">*</span></label>
                    <input type="text" name="dni" class="form-control"
                           value="<?= esc($persona['dni'] ?? old('dni')) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">CUIL</label>
                    <input type="text" name="cuil" class="form-control" placeholder="20-12345678-9"
                           value="<?= esc($persona['cuil'] ?? old('cuil')) ?>">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Teléfono</label>
                    <input type="text" name="telefono" class="form-control"
                           value="<?= esc($persona['telefono'] ?? old('telefono')) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control"
                           value="<?= esc($persona['email'] ?? old('email')) ?>">
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">CCT</label>
                    <input type="text" name="cct" class="form-control" placeholder="Ej: AOMA, Fuera de convenio"
                           value="<?= esc($persona['cct'] ?? old('cct')) ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Cargo</label>
                    <input type="text" name="cargo" class="form-control"
                           value="<?= esc($persona['cargo'] ?? old('cargo')) ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold">Nacionalidad</label>
                    <input type="text" name="nacionalidad" class="form-control"
                           value="<?= esc($persona['nacionalidad'] ?? old('nacionalidad')) ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Roster</label>
                <select name="id_roster" class="form-select">
                    <option value="">-- Sin roster --</option>
                    <?php foreach (($rosters ?? []) as $r): ?>
                    <option value="<?= $r['id_roster'] ?>" <?= (!empty($persona['id_roster']) && (int) $persona['id_roster'] === (int) $r['id_roster']) ? 'selected' : '' ?>>
                        <?= esc($r['codigo']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Define los días de trabajo/descanso en la grilla de novedades.</div>
            </div>

            <div class="mb-3 form-check form-switch">
                <input class="form-check-input" type="checkbox" name="es_chofer" id="esChofer" value="1"
                       <?= !empty($persona['es_chofer']) ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="esChofer">
                    <i class="bi bi-truck me-1"></i>Es chofer
                </label>
                <div class="form-text">Va a estar disponible para asignarse en órdenes de servicio.</div>
            </div>

            <?php if (!empty($perfiles)): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Perfiles</label>
                <div class="d-flex flex-wrap gap-3">
                    <?php foreach ($perfiles as $pf): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="perfiles[]" value="<?= $pf['id_perfil'] ?>"
                               id="perfil<?= $pf['id_perfil'] ?>"
                               <?= in_array((int) $pf['id_perfil'], $perfilesAsignados ?? [], true) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="perfil<?= $pf['id_perfil'] ?>"><?= esc($pf['descripcion']) ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="form-text">Sirve para exigir documentación específica (ej: carga peligrosa) solo a quienes tengan ese perfil en un contrato.</div>
            </div>
            <?php endif; ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">Usuario del sistema</label>
                <select name="id_usuario" class="form-select">
                    <option value="">-- Sin usuario (no entra a la app) --</option>
                    <?php foreach ($usuarios as $u): ?>
                    <option value="<?= $u['id_usuario'] ?>"
                        <?= (!empty($persona['id_usuario']) && (int)$persona['id_usuario'] === (int)$u['id_usuario']) ? 'selected' : '' ?>>
                        <?= esc($u['nombre'] . ' ' . $u['apellido']) ?> — <?= esc($u['email']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Opcional. Vinculalo solo si esta persona tiene que iniciar sesión en la app.</div>
            </div>

            <?php if ($persona): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Estado</label>
                <select name="activo" class="form-select">
                    <option value="1" <?= $persona['activo'] ? 'selected' : '' ?>>Activo</option>
                    <option value="0" <?= !$persona['activo'] ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url('personal') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.getElementById('fotoInput')?.addEventListener('change', function() {
    const archivo  = this.files && this.files[0];
    const preview  = document.getElementById('fotoPreview');
    const silueta  = document.getElementById('fotoSilueta');
    if (!archivo) return;

    const lector = new FileReader();
    lector.onload = function(e) {
        preview.src = e.target.result;
        preview.classList.remove('d-none');
        silueta.classList.add('d-none');
    };
    lector.readAsDataURL(archivo);
});
</script>
<?= $this->endSection() ?>
