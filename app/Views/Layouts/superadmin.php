<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titulo ?? 'Superadmin') ?> | Logística</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary: #1a1a1a; --accent: #f05010; --accent-hover: #d4440d; }
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .navbar-superadmin { background: var(--primary); }
        .navbar-superadmin .navbar-brand { color: #fff; font-weight: 700; }
        .navbar-superadmin .navbar-brand small { color: rgba(255,255,255,0.5); font-size: 0.7rem; display: block; }
        .navbar-superadmin .logout { color: rgba(255,255,255,0.7); text-decoration: none; font-size: inherit; }
        .navbar-superadmin .logout:hover { color: #fff; }
        .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-hover); border-color: var(--accent-hover); color: #fff; }
        a { color: var(--accent); }
        /* Evita que el scroll horizontal del listado recorte el menú desplegable de Acciones */
        .table-responsive { overflow-x: auto; overflow-y: visible; }
    </style>
</head>
<body>
    <nav class="navbar navbar-superadmin px-4 py-3 mb-4">
        <span class="navbar-brand mb-0">
            Logística
            <small>Panel Superadmin</small>
        </span>
        <form action="<?= base_url('auth/logout') ?>" method="post" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="logout border-0 bg-transparent p-0">
                <i class="bi bi-box-arrow-right me-1"></i>Salir
            </button>
        </form>
    </nav>

    <div class="container">
        <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success"><i class="bi bi-check-circle me-2"></i><?= session()->getFlashdata('success') ?></div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><?= session()->getFlashdata('error') ?></div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
