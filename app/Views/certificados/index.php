<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<!-- Ayuda de página -->
<div id="pageHelpTitle" class="d-none">Certificados</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-patch-check"></i></div>
        <div>
            <div class="help-item-title">¿Qué es un certificado?</div>
            <div class="help-item-desc">Un certificado registra la vigencia de un accesorio: garantías, habilitaciones, inspecciones, etc. El sistema alerta cuando está por vencer.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-list-ul"></i></div>
        <div>
            <div class="help-item-title">Agrupado por accesorio</div>
            <div class="help-item-desc">Cada fila es un accesorio. Hacé click para desplegarla y ver sus certificados (puede tener más de uno).</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-calendar-x"></i></div>
        <div>
            <div class="help-item-title">Estados de vencimiento</div>
            <div class="help-item-desc"><strong>Vigente:</strong> fecha de vencimiento lejana. <strong>Por vencer:</strong> vence en menos de 30 días. <strong>Vencido:</strong> ya superó la fecha límite.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-bell"></i></div>
        <div>
            <div class="help-item-title">Alertas automáticas</div>
            <div class="help-item-desc">El ícono de campana en la barra superior muestra cuántos certificados requieren atención. Hacé click para ver el detalle.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-funnel"></i></div>
        <div>
            <div class="help-item-title">Filtrar certificados</div>
            <div class="help-item-desc">Usá el botón "Filtrar" para abrir el panel lateral con filtros por equipo, entidad, estado y rangos de fecha de emisión y vencimiento. Un accesorio se oculta solo si ninguno de sus certificados cumple el filtro.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-download"></i></div>
        <div>
            <div class="help-item-title">Exportar</div>
            <div class="help-item-desc">Descarga el listado completo de certificados (uno por fila) en Excel o PDF.</div>
        </div>
    </div>
</div>

<?php
// Valores únicos para filtros
$entidadesUniq = array_unique(array_filter(array_column($certificados, 'entidad_certificadora')));
sort($entidadesUniq);

$hoy = new DateTime();
if (!function_exists('certEstadoDe')) {
    function certEstadoDe($hoy, $fechaVenc) {
        $venc = new DateTime($fechaVenc);
        $diff = (int)$hoy->diff($venc)->days;
        if ($venc < $hoy) return 'vencido';
        if ($diff <= 30)  return 'por_vencer';
        return 'vigente';
    }
}
?>

<!-- Barra superior tipo CRM -->
<div class="d-flex gap-2 align-items-center mb-3 flex-wrap">
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="certGlobalSearch" class="form-control"
                   placeholder="Buscar por accesorio, equipo..." autocomplete="off">
        </div>
    </div>
    <a href="<?= base_url('certificados/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Certificado
    </a>
    <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
            <i class="bi bi-download me-1"></i>Exportar
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><button class="dropdown-item" id="certBtnExcel"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</button></li>
            <li><button class="dropdown-item" id="certBtnPdf"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i>PDF</button></li>
        </ul>
    </div>
    <button class="btn btn-outline-primary btn-sm" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#ocFiltrosCert">
        <i class="bi bi-filter me-1"></i>Filtrar
        <span id="certBadgeFiltros" class="badge bg-primary ms-1 d-none">0</span>
    </button>
</div>

<!-- Offcanvas filtros -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="ocFiltrosCert" style="width:300px">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold"><i class="bi bi-filter me-2"></i>Filtrar Certificados</h6>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-link btn-sm p-0 text-muted" id="certBtnLimpiar">Limpiar filtros</button>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
    </div>
    <div class="offcanvas-body">
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">N° Certificado</label>
            <input type="text" id="certFNro" class="form-control form-control-sm" placeholder="Número...">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Equipo / Código</label>
            <input type="text" id="certFEquipo" class="form-control form-control-sm" placeholder="Código del equipo">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Entidad Certificadora</label>
            <select id="certFEntidad" class="form-select form-select-sm">
                <option value="">Todas</option>
                <?php foreach ($entidadesUniq as $e): ?>
                <option value="<?= esc(strtolower($e)) ?>"><?= esc($e) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Estado</label>
            <select id="certFEstado" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="vigente">Vigente</option>
                <option value="por_vencer">Por vencer</option>
                <option value="vencido">Vencido</option>
            </select>
        </div>
        <hr>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Emisión</label>
            <input type="date" id="certFEmisDesde" class="form-control form-control-sm mb-1">
            <input type="date" id="certFEmisHasta" class="form-control form-control-sm">
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Vencimiento</label>
            <input type="date" id="certFVencDesde" class="form-control form-control-sm mb-1">
            <input type="date" id="certFVencHasta" class="form-control form-control-sm">
        </div>
        <button type="button" class="btn btn-primary w-100 btn-sm mt-2" data-bs-dismiss="offcanvas">
            <i class="bi bi-check-lg me-1"></i>Aplicar filtros
        </button>
    </div>
</div>

<!-- Acordeón agrupado por accesorio -->
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($porAccesorio)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-patch-check fs-1 d-block mb-2"></i>
            Sin certificados registrados.
        </div>
        <?php else: ?>
        <div class="accordion accordion-flush" id="accordionCert">
            <?php foreach ($porAccesorio as $acc): ?>
            <?php
                $estados = array_map(fn($c) => certEstadoDe($hoy, $c['fecha_vencimiento']), $acc['certificados']);
                $nVenc   = count(array_filter($estados, fn($e) => $e === 'vencido'));
                $nProx   = count(array_filter($estados, fn($e) => $e === 'por_vencer'));
                $buscable = strtolower(trim(
                    ($acc['descripcion'] ?? '') . ' ' . ($acc['codigo_trazabilidad'] ?? '') . ' ' .
                    ($acc['tipo_nombre'] ?? '') . ' ' . ($acc['seccion_nombre'] ?? '') . ' ' .
                    ($acc['equipo_codigo'] ?? '') . ' ' .
                    implode(' ', array_column($acc['certificados'], 'numero_certificado')) . ' ' .
                    implode(' ', array_column($acc['certificados'], 'entidad_certificadora'))
                ));
            ?>
            <div class="accordion-item border-0 border-bottom" data-cert-grupo data-buscar="<?= esc($buscable, 'attr') ?>">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed py-2 px-3" type="button"
                            data-bs-toggle="collapse" data-bs-target="#accCert<?= $acc['id_componente'] ?>">
                        <div class="d-flex align-items-center gap-2 w-100 flex-wrap">
                            <div class="text-start">
                                <div class="fw-semibold" style="font-size:0.92rem">
                                    <?= esc($acc['descripcion'] ?: ('Accesorio #' . $acc['id_componente'])) ?>
                                    <?php if (!empty($acc['codigo_trazabilidad'])): ?>
                                    <span class="badge bg-light text-dark border ms-1" style="font-weight:400"><?= esc($acc['codigo_trazabilidad']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted" style="font-size:0.72rem">
                                    <?= esc($acc['tipo_nombre'] ?? '—') ?> · <?= esc($acc['seccion_nombre'] ?? '—') ?>
                                    · <a href="<?= base_url('equipos/ver/'.$acc['id_equipo']) ?>" class="text-decoration-none" onclick="event.stopPropagation()">
                                        <?= esc($acc['equipo_codigo']) ?>
                                      </a>
                                </div>
                            </div>
                            <span class="ms-auto me-3 badge bg-secondary"><?= count($acc['certificados']) ?> cert.</span>
                            <?php if ($nVenc > 0): ?>
                                <span class="badge bg-danger"><?= $nVenc ?> vencido<?= $nVenc > 1 ? 's' : '' ?></span>
                            <?php elseif ($nProx > 0): ?>
                                <span class="badge bg-warning text-dark"><?= $nProx ?> por vencer</span>
                            <?php else: ?>
                                <span class="badge bg-success">Vigente</span>
                            <?php endif; ?>
                        </div>
                    </button>
                </h2>
                <div id="accCert<?= $acc['id_componente'] ?>" class="accordion-collapse collapse" data-bs-parent="#accordionCert">
                    <div class="accordion-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0" style="font-size:0.85rem">
                                <thead class="table-light">
                                    <tr>
                                        <th>N° Certificado</th>
                                        <th>Entidad Certificadora</th>
                                        <th>Emisión</th>
                                        <th>Vencimiento</th>
                                        <th>Estado</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($acc['certificados'] as $cert): ?>
                                <?php
                                    $estado  = certEstadoDe($hoy, $cert['fecha_vencimiento']);
                                    $ndocs   = $conteo_docs[$cert['id_certificado']] ?? 0;
                                ?>
                                <tr data-cert-fila
                                    data-nro="<?= esc(strtolower($cert['numero_certificado']), 'attr') ?>"
                                    data-equipo="<?= esc(strtolower($acc['equipo_codigo']), 'attr') ?>"
                                    data-entidad="<?= esc(strtolower($cert['entidad_certificadora']), 'attr') ?>"
                                    data-estado="<?= esc($estado, 'attr') ?>"
                                    data-emision="<?= esc(date('Y-m-d', strtotime($cert['fecha_emision'])), 'attr') ?>"
                                    data-vencimiento="<?= esc(date('Y-m-d', strtotime($cert['fecha_vencimiento'])), 'attr') ?>">
                                    <td class="fw-semibold"><?= esc($cert['numero_certificado']) ?></td>
                                    <td><?= esc($cert['entidad_certificadora']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($cert['fecha_emision'])) ?></td>
                                    <td>
                                        <?php if ($estado === 'vencido'): ?>
                                            <span class="text-danger fw-semibold"><i class="bi bi-x-circle me-1"></i><?= date('d/m/Y', strtotime($cert['fecha_vencimiento'])) ?></span>
                                        <?php elseif ($estado === 'por_vencer'): ?>
                                            <span class="text-warning fw-semibold"><i class="bi bi-exclamation-triangle me-1"></i><?= date('d/m/Y', strtotime($cert['fecha_vencimiento'])) ?></span>
                                        <?php else: ?>
                                            <span class="text-success"><?= date('d/m/Y', strtotime($cert['fecha_vencimiento'])) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($estado === 'vencido'): ?>
                                            <span class="badge bg-danger">Vencido</span>
                                        <?php elseif ($estado === 'por_vencer'): ?>
                                            <span class="badge bg-warning text-dark">Por vencer</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Vigente</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <a href="<?= base_url('certificados/documentos/'.$cert['id_certificado']) ?>"
                                           class="btn btn-sm btn-outline-danger position-relative" title="Documentos PDF adjuntos">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                            <?php if ($ndocs > 0): ?>
                                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                                                  style="font-size:0.6rem"><?= $ndocs ?></span>
                                            <?php endif; ?>
                                        </a>
                                        <a href="<?= base_url('certificados/editar/'.$cert['id_certificado']) ?>"
                                           class="btn btn-sm btn-outline-warning" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="#"
                                           class="btn btn-sm btn-outline-danger btn-eliminar"
                                           title="Eliminar"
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
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Tabla oculta: misma data en formato plano, usada solo como fuente para Exportar -->
<div class="d-none">
    <table class="datatable-cert-export w-100">
        <thead>
            <tr>
                <th>#</th>
                <th>N° Certificado</th>
                <th>Accesorio</th>
                <th>Equipo</th>
                <th>Entidad Certificadora</th>
                <th>Emisión</th>
                <th>Vencimiento</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($certificados as $cert): ?>
            <?php $estado = certEstadoDe($hoy, $cert['fecha_vencimiento']); ?>
            <tr>
                <td><?= $cert['id_certificado'] ?></td>
                <td><?= esc($cert['numero_certificado']) ?></td>
                <td><?= esc($cert['componente_descripcion'] ?: $cert['tipo_nombre'] ?? '—') ?></td>
                <td><?= esc($cert['codigo']) ?></td>
                <td><?= esc($cert['entidad_certificadora']) ?></td>
                <td><?= date('d/m/Y', strtotime($cert['fecha_emision'])) ?></td>
                <td><?= date('d/m/Y', strtotime($cert['fecha_vencimiento'])) ?></td>
                <td><?= ['vigente' => 'Vigente', 'por_vencer' => 'Por vencer', 'vencido' => 'Vencido'][$estado] ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->section('scripts') ?>
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script>
$(document).ready(function() {
    // DataTable invisible, solo como fuente de los botones de exportar
    const dtCertExport = $('.datatable-cert-export').DataTable({
        dom: 't',
        paging: false,
        info: false,
        buttons: [
            { extend: 'excelHtml5', className: 'buttons-excel d-none', title: 'Certificados - <?= date('d/m/Y') ?>' },
            { extend: 'pdfHtml5',   className: 'buttons-pdf d-none',   title: 'Certificados', pageSize: 'A4', orientation: 'landscape',
              customize: function(doc) { doc.defaultStyle.fontSize = 8; doc.styles.tableHeader.fontSize = 8; } }
        ]
    });
    document.getElementById('certBtnExcel')?.addEventListener('click', () => dtCertExport.button('.buttons-excel').trigger());
    document.getElementById('certBtnPdf')?.addEventListener('click',   () => dtCertExport.button('.buttons-pdf').trigger());

    // ── Filtro: búsqueda global por accesorio ──────────────────────────────
    const grupos = Array.from(document.querySelectorAll('[data-cert-grupo]'));

    function aplicarFiltros() {
        const q         = (document.getElementById('certGlobalSearch')?.value || '').trim().toLowerCase();
        const nro       = (document.getElementById('certFNro')?.value     || '').trim().toLowerCase();
        const equipo    = (document.getElementById('certFEquipo')?.value  || '').trim().toLowerCase();
        const entidad   = (document.getElementById('certFEntidad')?.value || '').toLowerCase();
        const estado    = (document.getElementById('certFEstado')?.value  || '').toLowerCase();
        const emisDesde = document.getElementById('certFEmisDesde')?.value || '';
        const emisHasta = document.getElementById('certFEmisHasta')?.value || '';
        const vencDesde = document.getElementById('certFVencDesde')?.value || '';
        const vencHasta = document.getElementById('certFVencHasta')?.value || '';

        grupos.forEach(grupo => {
            if (q && !grupo.dataset.buscar.includes(q)) {
                grupo.classList.add('d-none');
                return;
            }
            grupo.classList.remove('d-none');

            let algunaVisible = false;
            grupo.querySelectorAll('[data-cert-fila]').forEach(fila => {
                let visible = true;
                if (nro     && !fila.dataset.nro.includes(nro))         visible = false;
                if (equipo  && !fila.dataset.equipo.includes(equipo))   visible = false;
                if (entidad && !fila.dataset.entidad.includes(entidad)) visible = false;
                if (estado  && fila.dataset.estado !== estado)          visible = false;
                if (emisDesde && fila.dataset.emision < emisDesde)      visible = false;
                if (emisHasta && fila.dataset.emision > emisHasta)      visible = false;
                if (vencDesde && fila.dataset.vencimiento < vencDesde)  visible = false;
                if (vencHasta && fila.dataset.vencimiento > vencHasta)  visible = false;

                fila.classList.toggle('d-none', !visible);
                if (visible) algunaVisible = true;
            });
            grupo.classList.toggle('d-none', !algunaVisible);
        });
    }

    document.getElementById('certGlobalSearch')?.addEventListener('input', aplicarFiltros);

    const certFIds = ['certFNro','certFEquipo','certFEntidad','certFEstado',
                      'certFEmisDesde','certFEmisHasta','certFVencDesde','certFVencHasta'];

    function certActualizarBadge() {
        const n = certFIds.filter(id => { const el = document.getElementById(id); return el && el.value !== ''; }).length;
        const b = document.getElementById('certBadgeFiltros');
        if (b) { b.textContent = n; b.classList.toggle('d-none', n === 0); }
    }

    certFIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input',  () => { aplicarFiltros(); certActualizarBadge(); });
            el.addEventListener('change', () => { aplicarFiltros(); certActualizarBadge(); });
        }
    });

    document.getElementById('certBtnLimpiar')?.addEventListener('click', function() {
        certFIds.forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
        aplicarFiltros();
        certActualizarBadge();
    });
});
</script>
<?= $this->endSection() ?>

<?= $this->endSection() ?>
