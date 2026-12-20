<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Mi Perfil</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-camera"></i></div>
        <div>
            <div class="help-item-title">Foto y datos</div>
            <div class="help-item-desc">Podés cambiar tu foto, nombre, apellido y email, y actualizar tu contraseña por separado.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-bell"></i></div>
        <div>
            <div class="help-item-title">Notificaciones push</div>
            <div class="help-item-desc">Activalas para recibir un aviso en este dispositivo cuando haya vencimientos, aunque no tengas la app abierta. En iPhone solo funciona si agregaste la app a la pantalla de inicio (iOS 16.4 o más nuevo).</div>
        </div>
    </div>
</div>

<div class="row g-3">

    <!-- Foto y datos básicos -->
    <div class="col-lg-4">
        <div class="card text-center">
            <div class="card-body py-4">
                <?php if (!empty($usuario['foto'])): ?>
                    <?php $fotoSrc = str_starts_with($usuario['foto'], 'http') ? $usuario['foto'] : base_url('uploads/usuarios/'.$usuario['foto']); ?>
                    <img src="<?= esc($fotoSrc) ?>"
                         class="rounded-circle mb-3" width="100" height="100"
                         style="object-fit:cover;border:3px solid #1a3a5c">
                <?php else: ?>
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3"
                         style="width:100px;height:100px;font-size:2.5rem;font-weight:700">
                        <?= strtoupper(substr($usuario['nombre'],0,1).substr($usuario['apellido'],0,1)) ?>
                    </div>
                <?php endif; ?>
                <h5 class="fw-bold mb-0"><?= esc($usuario['nombre'].' '.$usuario['apellido']) ?></h5>
                <div class="text-muted mb-1">@<?= esc($usuario['username']) ?></div>
                <div class="text-muted" style="font-size:0.82rem"><?= esc($usuario['email']) ?></div>

                <hr>
                <form action="<?= base_url('perfil/subir-foto') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <label class="form-label fw-semibold" style="font-size:0.82rem">Cambiar foto</label>
                    <input type="file" name="foto" class="form-control form-control-sm mb-2"
                           accept="image/jpeg,image/png,image/gif,image/webp">
                    <button type="submit" class="btn btn-sm btn-outline-primary w-100">
                        <i class="bi bi-camera me-1"></i>Subir foto
                    </button>
                </form>
            </div>
        </div>

        <!-- Mi cuenta -->
        <?php if ($cuenta): ?>
        <div class="card mt-3">
            <div class="card-header">
                <i class="bi bi-building me-2"></i>Mi Cuenta
            </div>
            <div class="card-body p-0">
                <div class="d-flex align-items-center gap-2 px-3 py-2">
                    <div class="flex-grow-1">
                        <div class="fw-semibold" style="font-size:0.9rem"><?= esc($cuenta['nombre_cuenta']) ?></div>
                        <div class="text-muted" style="font-size:0.75rem">
                            <span class="badge <?= $cuenta['rol'] == 'administrador' ? 'bg-primary' : 'bg-secondary' ?>">
                                <?= ucfirst($cuenta['rol']) ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="px-3 py-2">
                    <a href="<?= base_url('cuentas/usuarios/'.$cuenta['id_cuenta']) ?>" class="btn btn-sm btn-outline-primary w-100">
                        <i class="bi bi-people me-1"></i>Gestionar usuarios
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Notificaciones push -->
        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-bell me-2"></i>Notificaciones push</div>
            <div class="card-body">
                <p class="text-muted mb-2" style="font-size:0.82rem">
                    Recibí un aviso en este dispositivo cuando haya vencimientos, aunque no tengas la app abierta.
                </p>
                <div id="pushEstado" class="mb-2" style="font-size:0.82rem"></div>
                <button id="btnPushToggle" type="button" class="btn btn-sm btn-outline-primary w-100" disabled>
                    Cargando…
                </button>
                <p class="text-muted mt-2 mb-0" style="font-size:0.72rem">
                    En iPhone solo funciona si agregaste la app a la pantalla de inicio (iOS 16.4 o más nuevo).
                </p>
            </div>
        </div>
    </div>

    <!-- Editar datos -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-gear me-2"></i>Editar Perfil</div>
            <div class="card-body">
                <?php if (isset($validation)): ?>
                <div class="alert alert-danger"><?= $validation->listErrors() ?></div>
                <?php endif; ?>

                <form action="<?= base_url('perfil/actualizar') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                            <input type="text" name="nombre" class="form-control"
                                   value="<?= esc($usuario['nombre']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Apellido <span class="text-danger">*</span></label>
                            <input type="text" name="apellido" class="form-control"
                                   value="<?= esc($usuario['apellido']) ?>" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control"
                               value="<?= esc($usuario['email']) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>Guardar cambios
                    </button>
                </form>
            </div>
        </div>

        <!-- Cambiar contraseña -->
        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-lock me-2"></i>Cambiar Contraseña</div>
            <div class="card-body">
                <form action="<?= base_url('perfil/cambiar-password') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Contraseña actual</label>
                        <input type="password" name="password_actual" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Nueva contraseña</label>
                            <input type="password" name="password_nueva" class="form-control"
                                   placeholder="Mínimo 6 caracteres" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Repetir nueva</label>
                            <input type="password" name="password_rep" class="form-control" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-warning">
                        <i class="bi bi-key me-1"></i>Cambiar contraseña
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const estadoEl   = document.getElementById('pushEstado');
    const btn        = document.getElementById('btnPushToggle');

    function pintar(estado) {
        const textos = {
            'no-soportado': ['Este navegador no soporta notificaciones push.', 'secondary'],
            'denegado':     ['Bloqueaste las notificaciones para este sitio. Habilitalas desde la configuración del navegador.', 'danger'],
            'inactivo':     ['Notificaciones desactivadas en este dispositivo.', 'muted'],
            'activo':       ['Notificaciones activadas en este dispositivo.', 'success'],
        };
        const [texto, color] = textos[estado] || textos['inactivo'];
        estadoEl.innerHTML = '<span class="text-' + color + '">' + texto + '</span>';

        if (estado === 'no-soportado' || estado === 'denegado') {
            btn.disabled = true;
            btn.textContent = 'No disponible';
            return;
        }
        btn.disabled = false;
        if (estado === 'activo') {
            btn.textContent = 'Desactivar en este dispositivo';
            btn.className = 'btn btn-sm btn-outline-danger w-100';
        } else {
            btn.textContent = 'Activar notificaciones';
            btn.className = 'btn btn-sm btn-outline-primary w-100';
        }
    }

    async function refrescar() {
        const estado = await window.AccesPush.estadoActual();
        pintar(estado);
    }

    btn.addEventListener('click', async function () {
        btn.disabled = true;
        try {
            const estado = await window.AccesPush.estadoActual();
            if (estado === 'activo') {
                await window.AccesPush.desactivar();
            } else {
                await window.AccesPush.activar();
            }
        } catch (e) {
            alert(e.message || 'No se pudo cambiar el estado de las notificaciones.');
        }
        await refrescar();
    });

    refrescar();
});
</script>
<?= $this->endSection() ?>
