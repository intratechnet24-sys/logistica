<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Orden de Compra <?= esc($oc['numero']) ?></title>
<style>
  body { font-family: Arial, Helvetica, sans-serif; color: #222; margin: 2rem; font-size: 14px; }
  .encabezado { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #333; padding-bottom: 1rem; margin-bottom: 1.5rem; }
  .encabezado h1 { font-size: 1.4rem; margin: 0; }
  .encabezado .numero { font-size: 1.1rem; font-weight: bold; text-align: right; }
  .datos { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem 2rem; margin-bottom: 1.5rem; }
  .datos .label { color: #666; font-size: .78rem; text-transform: uppercase; letter-spacing: .03em; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; }
  th, td { border: 1px solid #ccc; padding: .5rem .6rem; text-align: left; font-size: .9rem; }
  th { background: #f2f2f2; }
  td.num, th.num { text-align: right; }
  .total { text-align: right; font-size: 1.05rem; font-weight: bold; }
  .btn-imprimir { margin-bottom: 1.5rem; }
  @media print { .btn-imprimir { display: none; } }
</style>
</head>
<body>

<button class="btn-imprimir" onclick="window.print()">Imprimir / Guardar como PDF</button>

<div class="encabezado">
    <div>
        <h1>Orden de Compra</h1>
        <div>Condición de pago: <?= esc($oc['condicion_pago'] ?? '—') ?></div>
    </div>
    <div class="numero">
        <?= esc($oc['numero']) ?><br>
        <span style="font-weight:normal;font-size:.85rem"><?= date('d/m/Y', strtotime($oc['fecha'])) ?></span>
    </div>
</div>

<div class="datos">
    <div>
        <div class="label">Proveedor</div>
        <div><?= esc($oc['proveedor_nombre'] ?? '—') ?></div>
        <div><?= esc($oc['cuit_cuil_dni'] ?? '') ?></div>
        <div><?= esc($oc['proveedor_direccion'] ?? '') ?></div>
    </div>
    <div>
        <div class="label">Entrega</div>
        <div><?= esc($oc['almacen_nombre'] ?? '—') ?></div>
        <div class="label" style="margin-top:.5rem">Centro de costo</div>
        <div><?= esc(($oc['centro_costo_codigo'] ?? '') . ' ' . ($oc['centro_costo_nombre'] ?? '—')) ?></div>
    </div>
</div>

<table>
    <thead>
        <tr><th>Ítem</th><th class="num">Cantidad</th><th class="num">Precio unitario</th><th class="num">Subtotal</th></tr>
    </thead>
    <tbody>
        <?php $total = 0; ?>
        <?php foreach ($oc['items'] as $it): ?>
        <?php $subtotal = $it['cantidad'] * $it['precio_unitario']; $total += $subtotal; ?>
        <tr>
            <td><?= $it['id_producto'] ? esc($it['codigo'] . ' — ' . $it['producto_nombre']) : esc($it['descripcion']) ?></td>
            <td class="num"><?= rtrim(rtrim(number_format((float) $it['cantidad'], 4, '.', ''), '0'), '.') ?></td>
            <td class="num">$<?= number_format($it['precio_unitario'], 2, ',', '.') ?></td>
            <td class="num">$<?= number_format($subtotal, 2, ',', '.') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="total">Total: $<?= number_format($total, 2, ',', '.') ?></div>

</body>
</html>
