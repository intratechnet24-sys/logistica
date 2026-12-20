<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Configuración de Taller</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-wrench-adjustable"></i></div>
        <div>
            <div class="help-item-title">Tipos de OT, Sectores y Especialidades</div>
            <div class="help-item-desc">Catálogos que usan las Órdenes de Trabajo. Los tipos base del sistema (Preventivo, Correctivo, Reparación, Otro) no se pueden eliminar, solo desactivar.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-gear"></i></div>
        <div>
            <div class="help-item-title">Configuración general</div>
            <div class="help-item-desc">Formato del PDF, si se exige firma del chofer al cerrar, modo de imputación de stock (consumo o compra) y si el contrato es obligatorio para abrir una OT.</div>
        </div>
    </div>
</div>

<?php if (session('success')): ?>
<div class="alert alert-success alert-dismissible fade show py-2">
    <?= session('success') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="alert alert-danger alert-dismissible fade show py-2">
    <?= session('error') ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-3">

    <!-- Tipos de OT -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-clipboard-check me-2"></i>Tipos de OT</div>
            <div class="card-body">
                <form action="<?= base_url('configuracion/taller/guardar-tipo') ?>" method="post" class="row g-2 align-items-end mb-3">
                    <?= csrf_field() ?>
                    <div class="col-5">
                        <input type="text" name="nombre" class="form-control form-control-sm" placeholder="Nombre" required>
                    </div>
                    <div class="col-3">
                        <input type="number" name="fotos_minimas_cierre" class="form-control form-control-sm" placeholder="Fotos mín." min="0" value="0">
                    </div>
                    <div class="col-2 form-check">
                        <input type="checkbox" name="resuelve_servicios" value="1" class="form-check-input" id="chkResuelve">
                        <label class="form-check-label small" for="chkResuelve">Resuelve servicios</label>
                    </div>
                    <div class="col-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg"></i></button>
                    </div>
                </form>
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Nombre</th><th class="text-center">Resuelve serv.</th><th class="text-center">Fotos mín.</th><th class="text-center">OT</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                    <tbody>
                        <?php foreach ($tipos as $t): ?>
                        <tr>
                            <td>
                                <div id="tipoot-view-<?= $t['id_tipo_ot'] ?>">
                                    <?= esc($t['nombre']) ?> <?php if ($t['es_base']): ?><span class="badge bg-light text-muted border" style="font-size:.65rem">sistema</span><?php endif; ?>
                                </div>
                                <div id="tipoot-edit-<?= $t['id_tipo_ot'] ?>" class="d-none">
                                    <form action="<?= base_url('configuracion/taller/actualizar-tipo/' . $t['id_tipo_ot']) ?>" method="post" class="d-flex gap-1 align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="number" name="fotos_minimas_cierre" class="form-control form-control-sm" style="width:70px" value="<?= (int) $t['fotos_minimas_cierre'] ?>" min="0">
                                        <input type="checkbox" name="resuelve_servicios" value="1" class="form-check-input" <?= $t['resuelve_servicios'] ? 'checked' : '' ?>>
                                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save"></i></button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cancelarTipoOt(<?= $t['id_tipo_ot'] ?>)"><i class="bi bi-x"></i></button>
                                    </form>
                                </div>
                            </td>
                            <td class="text-center"><?= $t['resuelve_servicios'] ? '<i class="bi bi-check-lg text-success"></i>' : '—' ?></td>
                            <td class="text-center"><?= (int) $t['fotos_minimas_cierre'] ?></td>
                            <td class="text-center"><span class="badge bg-secondary"><?= (int) $t['total_ot'] ?></span></td>
                            <td><?= $t['activo'] ? '<span class="badge bg-success bg-opacity-10 text-success border border-success">Activo</span>' : '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactivo</span>' ?></td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-outline-warning" onclick="editarTipoOt(<?= $t['id_tipo_ot'] ?>)" title="Editar"><i class="bi bi-pencil"></i></button>
                                <form action="<?= base_url('configuracion/taller/cambiar-estado-tipo/' . $t['id_tipo_ot']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?= $t['activo'] ? 'Desactivar' : 'Reactivar' ?>"><i class="bi bi-<?= $t['activo'] ? 'slash-circle' : 'check-circle' ?>"></i></button>
                                </form>
                                <?php if (!$t['es_base'] && (int) $t['total_ot'] === 0): ?>
                                <a href="<?= base_url('configuracion/taller/eliminar-tipo/' . $t['id_tipo_ot']) ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Eliminar el tipo <?= esc($t['nombre'], 'js') ?>?')"><i class="bi bi-trash"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Sectores -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-diagram-3 me-2"></i>Sectores de Taller</div>
            <div class="card-body">
                <form action="<?= base_url('configuracion/taller/guardar-sector') ?>" method="post" class="row g-2 align-items-end mb-3">
                    <?= csrf_field() ?>
                    <div class="col-5"><input type="text" name="nombre" class="form-control form-control-sm" placeholder="Nombre" required></div>
                    <div class="col-3"><input type="number" name="orden" class="form-control form-control-sm" placeholder="Orden" value="0"></div>
                    <div class="col-2 form-check">
                        <input type="checkbox" name="usa_panos" value="1" class="form-check-input" id="chkPanos">
                        <label class="form-check-label small" for="chkPanos">Paños</label>
                    </div>
                    <div class="col-2"><button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg"></i></button></div>
                </form>
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Nombre</th><th class="text-center">Paños</th><th class="text-center">Tareas</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                    <tbody>
                        <?php foreach ($sectores as $s): ?>
                        <tr>
                            <td>
                                <div id="sector-view-<?= $s['id_ot_sector'] ?>"><?= esc($s['nombre']) ?></div>
                                <div id="sector-edit-<?= $s['id_ot_sector'] ?>" class="d-none">
                                    <form action="<?= base_url('configuracion/taller/actualizar-sector/' . $s['id_ot_sector']) ?>" method="post" class="d-flex gap-1 align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="number" name="orden" class="form-control form-control-sm" style="width:70px" value="<?= (int) $s['orden'] ?>">
                                        <input type="checkbox" name="usa_panos" value="1" class="form-check-input" <?= $s['usa_panos'] ? 'checked' : '' ?>>
                                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save"></i></button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cancelarSector(<?= $s['id_ot_sector'] ?>)"><i class="bi bi-x"></i></button>
                                    </form>
                                </div>
                            </td>
                            <td class="text-center"><?= $s['usa_panos'] ? '<i class="bi bi-check-lg text-success"></i>' : '—' ?></td>
                            <td class="text-center"><span class="badge bg-secondary"><?= (int) $s['total_tareas'] ?></span></td>
                            <td><?= $s['activo'] ? '<span class="badge bg-success bg-opacity-10 text-success border border-success">Activo</span>' : '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactivo</span>' ?></td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-outline-warning" onclick="editarSector(<?= $s['id_ot_sector'] ?>)" title="Editar"><i class="bi bi-pencil"></i></button>
                                <form action="<?= base_url('configuracion/taller/cambiar-estado-sector/' . $s['id_ot_sector']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?= $s['activo'] ? 'Desactivar' : 'Reactivar' ?>"><i class="bi bi-<?= $s['activo'] ? 'slash-circle' : 'check-circle' ?>"></i></button>
                                </form>
                                <?php if ((int) $s['total_tareas'] === 0): ?>
                                <a href="<?= base_url('configuracion/taller/eliminar-sector/' . $s['id_ot_sector']) ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Eliminar el sector <?= esc($s['nombre'], 'js') ?>?')"><i class="bi bi-trash"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Especialidades -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-gear me-2"></i>Especialidades (mano de obra)</div>
            <div class="card-body">
                <form action="<?= base_url('configuracion/taller/guardar-especialidad') ?>" method="post" class="row g-2 align-items-end mb-3">
                    <?= csrf_field() ?>
                    <div class="col-4"><input type="text" name="nombre" class="form-control form-control-sm" placeholder="Nombre" required></div>
                    <div class="col-2"><input type="text" name="letra" class="form-control form-control-sm" placeholder="Letra" maxlength="3" required></div>
                    <div class="col-4"><input type="number" name="costo_hora" class="form-control form-control-sm" placeholder="Costo/hora" min="0" step="0.01" value="0"></div>
                    <div class="col-2"><button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg"></i></button></div>
                </form>
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light"><tr><th>Nombre</th><th>Letra</th><th class="text-end">Costo/hora</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                    <tbody>
                        <?php foreach ($especialidades as $e): ?>
                        <tr>
                            <td><?= esc($e['nombre']) ?></td>
                            <td>
                                <div id="esp-view-<?= $e['id_especialidad'] ?>"><span class="badge bg-light text-dark border"><?= esc($e['letra']) ?></span></div>
                                <div id="esp-edit-<?= $e['id_especialidad'] ?>" class="d-none">
                                    <form action="<?= base_url('configuracion/taller/actualizar-especialidad/' . $e['id_especialidad']) ?>" method="post" class="d-flex gap-1 align-items-center">
                                        <?= csrf_field() ?>
                                        <input type="text" name="letra" class="form-control form-control-sm" style="width:50px" value="<?= esc($e['letra']) ?>" maxlength="3">
                                        <input type="number" name="costo_hora" class="form-control form-control-sm" style="width:90px" value="<?= esc($e['costo_hora']) ?>" min="0" step="0.01">
                                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save"></i></button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cancelarEsp(<?= $e['id_especialidad'] ?>)"><i class="bi bi-x"></i></button>
                                    </form>
                                </div>
                            </td>
                            <td class="text-end" id="esp-costo-<?= $e['id_especialidad'] ?>">$<?= number_format((float) $e['costo_hora'], 2, ',', '.') ?></td>
                            <td><?= $e['activo'] ? '<span class="badge bg-success bg-opacity-10 text-success border border-success">Activa</span>' : '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactiva</span>' ?></td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-outline-warning" onclick="editarEsp(<?= $e['id_especialidad'] ?>)" title="Editar"><i class="bi bi-pencil"></i></button>
                                <form action="<?= base_url('configuracion/taller/cambiar-estado-especialidad/' . $e['id_especialidad']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="<?= $e['activo'] ? 'Desactivar' : 'Reactivar' ?>"><i class="bi bi-<?= $e['activo'] ? 'slash-circle' : 'check-circle' ?>"></i></button>
                                </form>
                                <?php if ((int) $e['total_horas_cargadas'] === 0): ?>
                                <a href="<?= base_url('configuracion/taller/eliminar-especialidad/' . $e['id_especialidad']) ?>" class="btn btn-sm btn-outline-danger" title="Eliminar" onclick="return confirm('¿Eliminar la especialidad <?= esc($e['nombre'], 'js') ?>?')"><i class="bi bi-trash"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="form-text mt-2"><i class="bi bi-info-circle me-1"></i>Cambiar el costo/hora no afecta las horas ya cargadas en órdenes de trabajo anteriores.</div>
            </div>
        </div>
    </div>

    <!-- Configuración general -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-gear me-2"></i>Configuración General</div>
            <div class="card-body">
                <form action="<?= base_url('configuracion/taller/guardar-config') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small mb-0">Código de formulario</label>
                            <input type="text" name="ot_codigo_formulario" class="form-control form-control-sm" placeholder="Ej: RO-0103" value="<?= esc($cuenta['ot_codigo_formulario'] ?? '') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-0">Revisión</label>
                            <input type="text" name="ot_revision" class="form-control form-control-sm" placeholder="Ej: Rev. 0 - SEP19" value="<?= esc($cuenta['ot_revision'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small mb-0">Recomendaciones (pie del PDF)</label>
                        <textarea name="ot_recomendaciones" class="form-control form-control-sm" rows="2"><?= esc($cuenta['ot_recomendaciones'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3 form-check form-switch">
                        <input type="checkbox" name="ot_firma_chofer_obligatoria" value="1" class="form-check-input" id="chkFirmaChofer" <?= !empty($cuenta['ot_firma_chofer_obligatoria']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="chkFirmaChofer">Exigir firma del chofer al cerrar la OT</label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small mb-0">Modo de imputación de stock</label>
                        <select name="modo_imputacion_stock" class="form-select form-select-sm">
                            <option value="consumo" <?= ($cuenta['modo_imputacion_stock'] ?? 'consumo') === 'consumo' ? 'selected' : '' ?>>Consumo (imputa al confirmar la Salida)</option>
                            <option value="compra" <?= ($cuenta['modo_imputacion_stock'] ?? '') === 'compra' ? 'selected' : '' ?>>Compra (imputa al recibir la OC, el repuesto queda informativo)</option>
                        </select>
                    </div>
                    <div class="mb-3 form-check form-switch">
                        <input type="checkbox" name="contrato_obligatorio" value="1" class="form-check-input" id="chkContratoOblig" <?= !empty($cuenta['contrato_obligatorio']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="chkContratoOblig">Contrato obligatorio para abrir una OT</label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small mb-0">Contrato interno ("Estructura")</label>
                        <select name="id_contrato_estructura" class="form-select form-select-sm">
                            <option value="">-- Sin configurar --</option>
                            <?php foreach ($contratos as $c): ?>
                            <option value="<?= $c['id_contrato'] ?>" <?= (int) ($cuenta['id_contrato_estructura'] ?? 0) === (int) $c['id_contrato'] ? 'selected' : '' ?>>
                                <?= esc($c['denominacion']) ?> — <?= esc($c['razon_social']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Se usa cuando "Contrato obligatorio" está activo y la OT no tiene un contrato real (gastos de estructura propia).</div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Guardar Configuración</button>
                </form>
            </div>
        </div>
    </div>

</div>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
function editarTipoOt(id)  { document.getElementById('tipoot-view-'+id).classList.add('d-none'); document.getElementById('tipoot-edit-'+id).classList.remove('d-none'); }
function cancelarTipoOt(id){ document.getElementById('tipoot-view-'+id).classList.remove('d-none'); document.getElementById('tipoot-edit-'+id).classList.add('d-none'); }
function editarSector(id)  { document.getElementById('sector-view-'+id).classList.add('d-none'); document.getElementById('sector-edit-'+id).classList.remove('d-none'); }
function cancelarSector(id){ document.getElementById('sector-view-'+id).classList.remove('d-none'); document.getElementById('sector-edit-'+id).classList.add('d-none'); }
function editarEsp(id)  { document.getElementById('esp-view-'+id).classList.add('d-none'); document.getElementById('esp-edit-'+id).classList.remove('d-none'); }
function cancelarEsp(id){ document.getElementById('esp-view-'+id).classList.remove('d-none'); document.getElementById('esp-edit-'+id).classList.add('d-none'); }
</script>
<?= $this->endSection() ?>
