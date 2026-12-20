<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="mb-3">
    <a href="<?= base_url('equipos') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Volver al listado
    </a>
</div>

<div class="row g-3 mb-3">
    <!-- Datos del equipo -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Datos del Equipo</div>
            <div class="card-body">
                <table class="table table-borderless mb-0" style="font-size:0.88rem">
                    <tr><th class="text-muted" style="width:45%">Codigo</th><td><strong><?= esc($equipo['codigo']) ?></strong></td></tr>
                    <?php if (!empty($equipo['dominio'])): ?>
                    <tr><th class="text-muted">Dominio / Patente</th><td><strong><?= esc($equipo['dominio']) ?></strong></td></tr>
                    <?php endif; ?>
                    <?php if (!empty($equipo['numero_serie'])): ?>
                    <tr><th class="text-muted">N° de Serie</th><td><?= esc($equipo['numero_serie']) ?></td></tr>
                    <?php endif; ?>
                    <tr><th class="text-muted">Descripcion</th><td><?= esc($equipo['descripcion']) ?></td></tr>
                    <tr><th class="text-muted">Marca</th><td><?= esc($equipo['marca_nombre'] ?? '—') ?></td></tr>
                    <tr><th class="text-muted">Modelo</th><td><?= esc($equipo['modelo']) ?></td></tr>
                    <?php if (!empty($equipo['fecha_ingreso'])): ?>
                    <tr><th class="text-muted">Fecha Ingreso</th><td><?= date('d/m/Y', strtotime($equipo['fecha_ingreso'])) ?></td></tr>
                    <?php endif; ?>
                    <?php if (!empty($equipo['fecha_garantia'])): ?>
                    <tr>
                        <th class="text-muted">Garantia hasta</th>
                        <td>
                            <?php
                                $hoyG = new DateTime();
                                $gDate = new DateTime($equipo['fecha_garantia']);
                                $garVencida = $gDate < $hoyG;
                            ?>
                            <span class="<?= $garVencida ? 'text-danger' : 'text-success' ?> fw-semibold">
                                <i class="bi bi-<?= $garVencida ? 'x' : 'check' ?>-circle me-1"></i>
                                <?= date('d/m/Y', strtotime($equipo['fecha_garantia'])) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <th class="text-muted">Estado</th>
                        <td>
                            <?php if ($equipo['estado']): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactivo</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr><th class="text-muted">Fecha Alta</th><td><?= date('d/m/Y H:i', strtotime($equipo['fecha_alta'])) ?></td></tr>
                    <?php if (!empty($equipo['descripcion_tecnica'])): ?>
                    <tr>
                        <th class="text-muted">Desc. Tecnica</th>
                        <td style="font-size:0.82rem"><?= nl2br(esc($equipo['descripcion_tecnica'])) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
                <hr>
                <a href="<?= base_url('equipos/editar/'.$equipo['id_equipo']) ?>" class="btn btn-warning btn-sm w-100">
                    <i class="bi bi-pencil me-1"></i>Editar Equipo
                </a>
            </div>
        </div>
    </div>

    <!-- Estadisticas rapidas -->
    <div class="col-lg-8">
        <?php
            $hoyObj = new DateTime();
            $totalComp = count($componentes);
            $vencidosComp = 0; $totalCerts = 0; $certsVenc = 0;
            foreach ($componentes as $c) {
                $v = new DateTime($c['fecha_vencimiento']);
                if ($v < $hoyObj) $vencidosComp++;
                $certs = $certificadosPorComponente[$c['id_componente']] ?? [];
                $totalCerts += count($certs);
                foreach ($certs as $cert) {
                    $vc = new DateTime($cert['fecha_vencimiento']);
                    if ($vc < $hoyObj) $certsVenc++;
                }
            }

            $totalDocs = count($documentaciones);
            $docsVenc  = 0;
            foreach ($documentaciones as $d) {
                if ($d['estado'] === 'vencido') $docsVenc++;
            }

            $totalServ = count($servicios);
            $servVenc  = 0;
            foreach ($servicios as $s) {
                if ($s['estado'] === 'vencido') $servVenc++;
            }

            $badgeEstadoDoc = [
                'vigente'       => 'bg-success',
                'por_vencer'    => 'bg-warning text-dark',
                'vencido'       => 'bg-danger',
                'deshabilitado' => 'bg-secondary',
            ];
            $labelEstadoDoc = [
                'vigente'       => 'Vigente',
                'por_vencer'    => 'Por vencer',
                'vencido'       => 'Vencido',
                'deshabilitado' => 'Deshabilitado',
            ];
            $badgeEstadoServ = [
                'vigente' => 'bg-success',
                'alerta'  => 'bg-warning text-dark',
                'vencido' => 'bg-danger',
            ];
        ?>
        <div class="row g-2 mb-3">
            <div class="col-6 col-lg-4">
                <div class="stat-card text-center py-3 stat-card-click" style="background:linear-gradient(135deg,#1a3a5c,#2563eb)" onclick="irATabEquipo('navTabAcc')">
                    <div style="font-size:1.6rem;font-weight:700"><?= $totalComp ?></div>
                    <div style="font-size:0.72rem;opacity:0.8">Accesorios</div>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="stat-card text-center py-3 stat-card-click" style="background:linear-gradient(135deg,#6d28d9,#a78bfa)" onclick="irATabEquipo('navTabAcc')">
                    <div style="font-size:1.6rem;font-weight:700"><?= $totalCerts ?></div>
                    <div style="font-size:0.72rem;opacity:0.8">Certificados <?= $certsVenc > 0 ? "({$certsVenc} venc.)" : '' ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="stat-card text-center py-3 stat-card-click" style="background:linear-gradient(135deg,<?= ($vencidosComp + $certsVenc) > 0 ? '#991b1b,#ef4444' : '#15803d,#22c55e' ?>)" onclick="irATabEquipo('navTabAcc')">
                    <div style="font-size:1.6rem;font-weight:700"><?= $vencidosComp + $certsVenc ?></div>
                    <div style="font-size:0.72rem;opacity:0.8">Vencidos (acc. + cert.)</div>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="stat-card text-center py-3 stat-card-click" style="background:linear-gradient(135deg,#0f766e,#14b8a6)" onclick="irATabEquipo('navTabDoc')">
                    <div style="font-size:1.6rem;font-weight:700"><?= $totalDocs ?></div>
                    <div style="font-size:0.72rem;opacity:0.8">Documentación <?= $docsVenc > 0 ? "({$docsVenc} venc.)" : '' ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="stat-card text-center py-3 stat-card-click" style="background:linear-gradient(135deg,#b45309,#f59e0b)" onclick="irATabEquipo('navTabServ')">
                    <div style="font-size:1.6rem;font-weight:700"><?= $totalServ ?></div>
                    <div style="font-size:0.72rem;opacity:0.8">Servicios <?= $servVenc > 0 ? "({$servVenc} venc.)" : '' ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="stat-card text-center py-3 stat-card-click" style="background:linear-gradient(135deg,<?= ($docsVenc + $servVenc) > 0 ? '#991b1b,#ef4444' : '#15803d,#22c55e' ?>)" onclick="irATabEquipo('<?= $docsVenc >= $servVenc ? 'navTabDoc' : 'navTabServ' ?>')">
                    <div style="font-size:1.6rem;font-weight:700"><?= $docsVenc + $servVenc ?></div>
                    <div style="font-size:0.72rem;opacity:0.8">Vencidos (doc. + serv.)</div>
                </div>
            </div>
        </div>

        <!-- Tabs: Accesorios / Documentación / Servicios -->
        <ul class="nav nav-tabs" id="tabsEquipo" role="tablist">
            <li class="nav-item" role="presentation">
                <button id="navTabAcc" class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabAcc" type="button">
                    <i class="bi bi-gear-wide-connected me-1"></i>Accesorios <span class="badge bg-secondary ms-1"><?= $totalComp ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button id="navTabDoc" class="nav-link" data-bs-toggle="tab" data-bs-target="#tabDoc" type="button">
                    <i class="bi bi-file-earmark-text me-1"></i>Documentación <span class="badge bg-secondary ms-1"><?= $totalDocs ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button id="navTabServ" class="nav-link" data-bs-toggle="tab" data-bs-target="#tabServ" type="button">
                    <i class="bi bi-tools me-1"></i>Servicios <span class="badge bg-secondary ms-1"><?= $totalServ ?></span>
                </button>
            </li>
        </ul>

        <div class="tab-content">

        <!-- ── Tab: Accesorios en acordion ── -->
        <div class="tab-pane fade show active" id="tabAcc" role="tabpanel">
        <div class="card border-top-0 rounded-top-0">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Accesorios / Componentes del Equipo</span>
                <a href="<?= base_url('componentes/nuevo/'.$equipo['id_equipo']) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Agregar Accesorio / Componente
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($componentes)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-gear-wide-connected fs-1 d-block mb-2"></i>
                        Sin accesorios registrados.
                        <div class="mt-2">
                            <a href="<?= base_url('componentes/nuevo/'.$equipo['id_equipo']) ?>" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus-lg me-1"></i>Agregar primero
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                <div class="accordion accordion-flush" id="accordionAccesorios">
                <?php foreach ($componentes as $idx => $c): ?>
                <?php
                    $venc    = new DateTime($c['fecha_vencimiento']);
                    $diff    = (int)$hoyObj->diff($venc)->days;
                    $vencido = $venc < $hoyObj;
                    $proximo = !$vencido && $diff <= 30;
                    $certs   = $certificadosPorComponente[$c['id_componente']] ?? [];
                    $certVencCnt = 0; $certProxCnt = 0;
                    foreach ($certs as $cert) {
                        $vc = new DateTime($cert['fecha_vencimiento']);
                        $dv = (int)$hoyObj->diff($vc)->days;
                        if ($vc < $hoyObj) $certVencCnt++;
                        elseif ($dv <= 30) $certProxCnt++;
                    }
                ?>
                <div class="accordion-item border-0 border-bottom">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed py-2 px-3"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#acc<?= $c['id_componente'] ?>">
                            <div class="d-flex align-items-center gap-2 w-100 flex-wrap">
                                <div class="text-start">
                                    <div class="fw-semibold" style="font-size:0.92rem">
                                        <?= esc($c['descripcion'] ?: ('Accesorio #' . $c['id_componente'])) ?>
                                        <?php if (!empty($c['codigo_trazabilidad'])): ?>
                                        <span class="badge bg-light text-dark border ms-1" style="font-weight:400"><?= esc($c['codigo_trazabilidad']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-muted" style="font-size:0.72rem">
                                        <?= esc($c['tipo_nombre'] ?? '—') ?> · <?= esc($c['seccion_nombre'] ?? '—') ?>
                                        <?= !empty($c['lugar']) ? ' · ' . esc($c['lugar']) : '' ?>
                                    </div>
                                </div>
                                <span class="ms-auto me-3" style="font-size:0.82rem">
                                    Acc. vence:
                                    <?php if ($vencido): ?>
                                        <span class="text-danger fw-semibold"><i class="bi bi-x-circle me-1"></i><?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></span>
                                    <?php elseif ($proximo): ?>
                                        <span class="text-warning fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i><?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></span>
                                    <?php else: ?>
                                        <span class="text-success"><?= date('d/m/Y', strtotime($c['fecha_vencimiento'])) ?></span>
                                    <?php endif; ?>
                                </span>
                                <?php if ($certVencCnt > 0): ?>
                                    <span class="badge bg-danger"><i class="bi bi-patch-check me-1"></i><?= $certVencCnt ?> cert. vencido<?= $certVencCnt > 1 ? 's' : '' ?></span>
                                <?php elseif ($certProxCnt > 0): ?>
                                    <span class="badge bg-warning text-dark"><i class="bi bi-patch-check me-1"></i><?= $certProxCnt ?> por vencer</span>
                                <?php elseif (count($certs) > 0): ?>
                                    <span class="badge bg-success"><i class="bi bi-patch-check me-1"></i><?= count($certs) ?> cert.</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><i class="bi bi-patch-check me-1"></i>Sin cert.</span>
                                <?php endif; ?>
                            </div>
                        </button>
                    </h2>
                    <div id="acc<?= $c['id_componente'] ?>"
                         class="accordion-collapse collapse"
                         data-bs-parent="#accordionAccesorios">
                        <div class="accordion-body p-3 bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="text-muted text-uppercase fw-semibold" style="font-size:0.7rem;letter-spacing:0.5px">
                                    Acciones sobre este accesorio
                                </div>
                                <a href="#"
                                   class="btn btn-sm btn-outline-danger btn-eliminar"
                                   data-url="<?= base_url('componentes/eliminar/'.$c['id_componente']) ?>"
                                   data-mensaje="¿Eliminar este accesorio y sus certificados? Esta acción no se puede deshacer.">
                                    <i class="bi bi-trash me-1"></i>Eliminar accesorio
                                </a>
                            </div>
                            <div class="d-flex gap-2 mb-3 flex-wrap">
                                <a href="<?= base_url('componentes/editar/'.$c['id_componente']) ?>"
                                   class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-pencil me-1"></i>Editar datos del accesorio
                                </a>
                                <a href="<?= base_url('certificados/nuevo/'.$c['id_componente']) ?>"
                                   class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-plus-circle me-1"></i>Nuevo Certificado
                                </a>
                                <a href="<?= base_url('certificados/componente/'.$c['id_componente']) ?>"
                                   class="btn btn-sm btn-outline-info">
                                    <i class="bi bi-patch-check me-1"></i>Ver todos los cert.
                                </a>
                            </div>

                            <hr class="my-2">

                            <div class="fw-semibold mb-2" style="font-size:0.85rem">
                                <i class="bi bi-patch-check me-1 text-primary"></i>Certificados de este accesorio
                            </div>

                            <?php if (empty($certs)): ?>
                                <div class="text-muted" style="font-size:0.83rem">
                                    <i class="bi bi-info-circle me-1"></i>Sin certificados.
                                    <a href="<?= base_url('certificados/nuevo/'.$c['id_componente']) ?>">Registrar ahora</a>
                                </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered bg-white mb-0" style="font-size:0.82rem">
                                    <thead class="table-light">
                                        <tr>
                                            <th>N° Certificado</th>
                                            <th>Entidad Certificadora</th>
                                            <th>Emision</th>
                                            <th>Vencimiento</th>
                                            <th>Estado</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($certs as $cert): ?>
                                    <?php
                                        $vc  = new DateTime($cert['fecha_vencimiento']);
                                        $dvc = (int)$hoyObj->diff($vc)->days;
                                        $cV  = $vc < $hoyObj;
                                        $cP  = !$cV && $dvc <= 30;
                                    ?>
                                    <tr>
                                        <td class="fw-semibold"><?= esc($cert['numero_certificado']) ?></td>
                                        <td><?= esc($cert['entidad_certificadora']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($cert['fecha_emision'])) ?></td>
                                        <td>
                                            <?php if ($cV): ?>
                                                <span class="text-danger fw-semibold">
                                                    <i class="bi bi-x-circle me-1"></i><?= date('d/m/Y', strtotime($cert['fecha_vencimiento'])) ?>
                                                </span>
                                            <?php elseif ($cP): ?>
                                                <span class="text-warning fw-semibold">
                                                    <i class="bi bi-exclamation-triangle me-1"></i><?= date('d/m/Y', strtotime($cert['fecha_vencimiento'])) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-success"><?= date('d/m/Y', strtotime($cert['fecha_vencimiento'])) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($cV): ?>
                                                <span class="badge bg-danger">Vencido</span>
                                            <?php elseif ($cP): ?>
                                                <span class="badge bg-warning text-dark">Por vencer</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Vigente</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-nowrap">
                                            <a href="<?= base_url('certificados/editar/'.$cert['id_certificado']) ?>"
                                               class="btn btn-sm btn-outline-warning py-0 px-1" title="Editar">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="#"
                                               class="btn btn-sm btn-outline-danger py-0 px-1 btn-eliminar" title="Eliminar"
                                               data-url="<?= base_url('certificados/eliminar/'.$cert['id_certificado']) ?>"
                                               data-mensaje="¿Eliminar este certificado?">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        </div>
        <!-- ── fin Tab: Accesorios ── -->

        <!-- ── Tab: Documentación ── -->
        <div class="tab-pane fade" id="tabDoc" role="tabpanel">
        <div class="card border-top-0 rounded-top-0">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Documentación del Equipo</span>
                <a href="<?= base_url('documentaciones/nuevo/'.$equipo['id_equipo']) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Nueva Documentación
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($documentaciones)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-file-earmark-text fs-1 d-block mb-2"></i>
                        Sin documentación registrada.
                        <div class="mt-2">
                            <a href="<?= base_url('documentaciones/nuevo/'.$equipo['id_equipo']) ?>" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus-lg me-1"></i>Agregar primera
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0" style="font-size:0.85rem">
                        <thead class="table-light">
                            <tr>
                                <th>Tipo</th>
                                <th>Descripción</th>
                                <th>Fecha</th>
                                <th>Vencimiento</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($documentaciones as $d): ?>
                        <tr>
                            <td>
                                <span class="badge bg-light text-dark border"><?= esc($d['tipo_codigo']) ?></span>
                                <div class="text-muted small"><?= esc($d['tipo_descripcion']) ?></div>
                            </td>
                            <td><?= esc(mb_strimwidth($d['descripcion'] ?? '—', 0, 50, '…')) ?></td>
                            <td><?= $d['fecha'] ? date('d/m/Y', strtotime($d['fecha'])) : '—' ?></td>
                            <td><?= $d['fecha_vencimiento'] ? date('d/m/Y', strtotime($d['fecha_vencimiento'])) : '<span class="text-muted">—</span>' ?></td>
                            <td><span class="badge <?= $badgeEstadoDoc[$d['estado']] ?? 'bg-secondary' ?>"><?= $labelEstadoDoc[$d['estado']] ?? ucfirst($d['estado']) ?></span></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= base_url('documentaciones/archivos/'.$d['iddocumentacion']) ?>"
                                   class="btn btn-sm btn-outline-secondary" title="Archivos">
                                    <i class="bi bi-paperclip"></i>
                                </a>
                                <a href="<?= base_url('documentaciones/editar/'.$d['iddocumentacion']) ?>"
                                   class="btn btn-sm btn-outline-warning" title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="#"
                                   class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                                   data-url="<?= base_url('documentaciones/eliminar/'.$d['iddocumentacion']) ?>"
                                   data-mensaje="¿Eliminar esta documentación y sus archivos?">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        </div>
        <!-- ── fin Tab: Documentación ── -->

        <!-- ── Tab: Servicios ── -->
        <div class="tab-pane fade" id="tabServ" role="tabpanel">
        <div class="card border-top-0 rounded-top-0">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Servicios de Mantenimiento del Equipo</span>
                <a href="<?= base_url('servicios/nuevo/'.$equipo['id_equipo']) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Nuevo Servicio
                </a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($servicios)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-tools fs-1 d-block mb-2"></i>
                        Sin servicios de mantenimiento registrados.
                        <div class="mt-2">
                            <a href="<?= base_url('servicios/nuevo/'.$equipo['id_equipo']) ?>" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus-lg me-1"></i>Agregar primero
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0" style="font-size:0.85rem">
                        <thead class="table-light">
                            <tr>
                                <th>Descripción</th>
                                <th>Categoría</th>
                                <th>Tipo</th>
                                <th>Próximo</th>
                                <th>Restante / Vencido</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($servicios as $s): ?>
                        <?php
                            $restante = $s['restante'];
                            if ($restante['valor'] === null) {
                                $restanteHtml = '<span class="text-muted">—</span>';
                            } elseif ($restante['valor'] < 0) {
                                $restanteHtml = '<span class="text-danger fw-semibold">+' . number_format(abs($restante['valor']), 0, ',', '.') . ' ' . $restante['unidad'] . ' pasados</span>';
                            } else {
                                $restanteHtml = number_format($restante['valor'], 0, ',', '.') . ' ' . $restante['unidad'];
                            }
                            $proximoHtml = '—';
                            if ($s['proximo'] !== '—') {
                                $proximoHtml = $s['tipo'] === 'fecha'
                                    ? date('d/m/Y', strtotime($s['proximo']))
                                    : number_format((float)$s['proximo'], 0, ',', '.') . ($s['tipo'] === 'kilometros' ? ' km' : ' hs');
                            }
                        ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($s['descripcion']) ?></td>
                            <td><?= esc($s['categoria_servicio'] ?? '—') ?></td>
                            <td><span class="badge bg-light text-dark border"><?= esc(ucfirst($s['tipo'])) ?></span></td>
                            <td><?= $proximoHtml ?></td>
                            <td><?= $restanteHtml ?></td>
                            <td><span class="badge <?= $badgeEstadoServ[$s['estado']] ?? 'bg-secondary' ?>"><?= ucfirst($s['estado']) ?></span></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= base_url('servicios/editar/'.$s['id_servicio']) ?>"
                                   class="btn btn-sm btn-outline-warning" title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="#"
                                   class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                                   data-url="<?= base_url('servicios/eliminar/'.$s['id_servicio']) ?>"
                                   data-mensaje="¿Eliminar este servicio?">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        </div>
        <!-- ── fin Tab: Servicios ── -->

        </div>
        <!-- ── fin tab-content ── -->
    </div>
</div>

<style>
.stat-card-click { cursor: pointer; transition: transform .12s ease, box-shadow .12s ease; }
.stat-card-click:hover { transform: translateY(-2px); box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
</style>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function irATabEquipo(idBoton) {
    document.getElementById(idBoton)?.click();
    document.getElementById('tabsEquipo')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>
<?= $this->endSection() ?>
