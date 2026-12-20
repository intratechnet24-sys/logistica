<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($equipo['codigo']) ?> — ACCES</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --accent: #f05010; }
        body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .header-bar { background: var(--accent); color: #fff; padding: 1rem 1.5rem; display: flex; align-items: center; gap: .75rem; }
        .header-bar .brand { font-size: 1.2rem; font-weight: 700; }
        .header-bar .sub { font-size: .82rem; opacity: .85; }
        .equipo-hero { background: #1a1a1a; color: #fff; padding: 1.25rem 1.5rem; }
        .equipo-hero .codigo { font-size: 1.5rem; font-weight: 700; color: var(--accent); }
        .equipo-hero .desc { font-size: .95rem; opacity: .85; margin-top: .2rem; }
        .equipo-meta { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; margin-top: .75rem; font-size: .82rem; opacity: .75; }
        .section-card { background: #fff; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,.07); margin: 1rem; overflow: hidden; }
        .section-header { padding: .65rem 1rem; font-weight: 700; font-size: .85rem; display: flex; align-items: center; gap: .5rem; border-bottom: 2px solid #f0f0f0; }
        .section-header.accesorios { background: #eff6ff; color: #1e40af; border-color: #bfdbfe; }
        .section-header.certificados { background: #f0fdf4; color: #166534; border-color: #bbf7d0; }
        .section-header.documentacion { background: #fefce8; color: #854d0e; border-color: #fde68a; }
        .item-row { display: flex; align-items: center; padding: .6rem 1rem; border-bottom: 1px solid #f5f5f5; gap: .75rem; }
        .item-row:last-child { border-bottom: none; }
        .status-icon { font-size: 1.2rem; flex-shrink: 0; }
        .item-info { flex: 1; min-width: 0; }
        .item-name { font-size: .88rem; font-weight: 600; color: #1a1a1a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .item-sub { font-size: .76rem; color: #888; }
        .item-date { font-size: .78rem; text-align: right; flex-shrink: 0; }
        .badge-estado { font-size: .72rem; padding: .2em .6em; border-radius: 12px; font-weight: 600; }
        .badge-vigente { background: #d1fae5; color: #065f46; }
        .badge-por_vencer, .badge-critico { background: #fef3c7; color: #92400e; }
        .badge-vencido { background: #fee2e2; color: #991b1b; }
        .empty-msg { text-align: center; color: #bbb; padding: 1.5rem; font-size: .85rem; }
        .footer-note { text-align: center; color: #aaa; font-size: .75rem; padding: 1rem 1rem 2rem; }
        @media (max-width: 480px) { .equipo-hero { padding: 1rem; } .item-row { padding: .5rem .75rem; } }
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

<div class="equipo-hero">
    <div class="codigo"><i class="bi bi-truck me-2"></i><?= esc($equipo['codigo']) ?></div>
    <div class="desc"><?= esc($equipo['descripcion']) ?></div>
    <div class="equipo-meta">
        <?php if (!empty($equipo['dominio'])): ?>
            <span><i class="bi bi-credit-card me-1"></i><?= esc($equipo['dominio']) ?></span>
        <?php endif; ?>
        <?php if (!empty($equipo['marca'])): ?>
            <span><i class="bi bi-tag me-1"></i><?= esc($equipo['marca']) ?> <?= esc($equipo['modelo']) ?></span>
        <?php endif; ?>
        <span><i class="bi bi-circle-fill me-1" style="color:<?= $equipo['estado'] ? '#4ade80' : '#9ca3af' ?>; font-size:.6rem"></i><?= $equipo['estado'] ? 'Activo' : 'Inactivo' ?></span>
    </div>
</div>

<?php
// Helper para calcular estado desde fecha
function estadoDesde(?string $fecha): string {
    if (!$fecha) return 'vigente';
    $hoy  = new DateTime();
    $venc = new DateTime($fecha);
    if ($venc < $hoy) return 'vencido';
    if ((int)$hoy->diff($venc)->days <= 30) return 'por_vencer';
    return 'vigente';
}

function iconEstado(string $estado): string {
    return match($estado) {
        'vigente'   => '<i class="bi bi-check-circle-fill text-success status-icon"></i>',
        'por_vencer','critico' => '<i class="bi bi-exclamation-triangle-fill text-warning status-icon"></i>',
        'vencido'   => '<i class="bi bi-x-circle-fill text-danger status-icon"></i>',
        default     => '<i class="bi bi-dash-circle text-secondary status-icon"></i>',
    };
}

$labels = ['vigente' => 'Vigente', 'por_vencer' => 'Por Vencer', 'critico' => 'Crítico', 'vencido' => 'Vencido'];
?>

<!-- ACCESORIOS -->
<div class="section-card">
    <div class="section-header accesorios">
        <i class="bi bi-gear-wide-connected"></i> Accesorios
        <span class="ms-auto badge bg-primary bg-opacity-10 text-primary"><?= count($componentes) ?></span>
    </div>
    <?php if (empty($componentes)): ?>
        <div class="empty-msg">Sin accesorios registrados</div>
    <?php else: ?>
        <?php foreach ($componentes as $c):
            $est = $c['estado'] ?? estadoDesde($c['fecha_vencimiento'] ?? null);
        ?>
        <div class="item-row">
            <?= iconEstado($est) ?>
            <div class="item-info">
                <div class="item-name"><?= esc($c['descripcion'] ?: ($c['tipo_nombre'] ?? '—')) ?></div>
                <div class="item-sub"><?= esc($c['tipo_nombre'] ?? '—') ?> · <?= esc($c['seccion_nombre'] ?? '—') ?><?= !empty($c['codigo_trazabilidad']) ? ' · '.$c['codigo_trazabilidad'] : '' ?></div>
            </div>
            <div class="item-date">
                <?php if (!empty($c['fecha_vencimiento'])): ?>
                    <div><?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></div>
                <?php endif; ?>
                <span class="badge-estado badge-<?= $est ?>"><?= $labels[$est] ?? ucfirst($est) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- CERTIFICADOS -->
<div class="section-card">
    <div class="section-header certificados">
        <i class="bi bi-patch-check"></i> Certificados
        <span class="ms-auto badge bg-success bg-opacity-10 text-success"><?= count($certificados) ?></span>
    </div>
    <?php if (empty($certificados)): ?>
        <div class="empty-msg">Sin certificados registrados</div>
    <?php else: ?>
        <?php foreach ($certificados as $cert):
            $est = estadoDesde($cert['fecha_vencimiento'] ?? null);
        ?>
        <div class="item-row">
            <?= iconEstado($est) ?>
            <div class="item-info">
                <div class="item-name"><?= esc($cert['numero_certificado'] ?: 'Certificado') ?></div>
                <div class="item-sub"><?= esc($cert['entidad_certificadora'] ?? '') ?><?= !empty($cert['comp_desc']) ? ' · '.$cert['comp_desc'] : '' ?></div>
            </div>
            <div class="item-date">
                <?php if (!empty($cert['fecha_vencimiento'])): ?>
                    <div><?= date('d/m/Y', strtotime($cert['fecha_vencimiento'])) ?></div>
                <?php endif; ?>
                <span class="badge-estado badge-<?= $est ?>"><?= $labels[$est] ?? ucfirst($est) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- DOCUMENTACIÓN -->
<div class="section-card">
    <div class="section-header documentacion">
        <i class="bi bi-file-earmark-text"></i> Documentación
        <span class="ms-auto badge bg-warning bg-opacity-10 text-warning"><?= count($documentacion) ?></span>
    </div>
    <?php if (empty($documentacion)): ?>
        <div class="empty-msg">Sin documentación registrada</div>
    <?php else: ?>
        <?php foreach ($documentacion as $doc):
            $est = $doc['estado'] ?? estadoDesde($doc['fecha_vencimiento'] ?? null);
        ?>
        <div class="item-row">
            <?= iconEstado($est) ?>
            <div class="item-info">
                <div class="item-name"><?= esc($doc['tipo_descripcion']) ?></div>
                <div class="item-sub"><?= esc($doc['descripcion'] ?? '') ?></div>
            </div>
            <div class="item-date">
                <?php if (!empty($doc['fecha_vencimiento'])): ?>
                    <div><?= date('d/m/Y', strtotime($doc['fecha_vencimiento'])) ?></div>
                <?php endif; ?>
                <span class="badge-estado badge-<?= $est ?>"><?= $labels[$est] ?? ucfirst($est) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="footer-note">Consulta generada por ACCES · <?= date('d/m/Y H:i') ?></div>
<div style="text-align:center; padding-bottom:2rem;">
    <button onclick="window.close()" style="background:#1a1a1a; color:#fff; border:none; border-radius:8px; padding:.6rem 1.5rem; font-size:.9rem; cursor:pointer;">
        ✕ Cerrar
    </button>
</div>
</body>
</html>
