<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    helper('color');
    $qs = function (array $overrides = []) use ($vista, $desde, $hasta, $filtros) {
        $params = array_merge(['vista' => $vista, 'desde' => $desde, 'hasta' => $hasta], $filtros, $overrides);
        return http_build_query(array_filter($params, fn ($v) => $v !== null && $v !== ''));
    };
?>

<div id="pageHelpTitle" class="d-none">Disponibilidad de Vehículos</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-truck"></i></div>
        <div>
            <div class="help-item-title">Qué es esto</div>
            <div class="help-item-desc">Reporte calculado a partir de las Órdenes de Servicio de guía. Un vehículo sin servicio en un día queda disponible (vacío).</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-truck me-2"></i>Disponibilidad de Vehículos</span>
        <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-download me-1"></i>Exportar</button>
            <ul class="dropdown-menu dropdown-menu-end shadow">
                <li><button class="dropdown-item" id="btnExcelDisp"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</button></li>
            </ul>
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
                <label class="form-label small mb-0">Vehículo</label>
                <select name="id_equipo" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Todos --</option>
                    <?php foreach ($equipos as $e): ?>
                    <option value="<?= $e['id_equipo'] ?>" <?= ($filtros['id_equipo'] ?? null) == $e['id_equipo'] ? 'selected' : '' ?>>
                        <?= esc($e['codigo_interno'] ?: $e['codigo']) ?><?= !empty($e['dominio']) ? ' — ' . esc($e['dominio']) : '' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto"><button type="submit" class="btn btn-sm btn-primary">Filtrar</button></div>
        </form>

        <?php foreach ($grilla['vehiculos'] as $v): $eq = $v['equipo']; ?>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-sm mb-0" id="tablaDisp<?= $eq['id_equipo'] ?>">
                <thead class="table-light">
                    <tr>
                        <th style="width:9rem">
                            <span class="d-inline-block rounded-circle me-1" style="width:.8rem;height:.8rem;background:<?= esc($eq['color'] ?: '#CCCCCC') ?>"></span>
                            <?= esc($eq['codigo_interno'] ?: $eq['codigo']) ?><?= !empty($eq['dominio']) ? ' — ' . esc($eq['dominio']) : '' ?>
                        </th>
                        <?php foreach ($grilla['dias'] as $fecha):
                            $diaIso = (int) date('N', strtotime($fecha));
                            $finde = $diaIso >= 6;
                            $futuro = $fecha > $hoy;
                        ?>
                        <th class="text-center <?= $finde ? 'table-secondary' : '' ?>" style="min-width:2.2rem;<?= $futuro ? 'opacity:.6' : '' ?>">
                            <?= date('d', strtotime($fecha)) ?><?php if (!$soloColor): ?><br><small><?= date('D', strtotime($fecha)) ?></small><?php endif; ?>
                        </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold">Chofer</td>
                        <?php foreach ($v['tramos'] as $t): ?>
                        <td colspan="<?= $t['colspan'] ?>" class="text-center text-nowrap"><?= $t['chofer'] ? esc($t['chofer']) : '&nbsp;' ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="fw-semibold">Cliente</td>
                        <?php foreach ($v['tramos'] as $t): ?>
                        <td colspan="<?= $t['colspan'] ?>" class="text-center text-nowrap"><?= $t['cliente'] ? esc($t['cliente']) : '&nbsp;' ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="fw-semibold">Evento</td>
                        <?php foreach ($grilla['dias'] as $fecha):
                            $info = $v['evento'][$fecha] ?? null;
                            // reconstruir letra/color desde el código del evento
                            $coloresEvento = ['G' => '#D4537E', 'GC' => '#D4537E', 'FG' => '#72243E'];
                            $bg = $info ? ($coloresEvento[$info['codigo']] ?? '#CCCCCC') : null;
                            $txtClass = $bg ? contraste_texto($bg) : '';
                            $opacidad = (!empty($info['atenuado'])) ? 'opacity:.55' : '';

                            // Sección 5.3: en semana, texto descriptivo por código; en
                            // mes/trimestre/rango, letra "G" solo en la subida (GC/FG
                            // quedan en color, sin letra repetida).
                            $textoDia = '';
                            if ($info) {
                                if ($vista === 'semana') {
                                    $textoDia = ['G' => 'G · Subida', 'GC' => 'En mina', 'FG' => 'Bajada'][$info['codigo']] ?? $info['codigo'];
                                } elseif ($info['codigo'] === 'G') {
                                    $textoDia = 'G';
                                }
                            }
                        ?>
                        <td class="text-center p-1" style="<?= $bg ? 'background:' . esc($bg) . ';' . $opacidad : '' ?>" title="<?= $info ? esc(date('d/m/Y', strtotime($fecha)) . ' — ' . $info['codigo']) : '' ?>">
                            <?php if ($info && !$soloColor && $textoDia !== ''): ?><span class="<?= $txtClass ?>"><?= esc($textoDia) ?></span><?php elseif (!$info): ?>&nbsp;<?php endif; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
        <?php if (!$grilla['vehiculos']): ?>
        <p class="text-muted">No hay vehículos activos para mostrar.</p>
        <?php endif; ?>

    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script>
document.getElementById('btnExcelDisp')?.addEventListener('click', () => {
    document.querySelectorAll('table[id^="tablaDisp"]').forEach(tabla => {
        const $t = $(tabla);
        if (!$.fn.DataTable.isDataTable($t)) {
            $t.DataTable({ paging: false, searching: false, info: false, dom: 't',
                buttons: [{ extend: 'excelHtml5', className: 'buttons-excel d-none', title: 'Disponibilidad de Vehículos' }] });
        }
        $t.DataTable().button('.buttons-excel').trigger();
    });
});
</script>
<?= $this->endSection() ?>
