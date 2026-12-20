<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Personal</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-person-plus"></i></div>
        <div>
            <div class="help-item-title">Agregar persona</div>
            <div class="help-item-desc">Registrá personal de la empresa. El usuario del sistema es opcional — solo hace falta si esa persona va a entrar a la app.</div>
        </div>
    </div>
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-truck"></i></div>
        <div>
            <div class="help-item-title">Choferes</div>
            <div class="help-item-desc">Marcá "Es chofer" para que esa persona aparezca disponible al asignar una orden de servicio. No necesita usuario del sistema.</div>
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
        <button type="button" id="perBtnVistaLista" class="btn btn-outline-secondary active" title="Vista de lista">
            <i class="bi bi-list-ul"></i>
        </button>
        <button type="button" id="perBtnVistaGrid" class="btn btn-outline-secondary" title="Vista de cuadrícula">
            <i class="bi bi-grid-3x3-gap-fill"></i>
        </button>
    </div>
    <div class="flex-grow-1" style="min-width:200px">
        <div class="input-group input-group-sm">
            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
            <input type="text" id="perGlobalSearch" class="form-control" placeholder="Buscar personal..." autocomplete="off">
        </div>
    </div>
    <a href="<?= base_url('personal/nuevo') ?>" class="btn btn-primary btn-sm">
        <i class="bi bi-person-plus me-1"></i>Nueva Persona
    </a>
</div>

<div id="perVistaLista">
<div class="card">
    <div class="card-body p-0">
        <?php if (empty($personal)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-people fs-1 d-block mb-2"></i>
            Sin personal registrado.
        </div>
        <?php else: ?>
        <table class="table table-hover datatable-per w-100 mb-0">
            <thead class="table-light">
                <tr>
                    <th>Apellido y Nombre</th>
                    <th>DNI</th>
                    <th>Contacto</th>
                    <th>Chofer</th>
                    <th>Usuario del sistema</th>
                    <th>Estado</th>
                    <th class="no-export text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($personal as $p): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($p['apellido'] . ', ' . $p['nombre']) ?></td>
                    <td><?= esc($p['dni']) ?></td>
                    <td class="text-muted small">
                        <?= !empty($p['telefono']) ? esc($p['telefono']) : '' ?>
                        <?= !empty($p['telefono']) && !empty($p['email']) ? ' · ' : '' ?>
                        <?= !empty($p['email']) ? esc($p['email']) : '' ?>
                        <?= empty($p['telefono']) && empty($p['email']) ? '—' : '' ?>
                    </td>
                    <td>
                        <?php if ($p['es_chofer']): ?>
                            <span class="badge bg-primary"><i class="bi bi-truck me-1"></i>Sí</span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($p['id_usuario'])): ?>
                            <span class="small">@<?= esc($p['usuario_email'] ?? '') ?></span>
                        <?php else: ?>
                            <span class="text-muted small">Sin usuario</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($p['activo']): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td class="no-export text-end text-nowrap">
                        <a href="<?= base_url('personal/' . $p['id_personal'] . '/documentos') ?>" class="btn btn-sm btn-outline-info" title="Documentos">
                            <i class="bi bi-folder2-open"></i>
                        </a>
                        <a href="<?= base_url('personal/editar/' . $p['id_personal']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                           data-url="<?= base_url('personal/eliminar/' . $p['id_personal']) ?>"
                           data-mensaje="¿Eliminar a <?= esc($p['apellido'] . ' ' . $p['nombre']) ?>?">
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

<div id="perVistaGrid" class="d-none">
    <?php if (empty($personal)): ?>
    <div class="card"><div class="card-body text-center text-muted py-5">Sin personal registrado.</div></div>
    <?php else: ?>
    <div class="row g-3" id="perGridContainer">
        <?php foreach ($personal as $p): ?>
        <div class="col-sm-6 col-lg-4 col-xl-3 per-grid-item"
             data-buscar="<?= esc(strtolower($p['apellido'] . ' ' . $p['nombre'] . ' ' . $p['dni'] . ' ' . ($p['email'] ?? '')), 'attr') ?>">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <span class="fw-semibold text-truncate"><?= esc($p['apellido'] . ', ' . $p['nombre']) ?></span>
                    <?php if ($p['activo']): ?>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success text-nowrap">Activo</span>
                    <?php else: ?>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary text-nowrap">Inactivo</span>
                    <?php endif; ?>
                </div>
                <div class="card-body pb-2 text-center">
                    <?php if (!empty($p['foto'])): ?>
                    <img src="<?= base_url('uploads/personal/' . $p['foto']) ?>" alt=""
                         class="rounded-circle mb-2" style="width:72px;height:72px;object-fit:cover;border:2px solid #e9ecef">
                    <?php else: ?>
                    <div class="rounded-circle d-flex align-items-center justify-content-center bg-light border mb-2 mx-auto" style="width:72px;height:72px">
                        <i class="bi bi-person-fill text-secondary" style="font-size:2.2rem"></i>
                    </div>
                    <?php endif; ?>
                    <div class="text-muted small mb-1"><i class="bi bi-card-text me-1"></i>DNI <?= esc($p['dni']) ?></div>
                    <?php if (!empty($p['telefono']) || !empty($p['email'])): ?>
                    <div class="text-muted small mb-2">
                        <?= !empty($p['telefono']) ? esc($p['telefono']) : '' ?>
                        <?= !empty($p['telefono']) && !empty($p['email']) ? ' · ' : '' ?>
                        <?= !empty($p['email']) ? esc($p['email']) : '' ?>
                    </div>
                    <?php endif; ?>
                    <div class="d-flex gap-1 flex-wrap justify-content-center">
                        <?php if ($p['es_chofer']): ?>
                        <span class="badge bg-primary"><i class="bi bi-truck me-1"></i>Chofer</span>
                        <?php endif; ?>
                        <?php if (!empty($p['id_usuario'])): ?>
                        <span class="badge bg-info bg-opacity-10 text-info border border-info">@<?= esc($p['usuario_email'] ?? '') ?></span>
                        <?php else: ?>
                        <span class="badge bg-light text-muted border">Sin usuario</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end gap-1">
                    <a href="<?= base_url('personal/' . $p['id_personal'] . '/documentos') ?>" class="btn btn-sm btn-outline-info" title="Documentos">
                        <i class="bi bi-folder2-open"></i>
                    </a>
                    <a href="<?= base_url('personal/editar/' . $p['id_personal']) ?>" class="btn btn-sm btn-outline-warning" title="Editar">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <a href="#" class="btn btn-sm btn-outline-danger btn-eliminar" title="Eliminar"
                       data-url="<?= base_url('personal/eliminar/' . $p['id_personal']) ?>"
                       data-mensaje="¿Eliminar a <?= esc($p['apellido'] . ' ' . $p['nombre']) ?>?">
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
    const dtPer = $('.datatable-per').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json' },
        pageLength: 25,
        dom: 'rtip',
        order: [[0, 'asc']],
    });

    function perFiltrarGrid(texto) {
        const q = (texto || '').trim().toLowerCase();
        document.querySelectorAll('.per-grid-item').forEach(item => {
            item.style.display = (!q || item.dataset.buscar.includes(q)) ? '' : 'none';
        });
    }

    document.getElementById('perGlobalSearch')?.addEventListener('input', function() {
        dtPer.search(this.value).draw();
        perFiltrarGrid(this.value);
    });

    // Toggle Lista / Cuadrícula (recuerda la elección en este navegador)
    const perVistaLista = document.getElementById('perVistaLista');
    const perVistaGrid  = document.getElementById('perVistaGrid');
    const perBtnLista   = document.getElementById('perBtnVistaLista');
    const perBtnGrid    = document.getElementById('perBtnVistaGrid');

    function perMostrarVista(vista) {
        const esGrid = vista === 'grid';
        perVistaLista.classList.toggle('d-none', esGrid);
        perVistaGrid.classList.toggle('d-none', !esGrid);
        perBtnLista.classList.toggle('active', !esGrid);
        perBtnGrid.classList.toggle('active', esGrid);
        if (esGrid) perFiltrarGrid(document.getElementById('perGlobalSearch')?.value);
        try { localStorage.setItem('perVista', vista); } catch (e) {}
    }

    perBtnLista?.addEventListener('click', () => perMostrarVista('lista'));
    perBtnGrid?.addEventListener('click',  () => perMostrarVista('grid'));

    let perVistaGuardada = 'lista';
    try { perVistaGuardada = localStorage.getItem('perVista') || 'lista'; } catch (e) {}
    perMostrarVista(perVistaGuardada);
});
</script>
<?= $this->endSection() ?>
