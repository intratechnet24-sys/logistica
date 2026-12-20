<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<style>
.foto-thumbnail {
    width: 110px;
    height: 90px;
    object-fit: cover;
    border-radius: 10px;
    border: 2px solid #e2e8f0;
    cursor: zoom-in;
    transition: transform .2s, box-shadow .2s;
}
.foto-thumbnail:hover {
    transform: scale(1.04);
    box-shadow: 0 4px 16px rgba(0,0,0,.18);
}
.valor-box {
    background: #f8fafc;
    border-left: 3px solid #f05010;
    border-radius: 0 8px 8px 0;
    padding: 0.6rem 0.9rem;
}
</style>

<a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary mb-3">
    <i class="bi bi-arrow-left me-1"></i>Volver
</a>

<!-- Encabezado -->
<div class="card mb-3" style="border-left:4px solid #f05010">
    <div class="card-body py-2 px-3">
        <div class="row g-2">
            <div class="col-6 col-sm-3">
                <div class="text-muted small">Checklist</div>
                <div class="fw-semibold small"><?= esc($respuesta['checklist_codigo'] . ' — ' . $respuesta['checklist_nombre']) ?></div>
            </div>
            <div class="col-6 col-sm-3">
                <div class="text-muted small">Vehículo</div>
                <div class="fw-semibold small">
                    <?= esc($respuesta['equipo_codigo'] ?? '—') ?>
                    <?php if (!empty($respuesta['dominio'])): ?>
                    <span class="badge bg-dark ms-1"><?= esc($respuesta['dominio']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-6 col-sm-3">
                <div class="text-muted small">Conductor</div>
                <div class="fw-semibold small"><?= esc(trim(($respuesta['conductor_nombre'] ?? '') . ' ' . ($respuesta['conductor_apellido'] ?? ''))) ?></div>
            </div>
            <div class="col-6 col-sm-3">
                <div class="text-muted small">Fecha y hora</div>
                <div class="fw-semibold small"><?= date('d/m/Y H:i', strtotime($respuesta['fecha_hora'])) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Items -->
<?php if (empty($respuesta['items'])): ?>
<div class="alert alert-info">No hay items registrados en esta respuesta.</div>
<?php else: ?>
<div class="d-flex flex-column gap-3">
    <?php foreach ($respuesta['items'] as $item): ?>
    <div class="card">
        <div class="card-body">
            <!-- Nombre del parámetro + tipo badge -->
            <div class="d-flex align-items-start justify-content-between mb-2 gap-2">
                <div class="fw-semibold"><?= esc($item['parametro_nombre'] ?? '—') ?></div>
                <span class="badge bg-light text-secondary border flex-shrink-0" style="font-size:.68rem">
                    <?php
                    $tipos = [
                        'texto_corto'    => 'Texto corto',
                        'parrafo'        => 'Párrafo',
                        'opcion_multiple'=> 'Opción múltiple',
                        'casillas'       => 'Casillas',
                        'desplegable'    => 'Desplegable',
                        'escala_lineal'  => 'Escala lineal',
                        'fecha'          => 'Fecha',
                        'hora'           => 'Hora',
                    ];
                    echo esc($tipos[$item['tipo']] ?? $item['tipo']);
                    ?>
                </span>
            </div>

            <!-- Valor -->
            <?php if ($item['valor'] !== null && $item['valor'] !== ''): ?>
            <div class="valor-box">
                <?php if ($item['tipo'] === 'escala_lineal'): ?>
                <div class="d-flex align-items-baseline gap-1">
                    <span class="fw-bold fs-4" style="color:#f05010"><?= esc($item['valor']) ?></span>
                    <span class="text-muted small">/ <?= esc($item['escala_max'] ?? '?') ?></span>
                </div>
                <?php elseif ($item['tipo'] === 'parrafo'): ?>
                <p class="mb-0 small" style="white-space:pre-line"><?= esc($item['valor']) ?></p>
                <?php else: ?>
                <span><?= esc($item['valor']) ?></span>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <span class="text-muted small fst-italic">Sin respuesta</span>
            <?php endif; ?>

            <!-- Foto -->
            <?php if (!empty($item['foto'])): ?>
            <div class="mt-3">
                <div class="text-muted small mb-1"><i class="bi bi-camera me-1"></i>Foto adjunta</div>
                <img src="<?= base_url('uploads/checklists/' . esc($item['foto'])) ?>"
                     class="foto-thumbnail"
                     alt="Foto"
                     onclick="abrirLightbox(this.src)">
            </div>
            <?php endif; ?>

            <!-- Observación -->
            <?php if (!empty($item['observacion'])): ?>
            <div class="mt-2 p-2 rounded" style="background:#fffbeb;border-left:3px solid #f59e0b">
                <div class="text-muted small mb-1"><i class="bi bi-chat-left-text me-1"></i>Observación</div>
                <span class="small"><?= esc($item['observacion']) ?></span>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Observación general -->
<?php if (!empty($respuesta['observacion_general'])): ?>
<div class="card mt-3">
    <div class="card-header small fw-semibold">
        <i class="bi bi-chat-left-text me-2 text-primary"></i>Observación general
    </div>
    <div class="card-body">
        <p class="mb-0" style="white-space:pre-line"><?= esc($respuesta['observacion_general']) ?></p>
    </div>
</div>
<?php endif; ?>

<!-- Lightbox -->
<div class="modal fade" id="modalFoto" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark border-0">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center pt-1 pb-3 px-2">
                <img id="lightboxImg" src="" alt="Foto"
                     style="max-width:100%;max-height:75vh;border-radius:10px;object-fit:contain">
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function abrirLightbox(src) {
    document.getElementById('lightboxImg').src = src;
    new bootstrap.Modal(document.getElementById('modalFoto')).show();
}
</script>
<?= $this->endSection() ?>
