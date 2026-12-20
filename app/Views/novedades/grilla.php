<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    helper('color');
    $qs = function (array $overrides = []) use ($vista, $desde, $hasta, $filtros, $cierre) {
        $params = array_merge(['vista' => $vista, 'desde' => $desde, 'hasta' => $hasta, 'cierre' => $cierre], $filtros, $overrides);
        return http_build_query(array_filter($params, fn ($v) => $v !== null && $v !== ''));
    };
?>

<div id="pageHelpTitle" class="d-none">Grilla de Novedades</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-grid-3x3"></i></div>
        <div>
            <div class="help-item-title">Qué es esto</div>
            <div class="help-item-desc">Grilla calculada (nunca guardada) a partir de los rosters, las guías de las Órdenes de Servicio y las novedades cargadas. Click en una casilla para cargar o editar una novedad.</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-grid-3x3 me-2"></i>Grilla de Novedades</span>
        <div class="d-flex gap-2">
            <a href="<?= base_url('novedades') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list-ul me-1"></i>Listado</a>
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-download me-1"></i>Exportar</button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><button class="dropdown-item" id="btnExcelGrilla"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Grilla</button></li>
                    <li><button class="dropdown-item" id="btnExcelResumen"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Resumen de días</button></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="card-body">

        <form method="get" class="row g-2 align-items-end mb-3">
            <div class="col-auto">
                <label class="form-label small mb-0 d-block">Vista</label>
                <div class="btn-group btn-group-sm" role="group">
                    <?php foreach (['semana' => 'Semana', 'mes' => 'Mes', 'trimestre' => 'Trimestre', 'rango' => 'Rango'] as $v => $et): ?>
                    <a href="?<?= $qs(['vista' => $v, 'desde' => null, 'hasta' => null]) ?>" class="btn btn-outline-primary <?= $vista === $v ? 'active' : '' ?>"><?= $et ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-auto">
                <label class="form-label small mb-0 d-block">Período</label>
                <div class="btn-group btn-group-sm">
                    <a href="?<?= $qs(['desde' => $anteriorDesde, 'hasta' => $anteriorHasta]) ?>" class="btn btn-outline-secondary"><i class="bi bi-chevron-left"></i></a>
                    <span class="btn btn-light disabled"><?= date('d/m/Y', strtotime($desde)) ?> – <?= date('d/m/Y', strtotime($hasta)) ?></span>
                    <a href="?<?= $qs(['desde' => $siguienteDesde, 'hasta' => $siguienteHasta]) ?>" class="btn btn-outline-secondary"><i class="bi bi-chevron-right"></i></a>
                </div>
            </div>
            <?php if ($vista === 'rango'): ?>
            <div class="col-auto">
                <label class="form-label small mb-0">Desde</label>
                <input type="date" name="desde" class="form-control form-control-sm" value="<?= esc($desde) ?>">
            </div>
            <div class="col-auto">
                <label class="form-label small mb-0">Hasta</label>
                <input type="date" name="hasta" class="form-control form-control-sm" value="<?= esc($hasta) ?>">
            </div>
            <?php else: ?>
            <input type="hidden" name="vista" value="<?= esc($vista) ?>">
            <?php endif; ?>
            <div class="col-auto">
                <label class="form-label small mb-0">Roster</label>
                <select name="roster" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Todos --</option>
                    <?php foreach ($rosters as $r): ?>
                    <option value="<?= $r['id_roster'] ?>" <?= ($filtros['roster'] ?? null) == $r['id_roster'] ? 'selected' : '' ?>><?= esc($r['codigo']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary">Filtrar</button>
            </div>
        </form>

        <?php if ($tipos): ?>
        <div class="mb-3 d-flex flex-wrap gap-2">
            <?php foreach ($tipos as $t): ?>
            <span class="badge <?= contraste_texto($t['color']) ?>" style="background:<?= esc($t['color']) ?>"><?= esc($t['letra'] ?: $t['codigo']) ?> — <?= esc($t['descripcion']) ?></span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabGrilla" type="button">Grilla</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabResumen" type="button">Resumen de días</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLiquidacion" type="button">Para liquidación</button></li>
        </ul>

        <div class="tab-content pt-3">

            <!-- Grilla -->
            <div class="tab-pane fade show active" id="tabGrilla">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="tablaGrilla">
                        <thead class="table-light">
                            <tr>
                                <th>Trabajador</th>
                                <th>DNI</th>
                                <th>CCT</th>
                                <th>Cargo</th>
                                <th>Roster</th>
                                <?php foreach ($grilla['dias'] as $fecha):
                                    $diaIso = (int) date('N', strtotime($fecha));
                                    $finde = $diaIso >= 6;
                                ?>
                                <th class="text-center <?= $finde ? 'table-secondary' : '' ?>" style="min-width:2.2rem">
                                    <?= date('d', strtotime($fecha)) ?><?php if (!$soloColor): ?><br><small><?= date('D', strtotime($fecha)) ?></small><?php endif; ?>
                                </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($grilla['personas'] as $p): $idP = (int) $p['id_personal']; ?>
                            <tr>
                                <td class="no-export text-nowrap"><?= esc($p['apellido'] . ', ' . $p['nombre']) ?></td>
                                <td><?= esc($p['dni'] ?? '') ?></td>
                                <td><?= esc($p['cct'] ?? '') ?></td>
                                <td><?= esc($p['cargo'] ?? '') ?></td>
                                <td><?= esc($p['roster_codigo'] ?? '') ?></td>
                                <?php foreach ($grilla['dias'] as $fecha):
                                    $celda = $grilla['celdas'][$idP][$fecha] ?? null;
                                    $bg = $celda['color'] ?? null;
                                    $txtClass = $bg ? contraste_texto($bg) : '';
                                    $opacidad = (!empty($celda['atenuado'])) ? 'opacity:.55' : '';
                                    $tooltip = $celda ? esc($celda['descripcion'] . ' — ' . date('d/m/Y', strtotime($fecha))) : '';

                                    if ($esAdmin) {
                                        $href = ($celda && $celda['motivo'] === 'novedad')
                                            ? base_url('novedades/editar/' . $celda['id_novedad'])
                                            : base_url('novedades/nuevo?id_personal=' . $idP . '&fecha=' . $fecha);
                                    } else {
                                        $href = null;
                                    }
                                ?>
                                <td class="text-center p-0" style="<?= $bg ? 'background:' . esc($bg) . ';' . $opacidad : '' ?>" title="<?= $tooltip ?>">
                                    <?php if ($href): ?><a href="<?= $href ?>" class="d-block <?= $txtClass ?>" style="text-decoration:none;padding:.25rem"><?php endif; ?>
                                    <?php if ($celda && !$soloColor && $celda['letra'] !== ''): ?>
                                        <span class="<?= $txtClass ?>"><?= esc($celda['letra']) ?></span>
                                    <?php elseif (!$celda): ?>
                                        &nbsp;
                                    <?php endif; ?>
                                    <?php if ($href): ?></a><?php endif; ?>
                                </td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!$grilla['personas']): ?>
                <p class="text-muted">No hay personal con roster o carga en este período.</p>
                <?php endif; ?>
            </div>

            <!-- Resumen de días -->
            <div class="tab-pane fade" id="tabResumen">
                <?php
                    $codigos = [];
                    foreach ($resumen as $f) { $codigos = array_unique(array_merge($codigos, array_keys($f['conteos']))); }
                    sort($codigos);
                ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover" id="tablaResumen">
                        <thead class="table-light">
                            <tr>
                                <th>Trabajador</th>
                                <?php foreach ($codigos as $c): ?><th class="text-center"><?= esc($c) ?></th><?php endforeach; ?>
                                <th class="text-center">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resumen as $f): ?>
                            <tr>
                                <td><?= esc($f['persona']['apellido'] . ', ' . $f['persona']['nombre']) ?></td>
                                <?php foreach ($codigos as $c): ?><td class="text-center"><?= $f['conteos'][$c] ?? 0 ?></td><?php endforeach; ?>
                                <td class="text-center fw-semibold"><?= $f['total'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Para liquidación -->
            <div class="tab-pane fade" id="tabLiquidacion">
                <form method="get" class="row g-2 align-items-end mb-3">
                    <input type="hidden" name="vista" value="<?= esc($vista) ?>">
                    <input type="hidden" name="desde" value="<?= esc($desde) ?>">
                    <input type="hidden" name="hasta" value="<?= esc($hasta) ?>">
                    <div class="col-auto">
                        <label class="form-label small mb-0">Fecha de cierre</label>
                        <input type="date" name="cierre" class="form-control form-control-sm" value="<?= esc($cierre) ?>">
                    </div>
                    <div class="col-auto"><button type="submit" class="btn btn-sm btn-primary">Calcular</button></div>
                </form>
                <h6>Novedades para liq. salario mensual – cierre <?= date('d/m/y', strtotime($cierre)) ?></h6>
                <p class="text-muted small">Período: <?= date('d/m/Y', strtotime($liqDesde)) ?> al <?= date('d/m/Y', strtotime($liqHasta)) ?> inclusive.</p>
                <?php if (!$liquidacion): ?>
                <p class="text-muted">No hay novedades que informen a liquidación en este período.</p>
                <?php else: ?>
                <table class="table table-sm" id="tablaLiquidacion">
                    <thead class="table-light"><tr><th>#</th><th>Trabajador</th><th>Detalle</th></tr></thead>
                    <tbody>
                        <?php $n = 1; foreach ($liquidacion as $f): ?>
                        <?php foreach ($f['items'] as $item): ?>
                        <tr>
                            <td><?= $n++ ?></td>
                            <td><?= esc($f['persona']['apellido'] . ', ' . $f['persona']['nombre']) ?></td>
                            <td><?= esc($item) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script>
function exportarTabla(idTabla, titulo) {
    const $t = $('#' + idTabla);
    if (!$.fn.DataTable.isDataTable($t)) {
        $t.DataTable({ paging: false, searching: false, info: false, dom: 't',
            buttons: [{ extend: 'excelHtml5', className: 'buttons-excel d-none', title: titulo, exportOptions: { columns: ':not(.no-export)' } }] });
    }
    $t.DataTable().button('.buttons-excel').trigger();
}
document.getElementById('btnExcelGrilla')?.addEventListener('click', () => exportarTabla('tablaGrilla', 'Grilla de Novedades'));
document.getElementById('btnExcelResumen')?.addEventListener('click', () => exportarTabla('tablaResumen', 'Resumen de días'));
</script>
<?= $this->endSection() ?>
