<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titulo ?? 'Sistema') ?> | Logística</title>
    <link rel="manifest" href="<?= base_url('manifest.json') ?>">
    <meta name="theme-color" content="#f05010">
    <meta name="vapid-key" content="<?= esc(env('webpush.vapidPublicKey', ''), 'attr') ?>">
    <meta name="csrf-hash" content="<?= csrf_hash() ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 240px;
            --primary: #1a1a1a;
            --accent: #f05010;
            --accent-hover: #d4440d;
        }
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }

        /* ── Sidebar ── */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--primary);
            position: fixed;
            top: 0; left: 0;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        .sidebar-cuenta {
            padding: 0.55rem 1.2rem;
            background: rgba(0,0,0,0.25);
            border-bottom: 1px solid rgba(255,255,255,0.1);
            color: #ffffff;
            font-weight: 600;
            font-size: 0.78rem;
            letter-spacing: 0.3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sidebar-brand {
            padding: 1.5rem 1.2rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .sidebar-brand h5 {
            color: #ffffff;
            font-weight: 700;
            margin: 0;
            font-size: 1rem;
            letter-spacing: 0.5px;
        }
        .sidebar-brand small { color: rgba(255,255,255,0.5); font-size: 0.72rem; }
        .sidebar-close {
            display: none;
            background: none;
            border: none;
            color: rgba(255,255,255,0.6);
            font-size: 1.3rem;
            cursor: pointer;
            padding: 0;
        }
        .sidebar-nav { padding: 1rem 0; flex: 1; overflow-y: auto; }
        .nav-section {
            padding: 0.4rem 1.2rem;
            font-size: 0.68rem;
            color: rgba(255,255,255,0.35);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-top: 0.5rem;
        }
        .sidebar-nav .nav-link {
            color: rgba(255,255,255,0.75);
            padding: 0.65rem 1.2rem;
            font-size: 0.88rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }
        .sidebar-nav .nav-link:hover,
        .sidebar-nav .nav-link.active {
            color: #fff;
            background: rgba(255,255,255,0.08);
            border-left-color: var(--accent);
        }
        .sidebar-nav .nav-link i { font-size: 1rem; width: 20px; text-align: center; }
        .sidebar-footer {
            padding: 0.75rem 1.2rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            font-size: 0.72rem;
            color: rgba(255,255,255,0.4);
        }

        /* ── Overlay móvil ── */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1039;
        }
        .sidebar-overlay.show { display: block; }

        /* ── Contenido principal ── */
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }
        .topbar {
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.65rem 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1045;
        }
        .topbar h4 { margin: 0; font-size: 1rem; font-weight: 600; color: #1e293b; }
        .btn-hamburger {
            display: none;
            background: none;
            border: none;
            font-size: 1.4rem;
            color: var(--primary);
            cursor: pointer;
            padding: 0 0.5rem 0 0;
        }
        .content-area { padding: 1.5rem; }
        .card { border: none; border-radius: 12px; box-shadow: 0 1px 4px rgba(0,0,0,0.07); }
        .card-header {
            background: #fff;
            border-bottom: 1px solid #f1f5f9;
            border-radius: 12px 12px 0 0 !important;
            padding: 1rem 1.25rem;
            font-weight: 600;
            color: #1e293b;
        }
        .btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent-hover); border-color: var(--accent-hover); color: #fff; }
        .btn-warning { background: #f59e0b; border-color: #f59e0b; color: #fff; }
        .badge-baterias { background: #dbeafe; color: #1d4ed8; }
        .badge-cubiertas { background: #dcfce7; color: #15803d; }
        .badge-motor { background: #fef3c7; color: #b45309; }
        .badge-tren { background: #ede9fe; color: #7c3aed; }
        .badge-otros { background: #f1f5f9; color: #475569; }
        .stat-card { border-radius: 12px; padding: 1.2rem 1.5rem; color: #fff; }
        .alert { border-radius: 10px; }

        /* ── Avatar ── */
        .avatar-sm {
            width: 34px; height: 34px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e2e8f0;
        }
        .avatar-initials {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: var(--accent);
            color: #fff;
            font-size: 0.78rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #e2e8f0;
            cursor: pointer;
        }

        /* ── Botón flotante de ayuda ── */
        .help-fab {
            position: fixed;
            bottom: 1.5rem;
            right: 1.5rem;
            width: 48px; height: 48px;
            border-radius: 50%;
            background: var(--accent);
            color: #fff;
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 1050;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .help-fab:hover { transform: scale(1.1); box-shadow: 0 6px 16px rgba(0,0,0,0.25); color: #fff; }

        /* ── Items de ayuda ── */
        .help-item {
            display: flex;
            gap: 0.75rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .help-item:last-child { border-bottom: none; }
        .help-item-icon {
            width: 36px; height: 36px;
            border-radius: 8px;
            background: #e8f0fe;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .help-item-title { font-weight: 600; font-size: 0.88rem; color: #1e293b; }
        .help-item-desc { font-size: 0.8rem; color: #64748b; margin-top: 0.1rem; }

        /* ── Responsivo móvil ── */
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
                z-index: 1040;
            }
            .sidebar.open { transform: translateX(0); }
            .sidebar-close { display: block; }
            .main-content { margin-left: 0; }
            .btn-hamburger { display: block; }
            .topbar { padding: 0.65rem 1rem; }
            .content-area { padding: 1rem; }
            .topbar-date { display: none; }
            .topbar h4 { font-size: 0.92rem; }
            .user-name { display: none; }
            .help-fab { bottom: 1rem; right: 1rem; width: 42px; height: 42px; font-size: 1.2rem; }
        }
    </style>
</head>
<body>

<!-- Overlay móvil -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="sidebar" id="sidebar">
    <?php if (session('nombre_cuenta')): ?>
    <div class="sidebar-cuenta">
        <i class="bi bi-building me-1"></i><?= esc(session('nombre_cuenta')) ?>
    </div>
    <?php endif; ?>
    <div class="sidebar-brand">
        <div>
            <h5>Logística</h5>
            <small>Gestión de Vehículos</small>
        </div>
        <button class="sidebar-close" id="sidebarClose"><i class="bi bi-x-lg"></i></button>
    </div>
    <?php $modDeshabilitados = session('modulos_deshabilitados') ?? []; ?>
    <nav class="sidebar-nav">
        <?php if (session('rol_activo') === 'conductor'): ?>
        <!-- Sidebar reducido para conductores -->
        <div class="nav-section">Distribución</div>
        <?php if (!in_array('circuitos', $modDeshabilitados)): ?>
        <a href="<?= base_url('circuitos') ?>" class="nav-link <?= (strpos(current_url(), '/circuitos') !== false) ? 'active' : '' ?>">
            <i class="bi bi-map"></i> Mis Circuitos
        </a>
        <?php endif; ?>
        <?php if (!in_array('clientes', $modDeshabilitados)): ?>
        <a href="<?= base_url('clientes') ?>" class="nav-link <?= (strpos(current_url(), '/clientes') !== false) ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Clientes
        </a>
        <?php endif; ?>
        <?php if (!in_array('equipos', $modDeshabilitados)): ?>
        <a href="<?= base_url('equipos') ?>" class="nav-link <?= (current_url() == base_url('equipos') || strpos(current_url(), '/checklists/responder') !== false) ? 'active' : '' ?>">
            <i class="bi bi-truck"></i> Vehículos
        </a>
        <?php endif; ?>
        <?php else: ?>
        <?php $esAdminStock = session('rol_activo') === 'administrador'; ?>
        <div class="nav-section">Principal</div>
        <a href="<?= base_url('/') ?>" class="nav-link <?= (current_url() == base_url('/')) ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <?php if (!in_array('stock', $modDeshabilitados) && ($esAdminStock || session('es_rol_compras'))): ?>
        <a href="<?= base_url('stock/compras/aprobaciones') ?>" class="nav-link <?= (strpos(current_url(), 'stock/compras/aprobaciones') !== false) ? 'active' : '' ?>">
            <i class="bi bi-check2-circle"></i> Mis Aprobaciones
        </a>
        <?php endif; ?>

        <?php if (!in_array('contratos', $modDeshabilitados) || !in_array('ordenes_servicio', $modDeshabilitados) || !in_array('tipo_orden_servicio', $modDeshabilitados) || !in_array('plantillas_doc', $modDeshabilitados)): ?>
        <div class="nav-section">Contratos</div>
        <?php if (!in_array('contratos', $modDeshabilitados)): ?>
        <a href="<?= base_url('contratos') ?>" class="nav-link <?= (strpos(current_url(), '/contratos') !== false) ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-text"></i> Contratos
        </a>
        <?php endif; ?>
        <?php if (!in_array('ordenes_servicio', $modDeshabilitados)): ?>
        <a href="<?= base_url('ordenes-servicio') ?>" class="nav-link <?= (strpos(current_url(), '/ordenes-servicio') !== false) ? 'active' : '' ?>">
            <i class="bi bi-clipboard-check"></i> Órdenes de Servicio
        </a>
        <?php endif; ?>
        <?php if (!in_array('tipo_orden_servicio', $modDeshabilitados)): ?>
        <a href="<?= base_url('tipos-orden-servicio') ?>" class="nav-link <?= (strpos(current_url(), '/tipos-orden-servicio') !== false) ? 'active' : '' ?>">
            <i class="bi bi-list-ul"></i> Tipos de Orden de Servicio
        </a>
        <?php endif; ?>
        <?php if (!in_array('plantillas_doc', $modDeshabilitados)): ?>
        <a href="<?= base_url('plantillas-doc') ?>" class="nav-link <?= (strpos(current_url(), '/plantillas-doc') !== false) ? 'active' : '' ?>">
            <i class="bi bi-files"></i> Plantillas de Documentación
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <div class="nav-section">Vehículos</div>
        <?php if (!in_array('equipos', $modDeshabilitados)): ?>
        <a href="<?= base_url('equipos') ?>" class="nav-link <?= (strpos(current_url(), 'equipos') !== false) ? 'active' : '' ?>">
            <i class="bi bi-truck"></i> Vehículos / Equipos
        </a>
        <?php endif; ?>
        <?php if (!in_array('componentes', $modDeshabilitados)): ?>
        <a href="<?= base_url('componentes') ?>" class="nav-link <?= (strpos(current_url(), 'componentes') !== false) ? 'active' : '' ?>">
            <i class="bi bi-gear-wide-connected"></i> Accesorios / Componentes
        </a>
        <?php endif; ?>
        <?php if (!in_array('certificados', $modDeshabilitados)): ?>
        <a href="<?= base_url('certificados') ?>" class="nav-link <?= (strpos(current_url(), 'certificados') !== false) ? 'active' : '' ?>">
            <i class="bi bi-patch-check"></i> Certificados
        </a>
        <?php endif; ?>
        <?php if (!in_array('documentaciones', $modDeshabilitados)): ?>
        <a href="<?= base_url('documentaciones') ?>" class="nav-link <?= (strpos(current_url(), 'documentaciones') !== false) ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-text"></i> Documentación
        </a>
        <?php endif; ?>
        <?php if (!in_array('servicios', $modDeshabilitados)): ?>
        <a href="<?= base_url('servicios') ?>" class="nav-link <?= (strpos(current_url(), 'servicios') !== false) ? 'active' : '' ?>">
            <i class="bi bi-tools"></i> Servicios
        </a>
        <?php endif; ?>
        <?php if (!in_array('ordenes_trabajo', $modDeshabilitados)): ?>
        <a href="<?= base_url('ordenes-trabajo') ?>" class="nav-link <?= (strpos(current_url(), '/ordenes-trabajo') !== false) ? 'active' : '' ?>">
            <i class="bi bi-wrench"></i> Órdenes de Trabajo
        </a>
        <?php endif; ?>
        <?php if (!in_array('checklists', $modDeshabilitados)): ?>
        <a href="<?= base_url('checklists') ?>" class="nav-link <?= (strpos(current_url(), '/checklists') !== false) ? 'active' : '' ?>">
            <i class="bi bi-clipboard-check"></i> Alta Checklist
        </a>
        <?php endif; ?>
        <?php if (!in_array('ordenes_servicio', $modDeshabilitados)): ?>
        <a href="<?= base_url('disponibilidad') ?>" class="nav-link <?= (strpos(current_url(), '/disponibilidad') !== false) ? 'active' : '' ?>">
            <i class="bi bi-truck"></i> Disponibilidad de Vehículos
        </a>
        <?php endif; ?>

        <div class="nav-section">Distribución</div>
        <?php if (!in_array('clientes', $modDeshabilitados)): ?>
        <a href="<?= base_url('clientes') ?>" class="nav-link <?= (strpos(current_url(), '/clientes') !== false) ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Clientes
        </a>
        <?php endif; ?>
        <?php if (!in_array('zonas', $modDeshabilitados)): ?>
        <a href="<?= base_url('zonas') ?>" class="nav-link <?= (strpos(current_url(), '/zonas') !== false) ? 'active' : '' ?>">
            <i class="bi bi-geo-alt"></i> Zonas
        </a>
        <?php endif; ?>
        <?php if (!in_array('circuitos', $modDeshabilitados)): ?>
        <a href="<?= base_url('circuitos') ?>" class="nav-link <?= (strpos(current_url(), '/circuitos') !== false) ? 'active' : '' ?>">
            <i class="bi bi-map"></i> Circuitos
        </a>
        <?php endif; ?>
        <?php if (!in_array('rutas', $modDeshabilitados)): ?>
        <a href="<?= base_url('rutas') ?>" class="nav-link <?= (strpos(current_url(), '/rutas') !== false && strpos(current_url(), '/rutas/visitas') === false) ? 'active' : '' ?>">
            <i class="bi bi-signpost-2"></i> Historial de Rutas
        </a>
        <?php endif; ?>
        <?php if (!in_array('rutas_visitas', $modDeshabilitados)): ?>
        <a href="<?= base_url('rutas/visitas') ?>" class="nav-link <?= (strpos(current_url(), '/rutas/visitas') !== false) ? 'active' : '' ?>">
            <i class="bi bi-geo-alt"></i> Visitas
        </a>
        <?php endif; ?>

        <?php if (!in_array('personal', $modDeshabilitados) || !in_array('perfiles', $modDeshabilitados)): ?>
        <div class="nav-section">Personal</div>
        <?php if (!in_array('personal', $modDeshabilitados)): ?>
        <a href="<?= base_url('novedades/grilla') ?>" class="nav-link <?= (strpos(current_url(), '/novedades') !== false) ? 'active' : '' ?>">
            <i class="bi bi-calendar-event"></i> Novedades
        </a>
        <a href="<?= base_url('personal') ?>" class="nav-link <?= (strpos(current_url(), '/personal') !== false) ? 'active' : '' ?>">
            <i class="bi bi-person-badge"></i> Personal
        </a>
        <?php if ($esAdminStock): ?>
        <a href="<?= base_url('configuracion/rosters') ?>" class="nav-link <?= (strpos(current_url(), 'configuracion/rosters') !== false) ? 'active' : '' ?>">
            <i class="bi bi-calendar-range"></i> Rosters
        </a>
        <a href="<?= base_url('configuracion/tipos-novedad') ?>" class="nav-link <?= (strpos(current_url(), 'configuracion/tipos-novedad') !== false) ? 'active' : '' ?>">
            <i class="bi bi-palette"></i> Tipos de Novedad
        </a>
        <?php endif; ?>
        <?php endif; ?>
        <?php if (!in_array('perfiles', $modDeshabilitados)): ?>
        <a href="<?= base_url('perfiles') ?>" class="nav-link <?= (strpos(current_url(), '/perfiles') !== false) ? 'active' : '' ?>">
            <i class="bi bi-person-vcard"></i> Perfiles
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php if (!in_array('empresas', $modDeshabilitados)): ?>
        <div class="nav-section">Empresa</div>
        <a href="<?= base_url('empresas') ?>" class="nav-link <?= (strpos(current_url(), '/empresas') !== false) ? 'active' : '' ?>">
            <i class="bi bi-building"></i> Empresa
        </a>
        <?php endif; ?>

        <?php if (!in_array('proveedores', $modDeshabilitados) || !in_array('stock', $modDeshabilitados)): ?>
        <div class="nav-section">Compras</div>
        <?php if (!in_array('proveedores', $modDeshabilitados)): ?>
        <a href="<?= base_url('proveedores') ?>" class="nav-link <?= (strpos(current_url(), 'proveedores') !== false) ? 'active' : '' ?>">
            <i class="bi bi-building"></i> Proveedores
        </a>
        <?php endif; ?>
        <?php if (!in_array('stock', $modDeshabilitados) && $esAdminStock): ?>
        <?php if (!in_array('stock_centros_costo', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/centros-costo') ?>" class="nav-link <?= (strpos(current_url(), 'stock/centros-costo') !== false) ? 'active' : '' ?>">
            <i class="bi bi-diagram-2"></i> Centros de Costo
        </a>
        <?php endif; ?>
        <?php if (!in_array('stock_roles_compras', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/roles-compras') ?>" class="nav-link <?= (strpos(current_url(), 'stock/roles-compras') !== false) ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Roles de Compras
        </a>
        <?php endif; ?>
        <?php if (!in_array('stock_apropiacion_setup', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/apropiacion-setup') ?>" class="nav-link <?= (strpos(current_url(), 'stock/apropiacion-setup') !== false) ? 'active' : '' ?>">
            <i class="bi bi-percent"></i> Setup de Apropiación
        </a>
        <?php endif; ?>
        <?php endif; ?>
        <?php if (!in_array('stock', $modDeshabilitados) && ($esAdminStock || session('es_rol_compras'))): ?>
        <?php if (!in_array('stock_solicitudes', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/compras/solicitudes') ?>" class="nav-link <?= (strpos(current_url(), 'stock/compras/solicitudes') !== false) ? 'active' : '' ?>">
            <i class="bi bi-cart-check"></i> Solicitudes de Pedido
        </a>
        <?php endif; ?>
        <?php if (!in_array('stock_oc', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/compras/oc') ?>" class="nav-link <?= (strpos(current_url(), 'stock/compras/oc') !== false) ? 'active' : '' ?>">
            <i class="bi bi-cart-check"></i> Órdenes de Compra
        </a>
        <?php endif; ?>
        <?php endif; ?>
        <?php if (!in_array('stock', $modDeshabilitados) && $esAdminStock && !in_array('stock_reporte_apropiacion', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/compras/reporte-apropiacion') ?>" class="nav-link <?= (strpos(current_url(), 'stock/compras/reporte-apropiacion') !== false) ? 'active' : '' ?>">
            <i class="bi bi-graph-up"></i> Reporte de Apropiación
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php if (!in_array('stock', $modDeshabilitados) && ($esAdminStock || session('es_encargado_almacen'))): ?>
        <div class="nav-section">Stock</div>
        <?php if ($esAdminStock): ?>
        <?php if (!in_array('stock_productos', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/productos') ?>" class="nav-link <?= (strpos(current_url(), 'stock/productos') !== false) ? 'active' : '' ?>">
            <i class="bi bi-box-seam"></i> Productos
        </a>
        <?php endif; ?>
        <?php if (!in_array('stock_categorias', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/categorias') ?>" class="nav-link <?= (strpos(current_url(), 'stock/categorias') !== false) ? 'active' : '' ?>">
            <i class="bi bi-tags"></i> Categorías
        </a>
        <?php endif; ?>
        <?php if (!in_array('stock_almacenes', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/almacenes') ?>" class="nav-link <?= (strpos(current_url(), 'stock/almacenes') !== false) ? 'active' : '' ?>">
            <i class="bi bi-building"></i> Almacenes
        </a>
        <?php endif; ?>
        <?php endif; ?>
        <?php if (!in_array('stock_inventario', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/inventario') ?>" class="nav-link <?= (strpos(current_url(), 'stock/inventario') !== false) ? 'active' : '' ?>">
            <i class="bi bi-clipboard-data"></i> Inventario
        </a>
        <?php endif; ?>
        <?php if (!in_array('stock_entradas', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/entradas') ?>" class="nav-link <?= (strpos(current_url(), 'stock/entradas') !== false) ? 'active' : '' ?>">
            <i class="bi bi-box-arrow-in-down"></i> Entradas
        </a>
        <?php endif; ?>
        <?php if (!in_array('stock_salidas', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/salidas') ?>" class="nav-link <?= (strpos(current_url(), 'stock/salidas') !== false) ? 'active' : '' ?>">
            <i class="bi bi-box-arrow-up"></i> Salidas
        </a>
        <?php endif; ?>
        <?php if ($esAdminStock && !in_array('stock_transferencias', $modDeshabilitados)): ?>
        <a href="<?= base_url('stock/transferencias') ?>" class="nav-link <?= (strpos(current_url(), 'stock/transferencias') !== false) ? 'active' : '' ?>">
            <i class="bi bi-arrow-left-right"></i> Transferencias
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <div class="nav-section">Sistema</div>
        <a href="<?= base_url('cuentas') ?>" class="nav-link <?= (strpos(current_url(), '/cuentas') !== false) ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Usuarios
        </a>
        <?php if (!in_array('alerta_responsables', $modDeshabilitados)): ?>
        <a href="<?= base_url('alerta-responsables') ?>" class="nav-link <?= (strpos(current_url(), '/alerta-responsables') !== false) ? 'active' : '' ?>">
            <i class="bi bi-bell"></i> Responsables de Alertas
        </a>
        <?php endif; ?>
        <?php if (!in_array('marcas', $modDeshabilitados)): ?>
        <a href="<?= base_url('marcas') ?>" class="nav-link <?= (strpos(current_url(), 'marcas') !== false) ? 'active' : '' ?>">
            <i class="bi bi-tag"></i> Marcas
        </a>
        <?php endif; ?>
        <?php if (!in_array('tipo_accesorios', $modDeshabilitados)): ?>
        <a href="<?= base_url('tipo-accesorios') ?>" class="nav-link <?= (strpos(current_url(), 'tipo-accesorios') !== false) ? 'active' : '' ?>">
            <i class="bi bi-list-ul"></i> Tipos
        </a>
        <?php endif; ?>
        <?php if (!in_array('secciones', $modDeshabilitados)): ?>
        <a href="<?= base_url('secciones') ?>" class="nav-link <?= (strpos(current_url(), 'secciones') !== false) ? 'active' : '' ?>">
            <i class="bi bi-diagram-3"></i> Secciones
        </a>
        <?php endif; ?>
        <?php if (!in_array('tipo_documentaciones', $modDeshabilitados)): ?>
        <a href="<?= base_url('tipo-documentaciones') ?>" class="nav-link <?= (strpos(current_url(), 'tipo-documentaciones') !== false) ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-ruled"></i> Tipos de Documentación
        </a>
        <?php endif; ?>
        <?php if (!in_array('ot_configuracion', $modDeshabilitados) && session('rol_activo') === 'administrador'): ?>
        <a href="<?= base_url('configuracion/taller') ?>" class="nav-link <?= (strpos(current_url(), 'configuracion/taller') !== false) ? 'active' : '' ?>">
            <i class="bi bi-wrench-adjustable"></i> Configuración de Taller
        </a>
        <?php endif; ?>
        <?php endif; // fin bloque is_conductor ?>
    </nav>
    <div class="sidebar-footer">
        <i class="bi bi-circle-fill text-success me-1" style="font-size:0.5rem"></i>
        <?= esc(session('nombre_cuenta') ?? '—') ?>
    </div>
</div>

<div class="main-content">
    <div class="topbar">
        <div class="d-flex align-items-center gap-2">
            <button class="btn-hamburger" id="sidebarToggle"><i class="bi bi-list"></i></button>
            <h4><i class="bi bi-chevron-right me-2 text-muted" style="font-size:0.8rem"></i><?= esc($titulo ?? '') ?></h4>
        </div>
        <div class="d-flex align-items-center gap-3">
            <?= view_cell('App\Cells\AlertasCertificadosCell') ?>
            <span class="text-muted topbar-date" style="font-size:0.82rem">
                <i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y') ?>
            </span>

            <!-- Perfil de usuario -->
            <div class="dropdown">
                <a href="#" class="d-flex align-items-center gap-2 text-decoration-none"
                   data-bs-toggle="dropdown" aria-expanded="false">
                    <?php
                        $foto    = session('foto');
                        $nombre  = session('nombre')  ?? '';
                        $apellido= session('apellido') ?? '';
                        $iniciales = strtoupper(substr($nombre,0,1).substr($apellido,0,1));
                    ?>
                    <?php if ($foto): ?>
                        <?php $fotoSrc = str_starts_with($foto, 'http') ? $foto : base_url('uploads/usuarios/'.$foto); ?>
                        <img src="<?= esc($fotoSrc) ?>" class="avatar-sm" alt="Perfil">
                    <?php else: ?>
                        <div class="avatar-initials"><?= $iniciales ?: '?' ?></div>
                    <?php endif; ?>
                    <span class="text-dark fw-semibold user-name" style="font-size:0.85rem;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                        <?= esc($nombre.' '.$apellido) ?>
                    </span>
                    <i class="bi bi-chevron-down text-muted" style="font-size:0.7rem"></i>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow" style="min-width:200px">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-semibold" style="font-size:0.85rem"><?= esc($nombre.' '.$apellido) ?></div>
                        <div class="text-muted" style="font-size:0.75rem">@<?= esc(session('username') ?? '') ?></div>
                        <?php if (session('nombre_cuenta')): ?>
                        <div class="text-muted mt-1" style="font-size:0.72rem">
                            <i class="bi bi-building me-1"></i><?= esc(session('nombre_cuenta')) ?>
                            <?php if (session('rol_activo')): ?>
                            <span class="badge <?= session('rol_activo')=='administrador'?'bg-primary':'bg-secondary' ?> ms-1" style="font-size:0.6rem">
                                <?= ucfirst(session('rol_activo')) ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= base_url('perfil') ?>">
                            <i class="bi bi-person-gear me-2"></i>Mi Perfil
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= base_url('cuentas') ?>">
                            <i class="bi bi-buildings me-2"></i>Mis Cuentas
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="<?= base_url('auth/logout') ?>" method="post" class="m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-right me-2"></i>Cerrar Sesión
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    <div class="content-area">

        <?php if (session()->getFlashdata('pago_warning')): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= session()->getFlashdata('pago_warning') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i><?= session()->getFlashdata('success') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?= session()->getFlashdata('error') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('warning')): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= session()->getFlashdata('warning') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </div>
</div>

<!-- Botón flotante de ayuda (oculto para conductores) -->
<?php if (session('rol_activo') !== 'conductor'): ?>
<button class="help-fab" data-bs-toggle="modal" data-bs-target="#modalAyuda" title="Ayuda">
    <i class="bi bi-question-lg"></i>
</button>
<?php endif; ?>

<!-- Modal de ayuda -->
<div class="modal fade" id="modalAyuda" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header" style="background:var(--primary);color:#fff">
                <h5 class="modal-title">
                    <i class="bi bi-question-circle me-2"></i>
                    <span id="helpModalTitle">Ayuda</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="helpModalBody">
                <p class="text-muted text-center py-3">No hay ayuda disponible para esta pantalla.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de confirmación de eliminación (reemplaza confirm() nativo en los botones "Eliminar") -->
<div class="modal fade" id="modalConfirmarEliminar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title"><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Confirmar eliminación</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="confirmarEliminarMensaje" class="mb-0">¿Confirmás que querés eliminar este registro? Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <form id="formConfirmarEliminar" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash me-1"></i>Eliminar</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
    $(document).ready(function() {
        if ($('.datatable').length) {
            $('.datatable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
                },
                pageLength: 10,
                responsive: true
            });
        }

        // Sidebar móvil
        const sidebar        = document.getElementById('sidebar');
        const overlay        = document.getElementById('sidebarOverlay');
        const toggleBtn      = document.getElementById('sidebarToggle');
        const closeBtn       = document.getElementById('sidebarClose');
        function openSidebar()  { sidebar.classList.add('open'); overlay.classList.add('show'); }
        function closeSidebar() { sidebar.classList.remove('open'); overlay.classList.remove('show'); }
        toggleBtn.addEventListener('click', openSidebar);
        closeBtn.addEventListener('click', closeSidebar);
        overlay.addEventListener('click', closeSidebar);
        // Cerrar sidebar al navegar (móvil)
        document.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
            link.addEventListener('click', () => { if (window.innerWidth < 992) closeSidebar(); });
        });

        // Mantener la posición de scroll del menú lateral entre navegaciones
        // (cada click recarga la página entera, así que sin esto el menú
        // vuelve siempre al principio y hay que desplazarse de nuevo).
        const sidebarNav = document.querySelector('.sidebar-nav');
        if (sidebarNav) {
            const scrollGuardado = sessionStorage.getItem('sidebarNavScroll');
            if (scrollGuardado !== null) sidebarNav.scrollTop = parseInt(scrollGuardado, 10);
            sidebarNav.querySelectorAll('.nav-link').forEach(link => {
                link.addEventListener('click', () => {
                    sessionStorage.setItem('sidebarNavScroll', sidebarNav.scrollTop);
                });
            });
        }

        // Inicializar tooltips globalmente
        const tooltipEls = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        tooltipEls.forEach(el => new bootstrap.Tooltip(el, { trigger: 'hover' }));

        // Cargar contenido de ayuda de la página actual en el modal
        document.getElementById('modalAyuda').addEventListener('show.bs.modal', function() {
            const helpContent = document.getElementById('pageHelpContent');
            const helpTitle   = document.getElementById('pageHelpTitle');
            if (helpContent) {
                document.getElementById('helpModalBody').innerHTML  = helpContent.innerHTML;
                document.getElementById('helpModalTitle').textContent = helpTitle ? helpTitle.textContent : 'Ayuda';
            }
        });

        // Confirmación de eliminación (botones .btn-eliminar con data-url/data-mensaje)
        document.querySelectorAll('.btn-eliminar').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('confirmarEliminarMensaje').textContent =
                    btn.dataset.mensaje || '¿Confirmás que querés eliminar este registro? Esta acción no se puede deshacer.';
                document.getElementById('formConfirmarEliminar').action = btn.dataset.url;
                new bootstrap.Modal(document.getElementById('modalConfirmarEliminar')).show();
            });
        });
    });
</script>
<?= $this->renderSection('scripts') ?>
<script>
var baseUrlPush = '<?= rtrim(base_url(), '/') ?>/';
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('<?= base_url('sw.js') ?>');
}
</script>
<script src="<?= base_url('js/push-notifications.js') ?>"></script>
</body>
</html>
