<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Clientes</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Agregar un cliente</div>
            <div class="help-item-desc">Hacé click en "Nuevo Cliente" para registrar un cliente con su razón social, CUIT y punto GPS.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-geo-alt"></i></div>
        <div>
            <div class="help-item-title">Punto GPS</div>
            <div class="help-item-desc">Al crear o editar un cliente podés marcar su ubicación en el mapa. Esto permite trazar circuitos de reparto con rutas en el mapa.</div>
        </div>
    </div>
</div>

<?php if ($sin_cuenta ?? false): ?>
<div class="alert alert-warning">
    <i class="bi bi-exclamation-triangle me-2"></i>
    No tenés una cuenta activa seleccionada. <a href="<?= base_url('cuentas') ?>" class="alert-link">Ir a Mis Cuentas</a> para seleccionar una.
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div></div>
    <a href="<?= base_url('clientes/nuevo') ?>" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Cliente
    </a>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-people me-2"></i>Clientes</div>
    <div class="card-body p-0">
        <table class="table table-hover datatable w-100">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Código</th>
                    <th>Razón Social</th>
                    <th>CUIT</th>
                    <th>Dirección</th>
                    <th>GPS</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clientes as $c): ?>
                <tr>
                    <td><?= $c['id'] ?></td>
                    <td><?= esc($c['cod_cliente']) ?></td>
                    <td><?= esc($c['razon_social']) ?></td>
                    <td><?= esc($c['cuit']) ?></td>
                    <td><?= esc($c['direccion'] ?? '—') ?></td>
                    <td>
                        <?php if ($c['lat'] && $c['lng']): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            <i class="bi bi-geo-alt-fill me-1"></i>Sí
                        </span>
                        <?php else: ?>
                        <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap">
                        <?php if (!in_array('clientes_compras', session('modulos_deshabilitados') ?? [])): ?>
                        <a href="<?= base_url('clientes/compras/'.$c['id']) ?>"
                           class="btn btn-sm btn-outline-primary" title="Ver compras">
                            <i class="bi bi-receipt"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (session('rol_activo') !== 'conductor'): ?>
                        <a href="<?= base_url('clientes/editar/'.$c['id']) ?>"
                           class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#"
                           class="btn btn-sm btn-outline-danger btn-eliminar"
                           data-url="<?= base_url('clientes/eliminar/'.$c['id']) ?>"
                           data-mensaje="¿Eliminar el cliente <?= esc($c['razon_social']) ?>?"
                           title="Eliminar">
                            <i class="bi bi-trash"></i>
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
