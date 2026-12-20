<?php if (empty($detalle)): ?>
<div class="text-muted" style="font-size:0.83rem">Sin ítems de documentación requeridos para este titular.</div>
<?php else: ?>
<div class="table-responsive">
    <table class="table table-sm table-bordered bg-white mb-0" style="font-size:0.82rem">
        <thead class="table-light">
            <tr>
                <th>Tipo</th>
                <th>Obligatorio</th>
                <th>Estado</th>
                <th>Vencimiento</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($detalle as $d): ?>
            <tr>
                <td><?= esc($d['tipo_descripcion']) ?> <span class="text-muted small">(<?= esc($d['tipo_codigo']) ?>)</span></td>
                <td><?= $d['obligatorio'] ? 'Sí' : 'No' ?></td>
                <td><span class="badge <?= $badgeEstadoDocReq[$d['estado']] ?? 'bg-secondary' ?>"><?= $labelEstadoDocReq[$d['estado']] ?? ucfirst($d['estado']) ?></span></td>
                <td><?= !empty($d['documento']['fecha_vencimiento']) ? date('d/m/Y', strtotime($d['documento']['fecha_vencimiento'])) : '<span class="text-muted">—</span>' ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
