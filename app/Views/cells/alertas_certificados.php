<?php
$total = count($vencidos) + count($proximos) + count($doc_vencidas) + count($doc_criticas)
       + count($srv_vencidos) + count($srv_alerta);
?>

<div class="dropdown me-3">
    <button class="btn btn-sm position-relative" id="btnCampanita" data-bs-toggle="dropdown" aria-expanded="false"
            style="background:none; border:none; padding:0.3rem 0.5rem;">
        <i class="bi bi-bell-fill fs-5 <?= $total > 0 ? 'text-warning' : 'text-muted' ?>"></i>
        <?php if ($total > 0): ?>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
              style="font-size:0.65rem">
            <?= $total ?>
        </span>
        <?php endif; ?>
    </button>

    <div class="dropdown-menu dropdown-menu-end shadow" style="min-width:360px; max-height:480px; overflow-y:auto;">
        <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
            <span class="fw-semibold" style="font-size:0.9rem">
                <i class="bi bi-bell me-1"></i>Alertas
            </span>
            <span class="text-muted" style="font-size:0.75rem"><?= $total ?> pendientes</span>
        </div>

        <?php if ($total === 0): ?>
            <div class="text-center text-muted py-4" style="font-size:0.85rem">
                <i class="bi bi-check-circle text-success d-block fs-4 mb-1"></i>
                Sin alertas pendientes
            </div>
        <?php endif; ?>

        <?php if (!empty($srv_vencidos)): ?>
        <div class="px-3 pt-2 pb-1" style="font-size:0.7rem;color:#b91c1c;text-transform:uppercase;letter-spacing:1px;font-weight:700">
            <i class="bi bi-tools me-1"></i>Servicios Vencidos (<?= count($srv_vencidos) ?>)
        </div>
        <?php foreach ($srv_vencidos as $sv): ?>
        <a href="<?= base_url('servicios/editar/' . $sv['id_servicio']) ?>"
           class="dropdown-item py-2 px-3 border-bottom" style="font-size:0.83rem">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <i class="bi bi-x-circle-fill text-danger me-1"></i>
                    <strong><?= esc($sv['codigo']) ?></strong>
                    <?= !empty($sv['dominio']) ? '(' . esc($sv['dominio']) . ')' : '' ?>
                    <div class="text-muted" style="font-size:0.76rem"><?= esc($sv['descripcion']) ?></div>
                </div>
                <span class="badge bg-danger ms-2 text-nowrap">Vencido</span>
            </div>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($srv_alerta)): ?>
        <div class="px-3 pt-2 pb-1" style="font-size:0.7rem;color:#b45309;text-transform:uppercase;letter-spacing:1px;font-weight:700">
            <i class="bi bi-tools me-1"></i>Servicios en Alerta (<?= count($srv_alerta) ?>)
        </div>
        <?php foreach ($srv_alerta as $sa): ?>
        <a href="<?= base_url('servicios/editar/' . $sa['id_servicio']) ?>"
           class="dropdown-item py-2 px-3 border-bottom" style="font-size:0.83rem">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                    <strong><?= esc($sa['codigo']) ?></strong>
                    <?= !empty($sa['dominio']) ? '(' . esc($sa['dominio']) . ')' : '' ?>
                    <div class="text-muted" style="font-size:0.76rem"><?= esc($sa['descripcion']) ?></div>
                </div>
                <?php
                    $r = $sa['restante'];
                    $restLabel = $r['valor'] !== null
                        ? number_format(abs($r['valor']), 0, ',', '.') . ' ' . $r['unidad']
                        : '—';
                ?>
                <span class="badge bg-warning text-dark ms-2 text-nowrap"><?= $restLabel ?></span>
            </div>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($doc_vencidas)): ?>
        <div class="px-3 pt-2 pb-1" style="font-size:0.7rem;color:#b91c1c;text-transform:uppercase;letter-spacing:1px;font-weight:700">
            <i class="bi bi-file-earmark-x me-1"></i>Doc. Vencidas (<?= count($doc_vencidas) ?>)
        </div>
        <?php foreach ($doc_vencidas as $d): ?>
        <a href="<?= base_url('documentaciones/editar/' . $d['iddocumentacion']) ?>"
           class="dropdown-item py-2 px-3 border-bottom" style="font-size:0.83rem">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <i class="bi bi-x-circle-fill text-danger me-1"></i>
                    <strong><?= esc($d['equipo_codigo']) ?></strong>
                    <?= $d['dominio'] ? '(' . esc($d['dominio']) . ')' : '' ?>
                    <div class="text-muted" style="font-size:0.76rem"><?= esc($d['tipo_descripcion']) ?></div>
                </div>
                <span class="badge bg-danger ms-2 text-nowrap"><?= date('d/m/Y', strtotime($d['fecha_vencimiento'])) ?></span>
            </div>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($doc_criticas)): ?>
        <div class="px-3 pt-2 pb-1" style="font-size:0.7rem;color:#b45309;text-transform:uppercase;letter-spacing:1px;font-weight:700">
            <i class="bi bi-file-earmark-exclamation me-1"></i>Doc. por vencer (<?= count($doc_criticas) ?>)
        </div>
        <?php foreach ($doc_criticas as $d): ?>
        <a href="<?= base_url('documentaciones/editar/' . $d['iddocumentacion']) ?>"
           class="dropdown-item py-2 px-3 border-bottom" style="font-size:0.83rem">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                    <strong><?= esc($d['equipo_codigo']) ?></strong>
                    <?= $d['dominio'] ? '(' . esc($d['dominio']) . ')' : '' ?>
                    <div class="text-muted" style="font-size:0.76rem"><?= esc($d['tipo_descripcion']) ?></div>
                </div>
                <span class="badge bg-warning text-dark ms-2 text-nowrap"><?= date('d/m/Y', strtotime($d['fecha_vencimiento'])) ?></span>
            </div>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($vencidos)): ?>
        <div class="px-3 pt-2 pb-1" style="font-size:0.7rem;color:#7c3aed;text-transform:uppercase;letter-spacing:1px;font-weight:700">
            <i class="bi bi-patch-exclamation me-1"></i>Cert. Vencidos (<?= count($vencidos) ?>)
        </div>
        <?php foreach ($vencidos as $v): ?>
        <a href="<?= base_url('certificados/editar/'.$v['id_certificado']) ?>"
           class="dropdown-item py-2 px-3 border-bottom" style="font-size:0.83rem">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <i class="bi bi-x-circle-fill text-danger me-1"></i>
                    <strong><?= esc($v['codigo']) ?></strong> — <?= esc($v['tipo_nombre'] ?? '—') ?>
                    <div class="text-muted" style="font-size:0.76rem"><?= esc($v['numero_certificado']) ?> | <?= esc($v['entidad_certificadora']) ?></div>
                </div>
                <span class="badge bg-danger ms-2 text-nowrap"><?= date('d/m/Y', strtotime($v['fecha_vencimiento'])) ?></span>
            </div>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($proximos)): ?>
        <div class="px-3 pt-2 pb-1" style="font-size:0.7rem;color:#b45309;text-transform:uppercase;letter-spacing:1px;font-weight:700">
            <i class="bi bi-patch-check me-1"></i>Cert. Por vencer 30 días (<?= count($proximos) ?>)
        </div>
        <?php foreach ($proximos as $p): ?>
        <a href="<?= base_url('certificados/editar/'.$p['id_certificado']) ?>"
           class="dropdown-item py-2 px-3 border-bottom" style="font-size:0.83rem">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                    <strong><?= esc($p['codigo']) ?></strong> — <?= esc($p['tipo_nombre'] ?? '—') ?>
                    <div class="text-muted" style="font-size:0.76rem"><?= esc($p['numero_certificado']) ?> | <?= esc($p['entidad_certificadora']) ?></div>
                </div>
                <span class="badge bg-warning text-dark ms-2 text-nowrap"><?= date('d/m/Y', strtotime($p['fecha_vencimiento'])) ?></span>
            </div>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($total > 0): ?>
        <div class="px-3 py-2 border-top text-center">
            <a href="<?= base_url('servicios') ?>" class="text-decoration-none me-3" style="font-size:0.78rem">
                Ver servicios
            </a>
            <a href="<?= base_url('documentaciones') ?>" class="text-decoration-none me-3" style="font-size:0.78rem">
                Ver documentación
            </a>
            <a href="<?= base_url('certificados') ?>" class="text-decoration-none" style="font-size:0.78rem">
                Ver certificados
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>
