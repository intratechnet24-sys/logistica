<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $badgeEstado = ['abierta' => 'bg-secondary', 'en_ejecucion' => 'bg-primary', 'cerrada' => 'bg-success', 'anulada' => 'bg-danger'];
    $labelEstado = ['abierta' => 'Abierta', 'en_ejecucion' => 'En ejecución', 'cerrada' => 'Cerrada', 'anulada' => 'Anulada'];
    $labelTipoCosto = ['repuesto' => 'Repuestos', 'mano_obra' => 'Mano de obra', 'tercero' => 'Terceros (vía OT)', 'compra_directa' => 'Compra directa', 'consumo_interno' => 'Consumo interno'];
?>

<div id="pageHelpTitle" class="d-none">Orden de Trabajo</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-box-seam"></i></div>
        <div>
            <div class="help-item-title">Repuestos</div>
            <div class="help-item-desc">"+ Salida de stock" abre una Salida ya vinculada a esta OT, con el vehículo como destinatario fijo. El costo se imputa recién cuando esa Salida se confirma.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-cart"></i></div>
        <div>
            <div class="help-item-title">Sin stock</div>
            <div class="help-item-desc">"Pedir a Compras" crea una Solicitud de Pedido vinculada a esta OT, con el centro de costo ya precargado.</div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h5 class="mb-0"><i class="bi bi-wrench me-2"></i><?= esc($titulo) ?> <span class="badge <?= $badgeEstado[$ot['estado']] ?>"><?= $labelEstado[$ot['estado']] ?></span></h5>
    <div class="d-flex gap-2">
        <?php if ($puedeGestionar && $ot['estado'] === 'abierta'): ?>
        <form action="<?= base_url('ordenes-trabajo/pasar-en-ejecucion/' . $ot['id_ot']) ?>" method="post" class="d-inline">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-play-fill me-1"></i>Pasar a en ejecución</button>
        </form>
        <?php endif; ?>
        <?php if ($puedeGestionar && in_array($ot['estado'], ['abierta', 'en_ejecucion'], true)): ?>
        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalCerrarOt"><i class="bi bi-check2-circle me-1"></i>Cerrar OT</button>
        <?php endif; ?>
        <?php if ($puedeGestionar && $ot['estado'] !== 'anulada'): ?>
        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalAnularOt"><i class="bi bi-x-circle me-1"></i>Anular</button>
        <?php endif; ?>
        <?php if (session('rol_activo') === 'administrador' && $ot['estado'] === 'cerrada'): ?>
        <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalReabrirOt"><i class="bi bi-arrow-counterclockwise me-1"></i>Reabrir</button>
        <?php endif; ?>
        <a href="<?= base_url('ordenes-trabajo') ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Volver</a>
    </div>
</div>

<?php if ($ot['estado'] === 'anulada' && !empty($ot['motivo_anulacion'])): ?>
<div class="alert alert-danger"><strong>Anulada.</strong> Motivo: <?= esc($ot['motivo_anulacion']) ?></div>
<?php elseif ($ot['estado'] === 'cerrada'): ?>
<div class="alert alert-success">
    <strong>Cerrada</strong> el <?= date('d/m/Y H:i', strtotime($ot['fecha_cierre'])) ?>.
    <?php if ($ot['km_salida'] !== null): ?> Km salida: <?= esc($ot['km_salida']) ?>.<?php endif; ?>
    <?php if ($ot['hs_salida'] !== null): ?> Horas salida: <?= esc($ot['hs_salida']) ?>.<?php endif; ?>
    <?php if ($ot['facturable_cliente']): ?> Facturable al cliente (<?= esc($ot['estado_cobro']) ?>).<?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header fw-semibold">Datos de ingreso</div>
            <div class="card-body">
                <div class="row small">
                    <div class="col-md-4 mb-2"><span class="text-muted">Vehículo</span><br><?= esc($ot['equipo_codigo'] . ' — ' . $ot['equipo_dominio']) ?></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">Tipo</span><br><?= esc($ot['tipo_nombre']) ?></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">Depósito</span><br><?= esc($ot['almacen_nombre']) ?></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">Centro de costo</span><br><?= esc($ot['centro_costo_codigo'] . ' — ' . $ot['centro_costo_nombre']) ?></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">Contrato</span><br><?= $ot['contrato_denominacion'] ? esc($ot['contrato_denominacion']) : '<span class="text-muted">—</span>' ?></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">Chofer</span><br><?= $ot['chofer_apellido'] ? esc($ot['chofer_apellido'] . ', ' . $ot['chofer_nombre']) : '<span class="text-muted">—</span>' ?></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">Fecha de ingreso</span><br><?= date('d/m/Y H:i', strtotime($ot['fecha_ingreso'])) ?></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">Km ingreso</span><br><?= $ot['km_ingreso'] !== null ? esc($ot['km_ingreso']) : '—' ?></div>
                    <div class="col-md-4 mb-2"><span class="text-muted">Horas ingreso</span><br><?= $ot['hs_ingreso'] !== null ? esc($ot['hs_ingreso']) : '—' ?></div>
                    <?php if (!empty($ot['inspeccion_visual'])): ?>
                    <div class="col-md-6 mb-2"><span class="text-muted">Inspección visual</span><br><?= nl2br(esc($ot['inspeccion_visual'])) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($ot['observaciones'])): ?>
                    <div class="col-md-6 mb-2"><span class="text-muted">Observaciones</span><br><?= nl2br(esc($ot['observaciones'])) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header fw-semibold">Costo (vigente)</div>
            <div class="card-body small">
                <?php foreach ($labelTipoCosto as $clave => $label): ?>
                <?php if ($costos[$clave] > 0): ?>
                <div class="d-flex justify-content-between"><span><?= $label ?></span><span>$<?= number_format($costos[$clave], 2, ',', '.') ?></span></div>
                <?php endif; ?>
                <?php endforeach; ?>
                <hr class="my-2">
                <div class="d-flex justify-content-between fw-bold"><span>Total</span><span>$<?= number_format($costos['total'], 2, ',', '.') ?></span></div>
            </div>
        </div>
    </div>
</div>

<?php if ($servicios): ?>
<div class="card mb-3">
    <div class="card-header fw-semibold">Servicios a resolver</div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>Descripción</th><th>Tipo</th><th>Estado</th></tr></thead>
            <tbody>
                <?php foreach ($servicios as $s): ?>
                <tr><td><?= esc($s['descripcion']) ?></td><td><?= esc($s['tipo']) ?></td><td><?= esc($s['servicio_estado']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-header fw-semibold">Tareas por sector</div>
    <div class="card-body">
        <?php if ($tareas): ?>
        <table class="table table-sm">
            <thead class="table-light"><tr><th>Sector</th><th>Descripción</th><th>Operario</th><th>Paños</th><th class="text-center">Realizada</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($tareas as $t): ?>
                <tr class="<?= $t['realizada'] ? 'text-decoration-line-through text-muted' : '' ?>">
                    <td><?= esc($t['sector_nombre']) ?></td>
                    <td><?= esc($t['descripcion']) ?></td>
                    <td><?= $t['personal_nombre'] ? esc($t['personal_apellido'] . ', ' . $t['personal_nombre']) : '—' ?></td>
                    <td><?= $t['panos'] !== null ? esc($t['panos']) : '—' ?></td>
                    <td class="text-center">
                        <?php if ($puedeGestionar): ?>
                        <form action="<?= base_url('ordenes-trabajo/tarea/toggle/' . $t['id_ot_tarea']) ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-<?= $t['realizada'] ? 'success' : 'secondary' ?>"><i class="bi bi-check-lg"></i></button>
                        </form>
                        <?php else: ?>
                        <?= $t['realizada'] ? '✓' : '—' ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($puedeGestionar): ?>
                        <form action="<?= base_url('ordenes-trabajo/tarea/eliminar/' . $t['id_ot_tarea']) ?>" method="post" class="d-inline" onsubmit="return confirm('¿Eliminar esta tarea?')">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p class="text-muted small mb-3">Sin tareas cargadas.</p>
        <?php endif; ?>

        <?php if ($puedeGestionar && !in_array($ot['estado'], ['cerrada', 'anulada'], true)): ?>
        <form action="<?= base_url('ordenes-trabajo/tarea/guardar/' . $ot['id_ot']) ?>" method="post" class="row g-2 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-3">
                <label class="form-label small mb-1">Sector</label>
                <select name="id_ot_sector" id="selSectorTarea" class="form-select form-select-sm" required>
                    <option value="">-- Elegir --</option>
                    <?php foreach ($sectores as $s): ?>
                    <option value="<?= $s['id_ot_sector'] ?>" data-panos="<?= $s['usa_panos'] ?>"><?= esc($s['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">Descripción</label>
                <input type="text" name="descripcion" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Operario</label>
                <select name="id_personal" class="form-select form-select-sm">
                    <option value="">-- Sin asignar --</option>
                    <?php foreach ($operarios as $op): ?>
                    <option value="<?= $op['id_personal'] ?>"><?= esc($op['apellido'] . ', ' . $op['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1 d-none" id="colPanosTarea">
                <label class="form-label small mb-1">Paños</label>
                <input type="number" name="panos" step="0.01" min="0" class="form-control form-control-sm">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg"></i></button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header fw-semibold">Mano de obra</div>
    <div class="card-body">
        <?php if ($horas): ?>
        <table class="table table-sm">
            <thead class="table-light"><tr><th>Operario</th><th>Especialidad</th><th>Fecha</th><th class="text-end">Horas</th><th class="text-end">$/hora</th><th class="text-end">Importe</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($horas as $h): ?>
                <tr>
                    <td><?= esc($h['personal_apellido'] . ', ' . $h['personal_nombre']) ?></td>
                    <td><?= esc($h['especialidad_nombre']) ?></td>
                    <td><?= date('d/m/Y', strtotime($h['fecha'])) ?></td>
                    <td class="text-end"><?= esc($h['horas']) ?></td>
                    <td class="text-end">$<?= number_format($h['costo_hora'], 2, ',', '.') ?></td>
                    <td class="text-end">$<?= number_format($h['importe'], 2, ',', '.') ?></td>
                    <td>
                        <?php if ($puedeGestionar): ?>
                        <form action="<?= base_url('ordenes-trabajo/hora/eliminar/' . $h['id_ot_hora']) ?>" method="post" class="d-inline" onsubmit="return confirm('¿Eliminar este registro?')">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p class="text-muted small mb-3">Sin horas cargadas.</p>
        <?php endif; ?>

        <?php if ($puedeGestionar && !in_array($ot['estado'], ['cerrada', 'anulada'], true)): ?>
        <form action="<?= base_url('ordenes-trabajo/hora/guardar/' . $ot['id_ot']) ?>" method="post" class="row g-2 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-3">
                <label class="form-label small mb-1">Operario</label>
                <select name="id_personal" class="form-select form-select-sm" required>
                    <option value="">-- Elegir --</option>
                    <?php foreach ($operarios as $op): ?>
                    <option value="<?= $op['id_personal'] ?>"><?= esc($op['apellido'] . ', ' . $op['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Especialidad</label>
                <select name="id_especialidad" class="form-select form-select-sm" required>
                    <option value="">-- Elegir --</option>
                    <?php foreach ($especialidades as $e): ?>
                    <option value="<?= $e['id_especialidad'] ?>"><?= esc($e['nombre']) ?> ($<?= number_format($e['costo_hora'], 2, ',', '.') ?>/h)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Fecha</label>
                <input type="date" name="fecha" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Horas</label>
                <input type="number" name="horas" step="0.01" min="0.01" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Cargar</button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header fw-semibold">Terceros</div>
    <div class="card-body">
        <?php if ($terceros): ?>
        <table class="table table-sm">
            <thead class="table-light"><tr><th>Proveedor</th><th>Descripción</th><th class="text-end">Importe estimado</th><th>OC</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($terceros as $t): ?>
                <tr>
                    <td><?= esc($t['proveedor_nombre']) ?></td>
                    <td><?= esc($t['descripcion']) ?></td>
                    <td class="text-end"><?= $t['importe_estimado'] !== null ? '$' . number_format($t['importe_estimado'], 2, ',', '.') : '—' ?></td>
                    <td>
                        <?php if ($t['id_oc_item']): ?>
                        <?= esc($t['oc_numero']) ?>
                        <?php if ($t['cantidad'] !== null && (float) $t['cantidad_recibida'] >= (float) $t['cantidad']): ?>
                        <span class="badge bg-success">Conforme</span>
                        <?php else: ?>
                        <span class="badge bg-warning text-dark">Pendiente</span>
                        <?php endif; ?>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($puedeGestionar && !$t['id_oc_item']): ?>
                        <form action="<?= base_url('ordenes-trabajo/tercero/eliminar/' . $t['id_ot_tercero']) ?>" method="post" class="d-inline" onsubmit="return confirm('¿Eliminar este tercero?')">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p class="text-muted small mb-3">Sin terceros cargados.</p>
        <?php endif; ?>

        <?php if ($puedeGestionar && !in_array($ot['estado'], ['cerrada', 'anulada'], true)): ?>
        <form action="<?= base_url('ordenes-trabajo/tercero/guardar/' . $ot['id_ot']) ?>" method="post" class="row g-2 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-3">
                <label class="form-label small mb-1">Proveedor</label>
                <select name="id_proveedor" class="form-select form-select-sm" required>
                    <option value="">-- Elegir --</option>
                    <?php foreach ($proveedores as $p): ?>
                    <option value="<?= $p['id_proveedor'] ?>"><?= esc($p['razon_social']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">Descripción</label>
                <input type="text" name="descripcion" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Importe estimado</label>
                <input type="number" name="importe_estimado" step="0.01" min="0" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">N° comprobante</label>
                <input type="text" name="nro_comprobante" class="form-control form-control-sm">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg"></i></button>
            </div>
        </form>
        <p class="text-muted small mt-2 mb-0">Si el tercero necesita una orden de compra, usá "Pedir a Compras" más abajo y después vinculá el ítem desde Compras.</p>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Repuestos (Salidas de stock)</span>
                <?php if (!in_array($ot['estado'], ['cerrada', 'anulada'], true)): ?>
                <a href="<?= base_url('stock/salidas/nuevo?id_orden_trabajo=' . $ot['id_ot']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Salida de stock</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php if ($salidas): ?>
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>N°</th><th>Fecha</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($salidas as $s): ?>
                        <tr>
                            <td><?= esc($s['numero']) ?></td>
                            <td><?= date('d/m/Y', strtotime($s['fecha'])) ?></td>
                            <td><span class="badge <?= $s['estado'] === 'confirmado' ? 'bg-success' : ($s['estado'] === 'anulado' ? 'bg-danger' : 'bg-secondary') ?>"><?= ucfirst($s['estado']) ?></span></td>
                            <td><a href="<?= base_url('stock/salidas/ver/' . $s['id_movimiento']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="text-muted small p-3 mb-0">Sin salidas de stock vinculadas.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Sin stock (Compras)</span>
                <?php if (!in_array($ot['estado'], ['cerrada', 'anulada'], true)): ?>
                <a href="<?= base_url('stock/compras/solicitudes/nuevo?id_orden_trabajo=' . $ot['id_ot']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1"></i>Pedir a Compras</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php if ($solicitudes): ?>
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>N°</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($solicitudes as $s): ?>
                        <tr>
                            <td><?= esc($s['numero']) ?></td>
                            <td><span class="badge bg-secondary"><?= ucfirst($s['estado']) ?></span></td>
                            <td><a href="<?= base_url('stock/compras/solicitudes/ver/' . $s['id_solicitud']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p class="text-muted small p-3 mb-0">Sin solicitudes de compra vinculadas.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($puedeGestionar && in_array($ot['estado'], ['abierta', 'en_ejecucion'], true)): ?>
<div class="modal fade" id="modalCerrarOt" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= base_url('ordenes-trabajo/cerrar/' . $ot['id_ot']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h6 class="modal-title">Cerrar Orden de Trabajo</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small mb-1">Fecha de entrega</label>
                        <input type="datetime-local" name="fecha_entrega" class="form-control form-control-sm" value="<?= date('Y-m-d\TH:i') ?>">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-2">
                            <label class="form-label small mb-1">Km de salida</label>
                            <input type="number" name="km_salida" step="0.01" min="0" class="form-control form-control-sm" value="<?= esc($ot['km_ingreso'] ?? '') ?>">
                        </div>
                        <div class="col-6 mb-2">
                            <label class="form-label small mb-1">Horas de salida</label>
                            <input type="number" name="hs_salida" step="0.01" min="0" class="form-control form-control-sm" value="<?= esc($ot['hs_ingreso'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small mb-1">Motivo del ajuste de lectura <span class="text-muted">(solo si es menor a la última registrada)</span></label>
                        <input type="text" name="motivo_ajuste_lectura" class="form-control form-control-sm">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="facturable_cliente" value="1" id="chkFacturable">
                        <label class="form-check-label small" for="chkFacturable">Facturable al cliente</label>
                    </div>
                    <?php if (!empty($ot['resuelve_servicios'])): ?>
                    <p class="text-muted small mt-2 mb-0">Esta OT resuelve servicios: al cerrar, cada uno toma como nueva base el km/horas de salida y vuelve a vigente.</p>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm">Cerrar OT</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($puedeGestionar && $ot['estado'] !== 'anulada'): ?>
<div class="modal fade" id="modalAnularOt" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= base_url('ordenes-trabajo/anular/' . $ot['id_ot']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h6 class="modal-title">Anular Orden de Trabajo</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label small mb-1">Motivo <span class="text-danger">*</span></label>
                    <textarea name="motivo_anulacion" class="form-control form-control-sm" rows="2" required></textarea>
                    <p class="text-muted small mt-2 mb-0">Si hay Salidas de stock confirmadas de esta OT, hay que anularlas antes desde Stock › Salidas.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm">Anular OT</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (session('rol_activo') === 'administrador' && $ot['estado'] === 'cerrada'): ?>
<div class="modal fade" id="modalReabrirOt" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="<?= base_url('ordenes-trabajo/reabrir/' . $ot['id_ot']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h6 class="modal-title">Reabrir Orden de Trabajo</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label small mb-1">Motivo <span class="text-danger">*</span></label>
                    <textarea name="motivo_reapertura" class="form-control form-control-sm" rows="2" required></textarea>
                    <p class="text-muted small mt-2 mb-0">La OT vuelve a "En ejecución"; la mano de obra ya imputada se anula y se vuelve a imputar al cerrar de nuevo.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-sm">Reabrir OT</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
const selSectorTarea = document.getElementById('selSectorTarea');
const colPanosTarea  = document.getElementById('colPanosTarea');
selSectorTarea?.addEventListener('change', function() {
    const usaPanos = this.selectedOptions[0]?.dataset.panos === '1';
    colPanosTarea.classList.toggle('d-none', !usaPanos);
});
</script>
<?= $this->endSection() ?>
