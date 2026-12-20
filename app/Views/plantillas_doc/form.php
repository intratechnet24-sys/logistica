<?= $this->extend('Layouts/main') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
<div class="col-lg-8">
<div class="card">
    <div class="card-header"><i class="bi bi-files me-2"></i><?= esc($titulo) ?></div>
    <div class="card-body">

        <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= esc($error) ?></div>
        <?php endif; ?>

        <?php
            $action = $plantilla
                ? base_url('plantillas-doc/actualizar/' . $plantilla['id_plantilla'])
                : base_url('plantillas-doc/guardar');

            $gruposTitular = ['vehiculo' => 'Vehículo', 'personal' => 'Personal', 'empresa' => 'Empresa'];
            $tiposPorTitular = ['vehiculo' => [], 'personal' => [], 'empresa' => []];
            foreach ($tipos as $t) {
                $tiposPorTitular[$t['titular_tipo']][] = $t;
            }
        ?>

        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" name="nombre" class="form-control" maxlength="100"
                           value="<?= esc($plantilla['nombre'] ?? old('nombre')) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-semibold">Descripción</label>
                    <input type="text" name="descripcion" class="form-control"
                           value="<?= esc($plantilla['descripcion'] ?? old('descripcion')) ?>">
                </div>
            </div>

            <?php if ($plantilla): ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Estado</label>
                <select name="activo" class="form-select" style="max-width:200px">
                    <option value="1" <?= $plantilla['activo'] ? 'selected' : '' ?>>Activa</option>
                    <option value="0" <?= !$plantilla['activo'] ? 'selected' : '' ?>>Inactiva</option>
                </select>
            </div>
            <?php endif; ?>

            <hr>
            <label class="form-label fw-semibold">Ítems de la plantilla</label>
            <div class="form-text mb-2">Tipos de documento que se van a copiar al contrato cuando se aplique esta plantilla.</div>
            <table class="table table-sm" id="tablaItems">
                <thead>
                    <tr>
                        <th>Tipo de documento</th>
                        <th style="width:180px">Perfil (opcional)</th>
                        <th style="width:90px" class="text-center">Oblig.</th>
                        <th style="width:40px"></th>
                    </tr>
                </thead>
                <tbody id="filasItems">
                    <?php foreach ($items as $it): ?>
                    <tr>
                        <td>
                            <select name="idtipodocumentacion[]" class="form-select form-select-sm">
                                <option value="">-- Seleccionar --</option>
                                <?php foreach ($gruposTitular as $gVal => $gLabel): ?>
                                <?php if (!empty($tiposPorTitular[$gVal])): ?>
                                <optgroup label="<?= $gLabel ?>">
                                    <?php foreach ($tiposPorTitular[$gVal] as $t): ?>
                                    <option value="<?= $t['idtipodocumentacion'] ?>" <?= ((int)$it['idtipodocumentacion'] === (int)$t['idtipodocumentacion']) ? 'selected' : '' ?>><?= esc($t['descripcion']) ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td>
                            <select name="id_perfil[]" class="form-select form-select-sm">
                                <option value="">-- Todos --</option>
                                <?php foreach ($perfiles as $pf): ?>
                                <option value="<?= $pf['id_perfil'] ?>" <?= (!empty($it['id_perfil']) && (int)$it['id_perfil'] === (int)$pf['id_perfil']) ? 'selected' : '' ?>><?= esc($pf['descripcion']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="text-center"><input type="checkbox" name="obligatorio[]" value="1" <?= !empty($it['obligatorio']) ? 'checked' : '' ?>></td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="bi bi-x"></i></button></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="btnAgregarItem">
                <i class="bi bi-plus-lg me-1"></i>Agregar ítem
            </button>

            <div class="d-flex gap-2 mt-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Guardar</button>
                <a href="<?= base_url('plantillas-doc') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Volver</a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<template id="filaItemTpl">
    <tr>
        <td>
            <select name="idtipodocumentacion[]" class="form-select form-select-sm">
                <option value="">-- Seleccionar --</option>
                <?php foreach ($gruposTitular as $gVal => $gLabel): ?>
                <?php if (!empty($tiposPorTitular[$gVal])): ?>
                <optgroup label="<?= $gLabel ?>">
                    <?php foreach ($tiposPorTitular[$gVal] as $t): ?>
                    <option value="<?= $t['idtipodocumentacion'] ?>"><?= esc($t['descripcion']) ?></option>
                    <?php endforeach; ?>
                </optgroup>
                <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <select name="id_perfil[]" class="form-select form-select-sm">
                <option value="">-- Todos --</option>
                <?php foreach ($perfiles as $pf): ?>
                <option value="<?= $pf['id_perfil'] ?>"><?= esc($pf['descripcion']) ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="text-center"><input type="checkbox" name="obligatorio[]" value="1"></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="bi bi-x"></i></button></td>
    </tr>
</template>

<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
document.getElementById('btnAgregarItem')?.addEventListener('click', function() {
    const tpl = document.getElementById('filaItemTpl');
    document.getElementById('filasItems').appendChild(tpl.content.cloneNode(true));
});
</script>
<?= $this->endSection() ?>
