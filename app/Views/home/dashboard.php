<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<!-- Ayuda de página -->
<div id="pageHelpTitle" class="d-none">Dashboard</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-speedometer2"></i></div>
        <div>
            <div class="help-item-title">Resumen</div>
            <div class="help-item-desc">Totales simples de tu flota: vehículos activos, accesorios y certificados cargados. Cada tarjeta te lleva al listado completo.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-exclamation-triangle"></i></div>
        <div>
            <div class="help-item-title">Necesita atención</div>
            <div class="help-item-desc">Junta en un solo lugar, agrupado por vehículo, todo lo que está vencido o vence pronto: accesorios, certificados, documentación y servicios. Los vehículos con algo vencido aparecen primero. Cada ítem tiene un link directo para resolverlo.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-people"></i></div>
        <div>
            <div class="help-item-title">Gestionar usuarios</div>
            <div class="help-item-desc">Podés invitar y administrar el staff de tu cuenta desde el menú de tu perfil (arriba a la derecha).</div>
        </div>
    </div>
</div>

<?php $widgetsDeshabilitados = session('widgets_deshabilitados') ?? []; ?>

<!-- ── Resumen ── -->
<div class="text-muted text-uppercase fw-semibold mb-2" style="font-size:0.72rem;letter-spacing:1px">Resumen</div>
<div class="row g-3 mb-4">
    <?php if (!in_array('stat_equipos', $widgetsDeshabilitados)): ?>
    <div class="col-6 col-lg-4">
        <a href="<?= base_url('equipos?estado=activo') ?>" class="text-decoration-none">
        <div class="stat-card" style="background: linear-gradient(135deg,#1a3a5c,#2563eb); cursor:pointer">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div style="font-size:0.8rem;opacity:0.8">Equipos Activos</div>
                    <div style="font-size:2rem;font-weight:700"><?= $total_equipos ?></div>
                </div>
                <i class="bi bi-truck" style="font-size:2.5rem;opacity:0.3"></i>
            </div>
        </div>
        </a>
    </div>
    <?php endif; ?>
    <?php if (!in_array('stat_accesorios', $widgetsDeshabilitados)): ?>
    <div class="col-6 col-lg-4">
        <a href="<?= base_url('componentes') ?>" class="text-decoration-none">
        <div class="stat-card" style="background: linear-gradient(135deg,#15803d,#22c55e); cursor:pointer">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div style="font-size:0.8rem;opacity:0.8">Total Accesorios</div>
                    <div style="font-size:2rem;font-weight:700"><?= $total_accesorios ?></div>
                </div>
                <i class="bi bi-gear-wide-connected" style="font-size:2.5rem;opacity:0.3"></i>
            </div>
        </div>
        </a>
    </div>
    <?php endif; ?>
    <?php if (!in_array('stat_certificados', $widgetsDeshabilitados)): ?>
    <div class="col-6 col-lg-4">
        <a href="<?= base_url('certificados') ?>" class="text-decoration-none">
        <div class="stat-card" style="background: linear-gradient(135deg,#6d28d9,#a78bfa); cursor:pointer">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div style="font-size:0.8rem;opacity:0.8">Certificados</div>
                    <div style="font-size:2rem;font-weight:700"><?= $total_certificados ?></div>
                </div>
                <i class="bi bi-patch-check" style="font-size:2.5rem;opacity:0.3"></i>
            </div>
        </div>
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- ── Necesita atención ── -->
<?php if (!in_array('panel_atencion', $widgetsDeshabilitados)): ?>
<div class="d-flex align-items-center justify-content-between mb-2">
    <div class="text-muted text-uppercase fw-semibold" style="font-size:0.72rem;letter-spacing:1px">Necesita atención</div>
    <div class="d-flex gap-2">
        <?php if ($total_atencion_vencidos > 0): ?>
        <span class="badge bg-danger"><?= $total_atencion_vencidos ?> vencido<?= $total_atencion_vencidos === 1 ? '' : 's' ?></span>
        <?php endif; ?>
        <?php if ($total_atencion_proximos > 0): ?>
        <span class="badge bg-warning text-dark"><?= $total_atencion_proximos ?> por vencer</span>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-4">
    <?php if (empty($atencion)): ?>
    <div class="card-body text-center text-muted py-5">
        <i class="bi bi-check-circle text-success" style="font-size:2.5rem"></i>
        <p class="mt-2 mb-0">Todo al día — sin vencimientos pendientes.</p>
    </div>
    <?php else: ?>
    <div class="list-group list-group-flush">
        <?php foreach ($atencion as $veh): ?>
        <div class="list-group-item p-0">
            <div class="d-flex align-items-center justify-content-between px-3 py-2 flex-wrap gap-2" style="background:#f8fafc">
                <a href="<?= base_url('equipos/ver/' . $veh['id_equipo']) ?>" class="text-decoration-none fw-semibold text-dark">
                    <i class="bi bi-truck me-1 text-muted"></i><?= esc($veh['codigo']) ?><?= $veh['dominio'] ? ' · ' . esc($veh['dominio']) : '' ?>
                </a>
                <div class="d-flex gap-1">
                    <?php if ($veh['vencidos'] > 0): ?>
                    <span class="badge bg-danger"><?= $veh['vencidos'] ?> vencido<?= $veh['vencidos'] === 1 ? '' : 's' ?></span>
                    <?php endif; ?>
                    <?php if ($veh['proximos'] > 0): ?>
                    <span class="badge bg-warning text-dark"><?= $veh['proximos'] ?> por vencer</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php foreach ($veh['items'] as $it): ?>
            <a href="<?= esc($it['url']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-3 py-2" style="font-size:0.87rem">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi <?= esc($it['icono']) ?> <?= $it['vencido'] ? 'text-danger' : 'text-warning' ?>"></i>
                    <span class="badge bg-light text-dark border"><?= esc($it['categoria']) ?></span>
                    <span><?= esc($it['detalle']) ?></span>
                </div>
                <span class="badge <?= $it['vencido'] ? 'bg-danger' : 'bg-warning text-dark' ?>">
                    <?= $it['fecha'] ? date('d/m/Y', strtotime($it['fecha'])) : ($it['vencido'] ? 'Vencido' : 'Por vencer') ?>
                </span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ── Últimos Equipos ── -->
<?php if (!in_array('panel_ultimos_equipos', $widgetsDeshabilitados)): ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-truck me-2 text-primary"></i>Ultimos Equipos</span>
        <a href="<?= base_url('equipos/nuevo') ?>" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg"></i> Nuevo
        </a>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Codigo</th>
                    <th>Descripcion</th>
                    <th>Marca</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ultimos_equipos as $eq): ?>
                <tr>
                    <td><a href="<?= base_url('equipos/ver/'.$eq['id_equipo']) ?>" class="fw-semibold text-decoration-none"><?= esc($eq['codigo']) ?></a></td>
                    <td><?= esc($eq['descripcion']) ?></td>
                    <td><?= esc($eq['marca']) ?></td>
                    <td>
                        <?php if ($eq['estado']): ?>
                            <span class="badge bg-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($ultimos_equipos)): ?>
                <tr><td colspan="4" class="text-center text-muted py-3">Sin equipos registrados</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
