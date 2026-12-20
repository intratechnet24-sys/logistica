<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta de Accesorio — ACCES</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --accent: #f05010; }
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; }
        .header-bar { background: var(--accent); color: #fff; padding: 1rem 1.5rem; display: flex; align-items: center; gap: .75rem; }
        .header-bar .brand { font-size: 1.25rem; font-weight: 700; }
        .header-bar .sub { font-size: .85rem; opacity: .85; }
        .info-card { background: #fff; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,.08); overflow: hidden; max-width: 560px; margin: 2rem auto; }
        .info-card .card-title-bar { background: #1a1a1a; color: #fff; padding: .75rem 1.25rem; font-size: .9rem; font-weight: 600; display: flex; align-items: center; gap: .5rem; }
        .info-row { display: flex; border-bottom: 1px solid #f0f0f0; }
        .info-row:last-child { border-bottom: none; }
        .info-label { background: #f8f9fa; padding: .65rem 1rem; font-size: .8rem; color: #666; font-weight: 600; min-width: 140px; display: flex; align-items: center; }
        .info-value { padding: .65rem 1rem; font-size: .88rem; color: #1a1a1a; flex: 1; display: flex; align-items: center; }
        .badge-vigente   { background: #d1fae5; color: #065f46; padding: .3em .75em; border-radius: 20px; font-weight: 600; font-size: .82rem; }
        .badge-por_vencer { background: #fef3c7; color: #92400e; padding: .3em .75em; border-radius: 20px; font-weight: 600; font-size: .82rem; }
        .badge-vencido   { background: #fee2e2; color: #991b1b; padding: .3em .75em; border-radius: 20px; font-weight: 600; font-size: .82rem; }
        .footer-note { text-align: center; color: #aaa; font-size: .78rem; padding: 1rem; }
        @media (max-width: 480px) { .info-label { min-width: 110px; font-size: .75rem; } }
    </style>
</head>
<body>
<div class="header-bar">
    <i class="bi bi-truck fs-4"></i>
    <div>
        <div class="brand">ACCES</div>
        <div class="sub">Gestión de Vehículos</div>
    </div>
</div>

<div class="info-card">
    <div class="card-title-bar">
        <i class="bi bi-gear-wide-connected"></i> Información del Accesorio
    </div>

    <div class="info-row">
        <div class="info-label"><i class="bi bi-hash me-1"></i> ID</div>
        <div class="info-value"><?= esc($componente['id_componente']) ?></div>
    </div>
    <div class="info-row">
        <div class="info-label"><i class="bi bi-truck me-1"></i> Equipo</div>
        <div class="info-value">
            <div>
                <div class="fw-semibold"><?= esc($componente['eq_codigo']) ?></div>
                <div class="text-muted" style="font-size:.8rem"><?= esc($componente['eq_descripcion']) ?></div>
            </div>
        </div>
    </div>
    <div class="info-row">
        <div class="info-label"><i class="bi bi-card-text me-1"></i> Descripción</div>
        <div class="info-value"><?= esc($componente['descripcion'] ?: '—') ?></div>
    </div>
    <div class="info-row">
        <div class="info-label"><i class="bi bi-tag me-1"></i> Tipo</div>
        <div class="info-value"><?= esc($componente['tipo_nombre'] ?? '—') ?></div>
    </div>
    <div class="info-row">
        <div class="info-label"><i class="bi bi-layers me-1"></i> Sección</div>
        <div class="info-value"><?= esc($componente['seccion_nombre'] ?? '—') ?></div>
    </div>
    <div class="info-row">
        <div class="info-label"><i class="bi bi-upc-scan me-1"></i> Trazabilidad</div>
        <div class="info-value"><?= esc($componente['codigo_trazabilidad'] ?: '—') ?></div>
    </div>
    <div class="info-row">
        <div class="info-label"><i class="bi bi-geo-alt me-1"></i> Lugar</div>
        <div class="info-value"><?= esc($componente['lugar'] ?: '—') ?></div>
    </div>
    <div class="info-row">
        <div class="info-label"><i class="bi bi-calendar-plus me-1"></i> Fecha Alta</div>
        <div class="info-value"><?= !empty($componente['fecha_alta']) ? date('d/m/Y', strtotime($componente['fecha_alta'])) : '—' ?></div>
    </div>
    <div class="info-row">
        <div class="info-label"><i class="bi bi-calendar-x me-1"></i> Vencimiento</div>
        <div class="info-value"><?= !empty($componente['fecha_vencimiento']) ? date('d/m/Y', strtotime($componente['fecha_vencimiento'])) : '—' ?></div>
    </div>
    <div class="info-row">
        <div class="info-label"><i class="bi bi-circle-fill me-1"></i> Estado</div>
        <div class="info-value">
            <?php
            $estado = $componente['estado'] ?? 'vigente';
            $labels = ['vigente' => 'Vigente', 'por_vencer' => 'Por Vencer', 'vencido' => 'Vencido'];
            ?>
            <span class="badge-<?= $estado ?>"><?= $labels[$estado] ?? ucfirst($estado) ?></span>
        </div>
    </div>
</div>

<div class="footer-note">Consulta generada por ACCES · <?= date('d/m/Y H:i') ?></div>
<div style="text-align:center; padding-bottom:2rem;">
    <button onclick="window.close()" style="background:#1a1a1a; color:#fff; border:none; border-radius:8px; padding:.6rem 1.5rem; font-size:.9rem; cursor:pointer;">
        ✕ Cerrar
    </button>
</div>
</body>
</html>
