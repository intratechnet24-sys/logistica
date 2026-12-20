<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $hoy = new DateTime();
    if (!function_exists('contratoVigencia')) {
        function contratoVigencia($hoy, $fechaHasta, $diasAviso) {
            $hasta  = new DateTime($fechaHasta);
            $aviso  = (clone $hoy)->modify("+{$diasAviso} days");
            if ($hasta < $hoy)    return 'vencido';
            if ($hasta <= $aviso) return 'por_vencer';
            return 'vigente';
        }
    }
    $badgeVigencia = ['vigente' => 'bg-success', 'por_vencer' => 'bg-warning text-dark', 'vencido' => 'bg-danger'];
    $labelVigencia = ['vigente' => 'Vigente', 'por_vencer' => 'Por vencer', 'vencido' => 'Vencido'];
?>

<div id="pageHelpTitle" class="d-none">Contratos</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-file-earmark-text"></i></div>
        <div>
            <div class="help-item-title">¿Qué es un contrato?</div>
            <div class="help-item-desc">Es el contrato de servicio con un cliente, con una vigencia (desde/hasta) y días de aviso antes del vencimiento. Dentro de cada contrato se cargan sus órdenes de servicio.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-calendar-x"></i></div>
        <div>
            <div class="help-item-title">Vigencia</div>
            <div class="help-item-desc"><strong>Vigente:</strong> falta más que los días de aviso configurados. <strong>Por vencer:</strong> entró en la ventana de aviso. <strong>Vencido:</strong> ya pasó la fecha "hasta".</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-list-ul"></i></div>
        <div>
            <div class="help-item-title">Vista Lista / Cuadrícula</div>
            <div class="help-item-desc">Alterná entre tabla y tarjetas con los botones de arriba a la izquierda.</div>
        </div>
    </div>
</div>

<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="btn-group btn-group-sm" role="group" aria-label="Tipo de vista">
        <button type="button" id="conBtnVistaLista" class="btn btn-outline-secondary active" title="Vista de lista">
            <i class="bi bi-list-ul"></i>
        </button>
        <button type="button" id="conBtnVistaGrid" class="btn btn-outline-secondary" title="Vista de cuadrícula">
            <i class="bi bi-grid-3x3-gap-fill"></i>
        </button>
    </div>
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="conGlobalSearch" class="form-control" placeholder="Buscar contratos..." autocomplete="off">
        </div>
    </div>
    <a href="<?= base_url('contratos/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Contrato
    </a>
</div>

<div id="conVistaLista">
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($contratos)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-file-earmark-text fs-1 d-block mb-2"></i>
            Sin contratos registrados.
        </div>
        <?php else: ?>
        <table class="table table-hover datatable-con w-100 mb-0">
            <thead class="table-light">
                <tr>
                    <th>Denominación</th>
                    <th>Cliente</th>
                    <th>Desde</th>
                    <th>Hasta</th>
                    <th>Vigencia</th>
                    <th class="text-center">Órdenes</th>
                    <th class="no-export text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($contratos as $c): ?>
                <?php $vig = contratoVigencia($hoy, $c['fecha_hasta'], (int)$c['dias_aviso']); ?>
                <tr>
                    <td>
                        <a href="<?= base_url('contratos/ver/' . $c['id_contrato']) ?>" class="fw-semibold text-decoration-none"><?= esc($c['denominacion']) ?></a>
                    </td>
                    <td><?= esc($c['razon_social']) ?></td>
                    <td><?= date('d/m/Y', strtotime($c['fecha_desde'])) ?></td>
                    <td><?= date('d/m/Y', strtotime($c['fecha_hasta'])) ?></td>
                    <td><span class="badge <?= $badgeVigencia[$vig] ?>"><?= $labelVigencia[$vig] ?></span></td>
                    <td class="text-center"><span class="badge bg-secondary"><?= (int) $c['total_ordenes'] ?></span></td>
                    <td class="no-export text-end text-nowrap">
                        <a href="<?= base_url('contratos/ver/' . $c['id_contrato']) ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="<?= base_url('contratos/editar/' . $c['id_contrato']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                           data-url="<?= base_url('contratos/eliminar/' . $c['id_contrato']) ?>"
                           data-mensaje="¿Eliminar el contrato <?= esc($c['denominacion']) ?>?">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
</div>

<div id="conVistaGrid" class="d-none">
    <?php if (empty($contratos)): ?>
    <div class="card"><div class="card-body text-center text-muted py-5">Sin contratos registrados.</div></div>
    <?php else: ?>
    <div class="row g-3" id="conGridContainer">
        <?php foreach ($contratos as $c): ?>
        <?php $vig = contratoVigencia($hoy, $c['fecha_hasta'], (int)$c['dias_aviso']); ?>
        <div class="col-sm-6 col-lg-4 col-xl-3 con-grid-item"
             data-buscar="<?= esc(strtolower($c['denominacion'] . ' ' . $c['razon_social']), 'attr') ?>">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <a href="<?= base_url('contratos/ver/' . $c['id_contrato']) ?>" class="fw-semibold text-decoration-none text-truncate">
                        <?= esc($c['denominacion']) ?>
                    </a>
                    <span class="badge <?= $badgeVigencia[$vig] ?> text-nowrap"><?= $labelVigencia[$vig] ?></span>
                </div>
                <div class="card-body pb-2">
                    <div class="text-muted small mb-1"><?= esc($c['razon_social']) ?></div>
                    <div class="text-muted small mb-2">
                        <i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y', strtotime($c['fecha_desde'])) ?> → <?= date('d/m/Y', strtotime($c['fecha_hasta'])) ?>
                    </div>
                    <span class="badge bg-secondary"><?= (int) $c['total_ordenes'] ?> orden(es)</span>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end gap-1">
                    <a href="<?= base_url('contratos/ver/' . $c['id_contrato']) ?>" class="btn btn-sm btn-outline-primary" title="Ver">
                        <i class="bi bi-eye"></i>
                    </a>
                    <a href="<?= base_url('contratos/editar/' . $c['id_contrato']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                       data-url="<?= base_url('contratos/eliminar/' . $c['id_contrato']) ?>"
                       data-mensaje="¿Eliminar el contrato <?= esc($c['denominacion']) ?>?">
                        <i class="bi bi-trash"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    const dtCon = $('.datatable-con').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 25,
        dom: 'rtip',
        order: [[3, 'asc']],
    });

    function conFiltrarGrid(texto) {
        const q = (texto || '').trim().toLowerCase();
        document.querySelectorAll('.con-grid-item').forEach(item => {
            item.style.display = (!q || item.dataset.buscar.includes(q)) ? '' : 'none';
        });
    }

    document.getElementById('conGlobalSearch')?.addEventListener('input', function() {
        dtCon.search(this.value).draw();
        conFiltrarGrid(this.value);
    });

    // Toggle Lista / Cuadrícula (recuerda la elección en este navegador)
    const conVistaLista = document.getElementById('conVistaLista');
    const conVistaGrid  = document.getElementById('conVistaGrid');
    const conBtnLista   = document.getElementById('conBtnVistaLista');
    const conBtnGrid    = document.getElementById('conBtnVistaGrid');

    function conMostrarVista(vista) {
        const esGrid = vista === 'grid';
        conVistaLista.classList.toggle('d-none', esGrid);
        conVistaGrid.classList.toggle('d-none', !esGrid);
        conBtnLista.classList.toggle('active', !esGrid);
        conBtnGrid.classList.toggle('active', esGrid);
        if (esGrid) conFiltrarGrid(document.getElementById('conGlobalSearch')?.value);
        try { localStorage.setItem('conVista', vista); } catch (e) {}
    }

    conBtnLista?.addEventListener('click', () => conMostrarVista('lista'));
    conBtnGrid?.addEventListener('click',  () => conMostrarVista('grid'));

    let conVistaGuardada = 'lista';
    try { conVistaGuardada = localStorage.getItem('conVista') || 'lista'; } catch (e) {}
    conMostrarVista(conVistaGuardada);
});
</script>
<?= $this->endSection() ?>
