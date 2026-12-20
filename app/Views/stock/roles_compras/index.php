<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div id="pageHelpTitle" class="d-none">Roles de Compras</div>
<div id="pageHelpContent" class="d-none">
    <div class="help-item">
        <div class="help-item-icon"><i class="bi bi-people"></i></div>
        <div>
            <div class="help-item-title">Solicitante / Aprobador / Compras</div>
            <div class="help-item-desc">Un mismo usuario puede tener más de un rol. Solo administradores y colaboradores de la cuenta pueden tener roles de compras.</div>
        </div>
    </div>
</div>

<?php
    $bloques = [
        'solicitante' => ['label' => 'Solicitantes', 'desc' => 'Pueden crear solicitudes de pedido.'],
        'aprobador'   => ['label' => 'Aprobadores',  'desc' => 'Pueden aprobar o rechazar solicitudes de pedido.'],
        'compras'     => ['label' => 'Compras',      'desc' => 'Pueden armar comparativos y emitir órdenes de compra.'],
    ];
?>

<div class="card">
    <div class="card-header"><i class="bi bi-people me-2"></i>Roles de Compras</div>
    <div class="card-body">

        <?php if (empty($usuarios)): ?>
        <div class="text-muted">No hay administradores ni colaboradores en esta cuenta todavía.</div>
        <?php else: ?>

        <form action="<?= base_url('stock/roles-compras/guardar') ?>" method="post">
            <?= csrf_field() ?>

            <div class="row">
                <?php foreach ($bloques as $rol => $b): ?>
                <div class="col-md-4 mb-3">
                    <div class="fw-semibold mb-1"><?= esc($b['label']) ?></div>
                    <div class="form-text mb-2"><?= esc($b['desc']) ?></div>
                    <div class="border rounded p-2" style="max-height:260px;overflow-y:auto">
                        <?php foreach ($usuarios as $u): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="<?= $rol ?>[]"
                                   value="<?= $u['id_usuario'] ?>" id="<?= $rol ?>_<?= $u['id_usuario'] ?>"
                                   <?= in_array($u['id_usuario'], $actuales[$rol]) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="<?= $rol ?>_<?= $u['id_usuario'] ?>">
                                <?= esc($u['nombre'] . ' ' . $u['apellido']) ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
            </div>
        </form>

        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
