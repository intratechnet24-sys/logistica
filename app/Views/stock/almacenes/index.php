<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Almacenes / Depósitos</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <div class="help-item-title">Agregar almacén</div>
            <div class="help-item-desc">Un almacén es un depósito físico donde se guarda stock. El stock de cada producto se controla por almacén.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-people"></i></div>
        <div>
            <div class="help-item-title">Encargados</div>
            <div class="help-item-desc">Desde "Editar" podés asignar uno o varios encargados a cada depósito. Van a ver el stock de ese depósito y podrán cargar entradas y salidas para él.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-list-ul"></i></div>
        <div>
            <div class="help-item-title">Vista Lista / Cuadrícula</div>
            <div class="help-item-desc">Alterná entre tabla y tarjetas con los botones de arriba a la izquierda. El buscador filtra por código, nombre o encargado.</div>
        </div>
    </div>
</div>

<!-- Barra superior -->
<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="btn-group btn-group-sm" role="group" aria-label="Tipo de vista">
        <button type="button" id="alBtnVistaLista" class="btn btn-outline-secondary active" title="Vista de lista">
            <i class="bi bi-list-ul"></i>
        </button>
        <button type="button" id="alBtnVistaGrid" class="btn btn-outline-secondary" title="Vista de cuadrícula">
            <i class="bi bi-grid-3x3-gap-fill"></i>
        </button>
    </div>
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="alGlobalSearch" class="form-control"
                   placeholder="Buscar almacenes..." autocomplete="off">
        </div>
    </div>
    <a href="<?= base_url('stock/almacenes/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Almacén
    </a>
</div>

<!-- Vista Lista -->
<div id="alVistaLista">
<div class="card">
    <div class="card-body p-0">
        <table class="table table-hover datatable-al w-100 mb-0">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Encargados</th>
                    <th>Stock total</th>
                    <th>Productos distintos</th>
                    <th>Estado</th>
                    <th class="no-export"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($almacenes as $a): ?>
                <tr>
                    <td><?= esc($a['codigo']) ?></td>
                    <td class="fw-semibold"><?= esc($a['nombre']) ?></td>
                    <td><?= !empty($a['encargados']) ? esc($a['encargados']) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= number_format((float)$a['stock_total'], 2, ',', '.') ?></td>
                    <td><?= (int)$a['productos_distintos'] ?></td>
                    <td>
                        <?php if ($a['estado']): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap no-export">
                        <a href="<?= base_url('stock/almacenes/editar/'.$a['id_almacen']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#"
                           class="btn btn-sm btn-outline-danger btn-eliminar"
                           data-url="<?= base_url('stock/almacenes/eliminar/'.$a['id_almacen']) ?>"
                           data-mensaje="¿Desactivar el almacén <?= esc($a['nombre']) ?>?" title="Desactivar">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div>

<!-- Vista Cuadrícula -->
<div id="alVistaGrid" class="d-none">
    <?php if (empty($almacenes)): ?>
    <div class="card"><div class="card-body text-center text-muted py-5">Sin almacenes registrados.</div></div>
    <?php else: ?>
    <div class="row g-3" id="alGridContainer">
        <?php foreach ($almacenes as $a): ?>
        <div class="col-sm-6 col-lg-4 col-xl-3 al-grid-item"
             data-buscar="<?= esc(strtolower($a['codigo'].' '.$a['nombre'].' '.($a['encargados'] ?? '')), 'attr') ?>">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <a href="<?= base_url('stock/almacenes/editar/'.$a['id_almacen']) ?>" class="fw-semibold text-decoration-none">
                        <?= esc($a['nombre']) ?>
                    </a>
                    <span class="badge bg-dark"><?= esc($a['codigo']) ?></span>
                </div>
                <div class="card-body pb-2">
                    <div class="d-flex gap-1 flex-wrap mb-2">
                        <span class="badge <?= $a['estado'] ? 'bg-success' : 'bg-secondary' ?>"><?= $a['estado'] ? 'Activo' : 'Inactivo' ?></span>
                    </div>
                    <div class="text-muted small mb-1">
                        <i class="bi bi-box-seam me-1"></i>Stock total: <strong><?= number_format((float)$a['stock_total'], 2, ',', '.') ?></strong>
                    </div>
                    <div class="text-muted small mb-2">
                        <i class="bi bi-grid me-1"></i><?= (int)$a['productos_distintos'] ?> producto(s) distinto(s)
                    </div>
                    <hr class="my-2">
                    <div class="small">
                        <i class="bi bi-people me-1"></i>
                        <?= !empty($a['encargados']) ? esc($a['encargados']) : '<span class="text-muted">Sin encargados asignados</span>' ?>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end gap-1">
                    <a href="<?= base_url('stock/almacenes/editar/'.$a['id_almacen']) ?>" class="btn btn-sm btn-outline-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                    <a href="#"
                       class="btn btn-sm btn-outline-danger btn-eliminar"
                       data-url="<?= base_url('stock/almacenes/eliminar/'.$a['id_almacen']) ?>"
                       data-mensaje="¿Desactivar el almacén <?= esc($a['nombre']) ?>?" title="Desactivar">
                        <i class="bi bi-trash"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    const dtAl = $('.datatable-al').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 10,
        responsive: true,
        dom: 'rtip',
        order: [[1, 'asc']],
        columnDefs: [{ orderable: false, targets: -1 }]
    });

    // Búsqueda global (tabla + cuadrícula)
    document.getElementById('alGlobalSearch')?.addEventListener('input', function() {
        dtAl.search(this.value).draw();
        alFiltrarGrid(this.value);
    });

    function alFiltrarGrid(texto) {
        const q = (texto || '').trim().toLowerCase();
        document.querySelectorAll('.al-grid-item').forEach(item => {
            item.style.display = (!q || item.dataset.buscar.includes(q)) ? '' : 'none';
        });
    }

    // Toggle Lista / Cuadrícula (recuerda la elección en este navegador)
    const alVistaLista = document.getElementById('alVistaLista');
    const alVistaGrid  = document.getElementById('alVistaGrid');
    const alBtnLista   = document.getElementById('alBtnVistaLista');
    const alBtnGrid    = document.getElementById('alBtnVistaGrid');

    function alMostrarVista(vista) {
        const esGrid = vista === 'grid';
        alVistaLista.classList.toggle('d-none', esGrid);
        alVistaGrid.classList.toggle('d-none', !esGrid);
        alBtnLista.classList.toggle('active', !esGrid);
        alBtnGrid.classList.toggle('active', esGrid);
        if (esGrid) alFiltrarGrid(document.getElementById('alGlobalSearch')?.value);
        try { localStorage.setItem('alVista', vista); } catch (e) {}
    }

    alBtnLista?.addEventListener('click', () => alMostrarVista('lista'));
    alBtnGrid?.addEventListener('click',  () => alMostrarVista('grid'));

    let alVistaGuardada = 'lista';
    try { alVistaGuardada = localStorage.getItem('alVista') || 'lista'; } catch (e) {}
    alMostrarVista(alVistaGuardada);
});
</script>
<?= $this->endSection() ?>

<?= $this->endSection() ?>
