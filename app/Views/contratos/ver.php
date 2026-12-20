<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<?php
    $hoy    = new DateTime();
    $hasta  = new DateTime($contrato['fecha_hasta']);
    $aviso  = (clone $hoy)->modify('+' . (int)$contrato['dias_aviso'] . ' days');
    if ($hasta < $hoy)        { $vig = 'vencido';    $vigLabel = 'Vencido';    $vigBadge = 'bg-danger'; }
    elseif ($hasta <= $aviso) { $vig = 'por_vencer';  $vigLabel = 'Por vencer'; $vigBadge = 'bg-warning text-dark'; }
    else                       { $vig = 'vigente';     $vigLabel = 'Vigente';    $vigBadge = 'bg-success'; }

    $badgeEstadoOS = [
        'pendiente'    => 'bg-secondary',
        'en_ejecucion' => 'bg-primary',
        'finalizada'   => 'bg-success',
        'anulada'      => 'bg-danger',
    ];
    $labelEstadoOS = [
        'pendiente'    => 'Pendiente',
        'en_ejecucion' => 'En ejecución',
        'finalizada'   => 'Finalizada',
        'anulada'      => 'Anulada',
    ];

    $badgeEstadoDocReq = [
        'vigente'    => 'bg-success',
        'por_vencer' => 'bg-warning text-dark',
        'vencido'    => 'bg-danger',
        'faltante'   => 'bg-secondary',
    ];
    $labelEstadoDocReq = [
        'vigente'    => 'Vigente',
        'por_vencer' => 'Por vencer',
        'vencido'    => 'Vencido',
        'faltante'   => 'Faltante',
    ];
    $labelTitularTipo = [
        'vehiculo' => 'Vehículo',
        'personal' => 'Personal',
        'empresa'  => 'Empresa',
    ];
    // Agrupación de la tabla de documentación requerida: mismo orden que la
    // maqueta (Empresa / Choferes / Vehículos), con "Choferes" en vez de
    // "Personal" porque en este contexto siempre se trata de choferes.
    $labelTitularGrupo = [
        'empresa'  => 'Empresa',
        'personal' => 'Choferes',
        'vehiculo' => 'Vehículos',
    ];

    $tiposPorTitular = ['vehiculo' => [], 'personal' => [], 'empresa' => []];
    foreach ($tiposDoc as $t) {
        $tiposPorTitular[$t['titular_tipo']][] = $t;
    }

    $itemsPorGrupo = ['empresa' => [], 'personal' => [], 'vehiculo' => []];
    foreach ($itemsRequeridos as $it) {
        $itemsPorGrupo[$it['titular_tipo']][] = $it;
    }
?>

<div class="mb-3">
    <a href="<?= base_url('contratos') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver al listado
    </a>
</div>

<div class="row g-3">
    <!-- Datos del contrato -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Datos del Contrato</div>
            <div class="card-body">
                <table class="table table-borderless mb-0" style="font-size:0.88rem">
                    <tr><th class="text-muted" style="width:45%">Cliente</th><td><strong><?= esc($contrato['razon_social']) ?></strong></td></tr>
                    <tr><th class="text-muted">Denominación</th><td><?= esc($contrato['denominacion']) ?></td></tr>
                    <tr><th class="text-muted">Desde</th><td><?= date('d/m/Y', strtotime($contrato['fecha_desde'])) ?></td></tr>
                    <tr><th class="text-muted">Hasta</th><td><?= date('d/m/Y', strtotime($contrato['fecha_hasta'])) ?></td></tr>
                    <tr><th class="text-muted">Días de aviso</th><td><?= (int) $contrato['dias_aviso'] ?></td></tr>
                    <tr><th class="text-muted">Vigencia</th><td><span class="badge <?= $vigBadge ?>"><?= $vigLabel ?></span></td></tr>
                    <?php if (!empty($contrato['descripcion'])): ?>
                    <tr>
                        <th class="text-muted">Descripción</th>
                        <td style="font-size:0.82rem"><?= nl2br(esc($contrato['descripcion'])) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
                <hr>
                <a href="<?= base_url('contratos/editar/' . $contrato['id_contrato']) ?>" class="btn btn-warning btn-sm w-100">
                    <i class="bi bi-pencil me-1"></i>Editar Contrato
                </a>
            </div>
        </div>

        <!-- Adjuntos -->
        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-paperclip me-2"></i>Adjuntos</div>
            <div class="card-body">
                <?php if (empty($archivos)): ?>
                <div class="text-muted text-center py-2" style="font-size:0.85rem">Sin archivos adjuntos.</div>
                <?php else: ?>
                <ul class="list-group list-group-flush mb-3">
                    <?php foreach ($archivos as $a): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <a href="<?= base_url('contratos/ver-archivo/' . $a['idarchivo']) ?>" target="_blank" class="text-decoration-none text-truncate" style="max-width:70%" title="<?= esc($a['nombre_original']) ?>">
                            <i class="bi bi-file-earmark-pdf text-danger me-1"></i><?= esc($a['nombre_original']) ?>
                        </a>
                        <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                           data-url="<?= base_url('contratos/eliminar-archivo/' . $a['idarchivo']) ?>"
                           data-mensaje="¿Eliminar este archivo?">
                            <i class="bi bi-trash"></i>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                <form action="<?= base_url('contratos/subir-archivo/' . $contrato['id_contrato']) ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="input-group input-group-sm">
                        <input type="file" name="archivo" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                        <button type="submit" class="btn btn-outline-primary"><i class="bi bi-upload"></i></button>
                    </div>
                    <div class="form-text">JPG, PNG o PDF, hasta 10 MB.</div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tabs: Órdenes de Servicio / Documentación requerida / Estado documental -->
    <div class="col-lg-8">
        <ul class="nav nav-tabs" id="tabsContrato" role="tablist">
            <li class="nav-item" role="presentation">
                <button id="navTabOS" class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabOS" type="button">
                    <i class="bi bi-clipboard-check me-1"></i>Órdenes de Servicio <span class="badge bg-secondary ms-1"><?= count($ordenes) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button id="navTabDocReq" class="nav-link" data-bs-toggle="tab" data-bs-target="#tabDocReq" type="button">
                    <i class="bi bi-file-earmark-check me-1"></i>Documentación requerida <span class="badge bg-secondary ms-1"><?= count($itemsRequeridos) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button id="navTabEstadoDoc" class="nav-link" data-bs-toggle="tab" data-bs-target="#tabEstadoDoc" type="button">
                    <i class="bi bi-ui-checks me-1"></i>Estado documental
                </button>
            </li>
        </ul>

        <div class="tab-content">

        <!-- ── Tab: Órdenes de Servicio ── -->
        <div class="tab-pane fade show active" id="tabOS" role="tabpanel">
        <div class="card border-top-0 rounded-top-0">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Órdenes de Servicio del Contrato</span>
                <a href="<?= base_url('ordenes-servicio/nuevo/' . $contrato['id_contrato']) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Nueva Orden de Servicio
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($ordenes)): ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-clipboard-x fs-1 d-block mb-2"></i>
                    Sin órdenes de servicio registradas.
                </div>
                <?php else: ?>
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tipo</th>
                            <th>Inicio</th>
                            <th>Fin previsto</th>
                            <th>Chofer</th>
                            <th>Vehículo</th>
                            <th>Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ordenes as $os): ?>
                        <tr>
                            <td><?= esc($os['tipo_denominacion']) ?></td>
                            <td><?= date('d/m/Y', strtotime($os['fecha_inicio_prevista'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($os['fecha_fin_prevista'])) ?></td>
                            <td><?= esc($os['chofer_apellido'] . ', ' . $os['chofer_nombre']) ?></td>
                            <td><?= esc($os['equipo_codigo']) ?><?= $os['equipo_dominio'] ? ' · ' . esc($os['equipo_dominio']) : '' ?></td>
                            <td><span class="badge <?= $badgeEstadoOS[$os['estado']] ?>"><?= $labelEstadoOS[$os['estado']] ?></span></td>
                            <td class="text-end">
                                <a href="<?= base_url('ordenes-servicio/editar/' . $os['id_orden_servicio']) ?>" class="btn btn-sm btn-outline-warning" title="Ver / Editar">
                                    <i class="bi bi-pencil"></i>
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
        <!-- ── fin Tab: Órdenes de Servicio ── -->

        <!-- ── Tab: Documentación requerida ── -->
        <div class="tab-pane fade" id="tabDocReq" role="tabpanel">
        <div class="card border-top-0 rounded-top-0">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <?php if (!empty($plantillas)): ?>
                <form action="<?= base_url('contratos/aplicar-plantilla/' . $contrato['id_contrato']) ?>" method="post" class="d-flex gap-2">
                    <?= csrf_field() ?>
                    <select name="id_plantilla" class="form-select form-select-sm" required style="min-width:200px">
                        <option value="">-- Elegir plantilla --</option>
                        <?php foreach ($plantillas as $p): ?>
                        <option value="<?= $p['id_plantilla'] ?>"><?= esc($p['nombre']) ?> (<?= $p['total_items'] ?> ítems)</option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-outline-primary btn-sm text-nowrap">
                        <i class="bi bi-magic me-1"></i>Aplicar plantilla
                    </button>
                </form>
                <?php else: ?>
                <span></span>
                <?php endif; ?>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAgregarDoc">
                    <i class="bi bi-plus-lg me-1"></i>Agregar documento
                </button>
            </div>
            <div class="card-body">
                <?php if (empty($itemsRequeridos)): ?>
                <div class="text-center text-muted py-4">
                    <i class="bi bi-file-earmark-check fs-1 d-block mb-2"></i>
                    Sin documentación requerida configurada todavía.
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0" style="font-size:0.85rem">
                        <thead class="table-light">
                            <tr>
                                <th style="width:100px">Titular</th>
                                <th>Tipo de documento</th>
                                <th style="width:160px">Perfil</th>
                                <th class="text-center" style="width:90px">Obligatorio</th>
                                <th class="text-end" style="width:50px"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($labelTitularGrupo as $tt => $labelGrupo): ?>
                                <?php if (empty($itemsPorGrupo[$tt])) continue; ?>
                                <tr class="table-light">
                                    <td colspan="5" class="fw-semibold"><?= $labelGrupo ?></td>
                                </tr>
                                <?php foreach ($itemsPorGrupo[$tt] as $it): ?>
                                <tr>
                                    <td></td>
                                    <td>
                                        <?= esc($it['tipo_descripcion']) ?>
                                        <?php if (($it['origen'] ?? 'manual') === 'manual'): ?>
                                        <span class="badge bg-light text-muted border ms-1" style="font-weight:400;font-size:0.68rem">agregado a mano</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $it['perfil_descripcion'] ? esc($it['perfil_descripcion']) : '<span class="text-muted">—</span>' ?></td>
                                    <td class="text-center">
                                        <?= $it['obligatorio']
                                            ? '<i class="bi bi-check-square-fill text-primary"></i>'
                                            : '<i class="bi bi-square text-muted"></i>' ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Quitar"
                                           data-url="<?= base_url('contratos/quitar-documento/' . $it['id_contrato_documento']) ?>"
                                           data-mensaje="¿Quitar este ítem de la documentación requerida?">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <div class="alert alert-warning py-2 px-3 mt-3 mb-0" style="font-size:0.8rem">
                    <i class="bi bi-info-circle me-1"></i>Aplicar una plantilla agrega los ítems que falten; los que ya están no se duplican.
                </div>
            </div>
        </div>
        </div>
        <!-- ── fin Tab: Documentación requerida ── -->

        <!-- Modal: Agregar documento -->
        <div class="modal fade" id="modalAgregarDoc" tabindex="-1">
            <div class="modal-dialog">
                <form action="<?= base_url('contratos/agregar-documento/' . $contrato['id_contrato']) ?>" method="post" class="modal-content">
                    <?= csrf_field() ?>
                    <div class="modal-header">
                        <h6 class="modal-title"><i class="bi bi-plus-circle me-1"></i>Agregar documento requerido</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small mb-1">Tipo de documentación</label>
                            <select name="idtipodocumentacion" class="form-select form-select-sm" required>
                                <option value="">-- Seleccionar --</option>
                                <?php foreach ($labelTitularTipo as $tt => $label): ?>
                                    <?php if (!empty($tiposPorTitular[$tt])): ?>
                                    <optgroup label="<?= $label ?>">
                                        <?php foreach ($tiposPorTitular[$tt] as $t): ?>
                                        <option value="<?= $t['idtipodocumentacion'] ?>"><?= esc($t['descripcion']) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small mb-1">Perfil (solo para ítems de personal)</label>
                            <select name="id_perfil" class="form-select form-select-sm">
                                <option value="">-- Cualquiera --</option>
                                <?php foreach ($perfiles as $p): ?>
                                <option value="<?= $p['id_perfil'] ?>"><?= esc($p['descripcion']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" name="obligatorio" value="1" class="form-check-input" id="chkObligatorio" checked>
                            <label class="form-check-label" for="chkObligatorio">Obligatorio</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Agregar</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ── Tab: Estado documental ── -->
        <div class="tab-pane fade" id="tabEstadoDoc" role="tabpanel">
        <div class="card border-top-0 rounded-top-0">
            <div class="card-body">

                <?php if (!$estadoDocumental['empresa'] && empty($estadoDocumental['personal']) && empty($estadoDocumental['vehiculos'])): ?>
                <div class="text-center text-muted py-4">
                    <i class="bi bi-ui-checks fs-1 d-block mb-2"></i>
                    No hay titulares vigentes (empresa configurada, choferes o vehículos con órdenes pendientes/en ejecución).
                </div>
                <?php else: ?>

                <?php
                    $totalChoferes        = count($estadoDocumental['personal']);
                    $choferesHabilitados  = count(array_filter($estadoDocumental['personal'], fn($p) => $p['habilitado']));
                    $totalVehiculos       = count($estadoDocumental['vehiculos']);
                    $vehiculosConVencidos = count(array_filter($estadoDocumental['vehiculos'], fn($v) => count(array_filter($v['detalle'], fn($d) => $d['estado'] === 'vencido')) > 0));
                ?>

                <!-- Semáforo -->
                <div class="row g-2 mb-4">
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center h-100">
                            <div class="text-muted text-uppercase mb-1" style="font-size:0.72rem;letter-spacing:0.5px">Empresa</div>
                            <?php if ($estadoDocumental['empresa']): ?>
                            <span class="badge <?= $estadoDocumental['empresa']['habilitado'] ? 'bg-success' : 'bg-danger' ?>" style="font-size:0.85rem">
                                <?= $estadoDocumental['empresa']['habilitado'] ? 'Habilitado' : 'No habilitado' ?>
                            </span>
                            <?php else: ?>
                            <span class="badge bg-secondary" style="font-size:0.85rem">No configurada</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center h-100">
                            <div class="text-muted text-uppercase mb-1" style="font-size:0.72rem;letter-spacing:0.5px">Choferes habilitados</div>
                            <div class="fw-semibold fs-5 <?= ($totalChoferes && $choferesHabilitados < $totalChoferes) ? 'text-danger' : 'text-success' ?>">
                                <?= $choferesHabilitados ?> de <?= $totalChoferes ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded p-3 text-center h-100">
                            <div class="text-muted text-uppercase mb-1" style="font-size:0.72rem;letter-spacing:0.5px">Vehículos con documentos vencidos</div>
                            <div class="fw-semibold fs-5 <?= $vehiculosConVencidos > 0 ? 'text-danger' : 'text-success' ?>">
                                <?= $vehiculosConVencidos ?> de <?= $totalVehiculos ?>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($estadoDocumental['empresa']): ?>
                <?php $emp = $estadoDocumental['empresa']; ?>
                <div class="mb-4">
                    <div class="fw-semibold mb-2"><i class="bi bi-building me-1 text-primary"></i>Documentación de la empresa: <?= esc($emp['empresa']['razon_social'] ?? '—') ?></div>
                    <?= view('contratos/_tabla_estado_doc', ['detalle' => $emp['detalle'], 'badgeEstadoDocReq' => $badgeEstadoDocReq, 'labelEstadoDocReq' => $labelEstadoDocReq]) ?>
                </div>
                <?php endif; ?>

                <?php if (!empty($estadoDocumental['personal'])): ?>
                <div class="fw-semibold mb-2"><i class="bi bi-people me-1 text-primary"></i>Choferes con servicios pendientes o en ejecución</div>
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-bordered table-hover mb-0 align-middle" style="font-size:0.82rem">
                        <thead class="table-light">
                            <tr>
                                <th>Chofer</th>
                                <th>Perfil</th>
                                <?php foreach ($estadoDocumental['columnasPersonal'] as $col): ?>
                                <th class="text-center"><?= esc($col['tipo_descripcion']) ?></th>
                                <?php endforeach; ?>
                                <th class="text-center">Resultado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($estadoDocumental['personal'] as $per): ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($per['personal']['apellido'] . ', ' . $per['personal']['nombre']) ?></td>
                                <td><?= esc($per['perfiles']) ?></td>
                                <?php foreach ($per['detalle'] as $d): ?>
                                <td class="text-center">
                                    <?php if ($d['estado'] === 'no_aplica'): ?>
                                    <span class="text-muted" style="font-size:0.78rem">no aplica</span>
                                    <?php else: ?>
                                    <span class="badge <?= $badgeEstadoDocReq[$d['estado']] ?? 'bg-secondary' ?>"><?= $labelEstadoDocReq[$d['estado']] ?? ucfirst($d['estado']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <?php endforeach; ?>
                                <td class="text-center">
                                    <span class="badge <?= $per['habilitado'] ? 'bg-success' : 'bg-danger' ?>">
                                        <?= $per['habilitado'] ? 'Habilitado' : 'No habilitado' ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <?php if (!empty($estadoDocumental['vehiculos'])): ?>
                <div class="fw-semibold mb-2"><i class="bi bi-truck me-1 text-primary"></i>Vehículos</div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-hover mb-0 align-middle" style="font-size:0.82rem">
                        <thead class="table-light">
                            <tr>
                                <th>Vehículo</th>
                                <?php foreach ($estadoDocumental['columnasVehiculo'] as $col): ?>
                                <th class="text-center"><?= esc($col['tipo_descripcion']) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($estadoDocumental['vehiculos'] as $veh): ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($veh['equipo']['codigo']) ?><?= $veh['equipo']['dominio'] ? ' · ' . esc($veh['equipo']['dominio']) : '' ?></td>
                                <?php foreach ($veh['detalle'] as $d): ?>
                                <td class="text-center">
                                    <span class="badge <?= $badgeEstadoDocReq[$d['estado']] ?? 'bg-secondary' ?>"><?= $labelEstadoDocReq[$d['estado']] ?? ucfirst($d['estado']) ?></span>
                                </td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <?php endif; ?>

            </div>
        </div>
        </div>
        <!-- ── fin Tab: Estado documental ── -->

        </div>
    </div>
</div>

<?= $this->endSection() ?>
