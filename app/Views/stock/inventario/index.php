<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Inventario</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-list-ul"></i></div>
        <div>
            <div class="help-item-title">Vista Lista / Cuadrícula</div>
            <div class="help-item-desc">La lista muestra cada producto con su stock por almacén. La cuadrícula muestra una tarjeta por almacén con sus totales; el botón "Detalle" te lleva a la lista ya filtrada por ese almacén.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-eye-slash"></i></div>
        <div>
            <div class="help-item-title">Mostrar / Ocultar sin stock</div>
            <div class="help-item-desc">Por defecto se ocultan los productos con cantidad 0 en ese almacén. Usá este botón para mostrarlos también.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-funnel"></i></div>
        <div>
            <div class="help-item-title">Buscar y filtrar</div>
            <div class="help-item-desc">El cuadro de búsqueda filtra globalmente. El botón "Filtrar" abre un panel con filtros por Código, Almacén y Categoría.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-exclamation-triangle"></i></div>
        <div>
            <div class="help-item-title">Stock bajo</div>
            <div class="help-item-desc">Un producto queda marcado "Stock bajo" cuando su cantidad llega al mínimo configurado (o menos) en ese almacén. Si hay productos en esa situación, aparecen también en un aviso arriba de la pantalla.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-sliders"></i></div>
        <div>
            <div class="help-item-title">Ajuste de Stock</div>
            <div class="help-item-desc">Permite corregir manualmente la cantidad de un producto en un almacén (por ejemplo, tras un conteo físico). El ajuste queda registrado como un movimiento en el historial.</div>
        </div>
    </div>
    <?php if (session('rol_activo') !== 'administrador'): ?>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-person-badge"></i></div>
        <div>
            <div class="help-item-title">Encargado de depósito</div>
            <div class="help-item-desc">Como encargado, solo ves el inventario de los almacenes que te asignó un administrador.</div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php
    // Agrupar el inventario (ya filtrado por permisos) por almacén, para
    // las tarjetas de la vista cuadrícula.
    $statsPorAlmacen = [];
    foreach ($inventario as $row) {
        $idAl = (int) $row['id_almacen'];
        if (!isset($statsPorAlmacen[$idAl])) {
            $statsPorAlmacen[$idAl] = ['productos' => 0, 'total' => 0.0];
        }
        $statsPorAlmacen[$idAl]['productos']++;
        $statsPorAlmacen[$idAl]['total'] += (float) $row['cantidad'];
    }
?>

<?php if (!empty($stockBajo)): ?>
<div class="alert alert-warning d-flex align-items-start gap-2">
    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
    <div>
        <strong><?= count($stockBajo) ?> producto(s) con stock bajo:</strong>
        <?= implode(', ', array_map(fn($p) => esc($p['nombre']) . ' (' . number_format((float)$p['stock_total'], 0, ',', '.') . ' ' . esc($p['unidad_medida']) . ')', $stockBajo)) ?>
    </div>
</div>
<?php endif; ?>

<!-- Barra superior -->
<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="btn-group btn-group-sm" role="group" aria-label="Tipo de vista">
        <button type="button" id="invBtnVistaLista" class="btn btn-outline-secondary active" title="Vista de lista">
            <i class="bi bi-list-ul"></i>
        </button>
        <button type="button" id="invBtnVistaGrid" class="btn btn-outline-secondary" title="Vista de almacenes">
            <i class="bi bi-grid-3x3-gap-fill"></i>
        </button>
    </div>
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="invGlobalSearch" class="form-control"
                   placeholder="Buscar en inventario..." autocomplete="off">
        </div>
    </div>
    <button class="btn btn-outline-primary btn-sm" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#ocFiltrosInv">
        <i class="bi bi-filter me-1"></i>Filtrar
        <span id="invBadgeFiltros" class="badge bg-primary ms-1 d-none">0</span>
    </button>
    <button type="button" id="invBtnSinStock" class="btn btn-outline-secondary btn-sm" data-activo="0">
        <i class="bi bi-eye-slash me-1"></i>Mostrar sin stock
    </button>
    <a href="<?= base_url('stock/inventario/ajuste') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-sliders me-1"></i>Ajuste de Stock
    </a>
</div>

<!-- Offcanvas filtros -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="ocFiltrosInv" style="width:300px">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold"><i class="bi bi-filter me-2"></i>Filtrar Inventario</h6>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-link btn-sm p-0 text-muted" id="invBtnLimpiar">Limpiar</button>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
    </div>
    <div class="offcanvas-body">
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Código</label>
            <input type="text" id="invFCodigo" class="form-control form-control-sm" placeholder="Código del producto">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Almacén</label>
            <select id="invFAlmacen" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php foreach ($almacenes as $a): ?>
                <option value="<?= esc(strtolower($a['nombre'])) ?>"><?= esc($a['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Categoría</label>
            <select id="invFCategoria" class="form-select form-select-sm">
                <option value="">Todas</option>
                <?php foreach ($categorias as $c): ?>
                <option value="<?= esc(strtolower($c['nombre'])) ?>"><?= esc($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="button" class="btn btn-primary w-100 btn-sm mt-2" data-bs-dismiss="offcanvas">
            <i class="bi bi-check-lg me-1"></i>Aplicar filtros
        </button>
    </div>
</div>

<!-- Vista Lista -->
<div id="invVistaLista">
<div class="card">
    <div class="card-header"><i class="bi bi-clipboard-data me-2"></i>Inventario</div>
    <div class="card-body p-0">
        <table class="table table-hover datatable-inv w-100 mb-0">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th>Descripción</th>
                    <th>Categoría</th>
                    <th>Almacén</th>
                    <th>Cantidad</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inventario as $i): ?>
                <?php $bajo = (float)$i['stock_minimo'] > 0 && (float)$i['cantidad'] <= (float)$i['stock_minimo']; ?>
                <tr>
                    <td><?= esc($i['codigo']) ?></td>
                    <td class="fw-semibold"><?= esc($i['producto_nombre']) ?></td>
                    <td><?= !empty($i['producto_descripcion']) ? esc($i['producto_descripcion']) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= !empty($i['categoria_nombre']) ? esc($i['categoria_nombre']) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= esc($i['almacen_nombre']) ?></td>
                    <td><?= number_format((float)$i['cantidad'], 2, ',', '.') ?> <?= esc($i['unidad_medida']) ?></td>
                    <td>
                        <?php if ($bajo): ?>
                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning">Stock bajo</span>
                        <?php else: ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">OK</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div>

<!-- Vista Cuadrícula: una tarjeta por almacén -->
<div id="invVistaGrid" class="d-none">
    <?php if (empty($almacenes)): ?>
    <div class="card"><div class="card-body text-center text-muted py-5">No tenés almacenes disponibles.</div></div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($almacenes as $a): ?>
        <?php $st = $statsPorAlmacen[$a['id_almacen']] ?? ['productos' => 0, 'total' => 0.0]; ?>
        <div class="col-sm-6 col-lg-4 col-xl-3">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><?= esc($a['nombre']) ?></span>
                    <span class="badge bg-dark"><?= esc($a['codigo']) ?></span>
                </div>
                <div class="card-body">
                    <div class="text-muted small mb-1">
                        <i class="bi bi-grid me-1"></i><?= (int) $st['productos'] ?> producto(s) distinto(s)
                    </div>
                    <div class="text-muted small">
                        <i class="bi bi-box-seam me-1"></i>Cantidad total: <strong><?= number_format($st['total'], 2, ',', '.') ?></strong>
                    </div>
                </div>
                <div class="card-footer bg-white text-end">
                    <button type="button" class="btn btn-sm btn-outline-primary btn-ver-detalle-almacen"
                            data-almacen="<?= esc(strtolower($a['nombre']), 'attr') ?>">
                        <i class="bi bi-eye me-1"></i>Detalle
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?= $this->section('scripts') ?>
<script>
// cols: 0=Código, 1=Producto, 2=Descripción, 3=Categoría, 4=Almacén, 5=Cantidad, 6=Estado
function invStrip(s) { return s.replace(/<[^>]*>/g, '').trim().toLowerCase(); }

function invCantidadNum(celda) {
    const limpio = invStrip(celda);
    const m = limpio.match(/^-?[\d.,]+/);
    if (!m) return 0;
    return parseFloat(m[0].replace(/\./g, '').replace(',', '.')) || 0;
}

$.fn.dataTable.ext.search.push(function(settings, data) {
    if (!$(settings.nTable).hasClass('datatable-inv')) return true;

    const codigo        = (document.getElementById('invFCodigo')?.value    || '').trim().toLowerCase();
    const almacen       = (document.getElementById('invFAlmacen')?.value   || '').toLowerCase();
    const categoria     = (document.getElementById('invFCategoria')?.value || '').toLowerCase();
    const mostrarSinStock = document.getElementById('invBtnSinStock')?.dataset.activo === '1';

    if (codigo    && !invStrip(data[0]).includes(codigo))      return false;
    if (almacen   && invStrip(data[4]) !== almacen)             return false;
    if (categoria && invStrip(data[3]) !== categoria)           return false;
    if (!mostrarSinStock && invCantidadNum(data[5]) <= 0)        return false;

    return true;
});

$(document).ready(function() {
    const dtInv = $('.datatable-inv').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 25,
        responsive: true,
        dom: 'rtip',
        order: [[1, 'asc']]
    });

    document.getElementById('invGlobalSearch')?.addEventListener('input', function() {
        dtInv.search(this.value).draw();
    });

    // Por defecto se ocultan los productos sin stock; este botón los muestra/oculta
    const invBtnSinStock = document.getElementById('invBtnSinStock');
    invBtnSinStock?.addEventListener('click', function() {
        const activo = invBtnSinStock.dataset.activo === '1';
        invBtnSinStock.dataset.activo = activo ? '0' : '1';
        invBtnSinStock.classList.toggle('active', !activo);
        invBtnSinStock.innerHTML = activo
            ? '<i class="bi bi-eye-slash me-1"></i>Mostrar sin stock'
            : '<i class="bi bi-eye me-1"></i>Ocultar sin stock';
        dtInv.draw();
    });

    const invFIds = ['invFCodigo', 'invFAlmacen', 'invFCategoria'];

    function invActualizarBadge() {
        const n = invFIds.filter(id => { const el = document.getElementById(id); return el && el.value !== ''; }).length;
        const b = document.getElementById('invBadgeFiltros');
        if (b) { b.textContent = n; b.classList.toggle('d-none', n === 0); }
    }

    invFIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input',  () => { dtInv.draw(); invActualizarBadge(); });
            el.addEventListener('change', () => { dtInv.draw(); invActualizarBadge(); });
        }
    });

    document.getElementById('invBtnLimpiar')?.addEventListener('click', function() {
        invFIds.forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
        dtInv.draw();
        invActualizarBadge();
    });

    // Toggle Lista / Cuadrícula (recuerda la elección en este navegador)
    const invVistaLista = document.getElementById('invVistaLista');
    const invVistaGrid  = document.getElementById('invVistaGrid');
    const invBtnLista   = document.getElementById('invBtnVistaLista');
    const invBtnGrid    = document.getElementById('invBtnVistaGrid');

    function invMostrarVista(vista) {
        const esGrid = vista === 'grid';
        invVistaLista.classList.toggle('d-none', esGrid);
        invVistaGrid.classList.toggle('d-none', !esGrid);
        invBtnLista.classList.toggle('active', !esGrid);
        invBtnGrid.classList.toggle('active', esGrid);
        try { localStorage.setItem('invVista', vista); } catch (e) {}
    }

    invBtnLista?.addEventListener('click', () => invMostrarVista('lista'));
    invBtnGrid?.addEventListener('click',  () => invMostrarVista('grid'));

    let invVistaGuardada = 'lista';
    try { invVistaGuardada = localStorage.getItem('invVista') || 'lista'; } catch (e) {}
    invMostrarVista(invVistaGuardada);

    // "Detalle" de una tarjeta de almacén: pasa a la vista de lista y filtra por ese almacén
    document.querySelectorAll('.btn-ver-detalle-almacen').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const almacenEl = document.getElementById('invFAlmacen');
            if (almacenEl) almacenEl.value = btn.dataset.almacen;
            dtInv.draw();
            invActualizarBadge();
            invMostrarVista('lista');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });
});
</script>
<?= $this->endSection() ?>

<?= $this->endSection() ?>
