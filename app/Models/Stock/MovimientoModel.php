<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class MovimientoModel extends Model
{
    protected $table            = 'stock_movimientos';
    protected $primaryKey       = 'id_movimiento';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_cuenta', 'tipo', 'numero', 'fecha', 'id_almacen_origen', 'id_almacen_destino',
        'id_proveedor', 'cliente_referencia', 'referencia_externa', 'observaciones',
        'estado', 'id_usuario', 'id_orden_compra', 'nro_remito', 'id_personal', 'id_equipo', 'id_centro_costo',
        'id_orden_trabajo',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    private const PREFIJOS = [
        'entrada'       => 'E',
        'salida'        => 'S',
        'transferencia' => 'T',
        'ajuste'        => 'AJ',
    ];

    public function generarNumero(int $id_cuenta, string $tipo): string
    {
        $prefijo = self::PREFIJOS[$tipo] ?? 'M';
        $periodo = date('Ym');
        $like    = $prefijo . '-' . $periodo . '%';

        $ultimo = $this->where('id_cuenta', $id_cuenta)
            ->where('tipo', $tipo)
            ->like('numero', $like, 'none')
            ->orderBy('id_movimiento', 'DESC')
            ->first();

        $siguiente = 1;
        if ($ultimo && preg_match('/(\d+)$/', $ultimo['numero'], $m)) {
            $siguiente = (int) $m[1] + 1;
        }

        return sprintf('%s-%s-%04d', $prefijo, $periodo, $siguiente);
    }

    /**
     * $idsAlmacenesPermitidos: si se pasa (no admin), solo devuelve
     * movimientos cuyo almacén de origen o destino esté en la lista.
     */
    public function conRelaciones(int $id_cuenta, string $tipo, ?array $idsAlmacenesPermitidos = null): array
    {
        $q = $this->db->table('stock_movimientos m')
            ->select('m.*, ao.nombre AS almacen_origen_nombre, ad.nombre AS almacen_destino_nombre, p.razon_social AS proveedor_nombre, u.nombre AS usuario_nombre, u.apellido AS usuario_apellido, oc.numero AS oc_numero')
            ->join('stock_almacenes ao', 'ao.id_almacen = m.id_almacen_origen', 'left')
            ->join('stock_almacenes ad', 'ad.id_almacen = m.id_almacen_destino', 'left')
            ->join('proveedores p',      'p.id_proveedor = m.id_proveedor',      'left')
            ->join('usuarios u',         'u.id_usuario = m.id_usuario',          'left')
            ->join('ordenes_compra oc',  'oc.id_orden_compra = m.id_orden_compra', 'left')
            ->where('m.id_cuenta', $id_cuenta)
            ->where('m.tipo', $tipo);

        if ($idsAlmacenesPermitidos !== null) {
            if (empty($idsAlmacenesPermitidos)) {
                return [];
            }
            $q->groupStart()
                ->whereIn('m.id_almacen_origen', $idsAlmacenesPermitidos)
                ->orWhereIn('m.id_almacen_destino', $idsAlmacenesPermitidos)
                ->groupEnd();
        }

        return $q->orderBy('m.id_movimiento', 'DESC')->get()->getResultArray();
    }

    /**
     * $idsAlmacenesPermitidos: si se pasa (no admin), además de la cuenta
     * valida que el almacén de origen o destino del movimiento esté en la
     * lista — evita que un encargado vea/opere movimientos de otro depósito.
     */
    public function conDetalles(int $id_movimiento, int $id_cuenta, ?array $idsAlmacenesPermitidos = null): ?array
    {
        $cabecera = $this->db->table('stock_movimientos m')
            ->select('m.*, ao.nombre AS almacen_origen_nombre, ad.nombre AS almacen_destino_nombre, p.razon_social AS proveedor_nombre, u.nombre AS usuario_nombre, u.apellido AS usuario_apellido, oc.numero AS oc_numero, per.nombre AS personal_nombre, per.apellido AS personal_apellido, eq.codigo AS equipo_codigo, eq.dominio AS equipo_dominio, cc.nombre AS centro_costo_nombre')
            ->join('stock_almacenes ao', 'ao.id_almacen = m.id_almacen_origen', 'left')
            ->join('stock_almacenes ad', 'ad.id_almacen = m.id_almacen_destino', 'left')
            ->join('proveedores p',      'p.id_proveedor = m.id_proveedor',      'left')
            ->join('usuarios u',         'u.id_usuario = m.id_usuario',          'left')
            ->join('ordenes_compra oc',  'oc.id_orden_compra = m.id_orden_compra', 'left')
            ->join('personal per',       'per.id_personal = m.id_personal',      'left')
            ->join('equipos eq',         'eq.id_equipo = m.id_equipo',           'left')
            ->join('centros_costo cc',   'cc.id_centro_costo = m.id_centro_costo', 'left')
            ->where('m.id_movimiento', $id_movimiento)
            ->get()->getRowArray();

        if (!$cabecera || (int) $cabecera['id_cuenta'] !== $id_cuenta) {
            return null;
        }

        if ($idsAlmacenesPermitidos !== null) {
            $origen  = (int) ($cabecera['id_almacen_origen'] ?? 0);
            $destino = (int) ($cabecera['id_almacen_destino'] ?? 0);
            if (!in_array($origen, $idsAlmacenesPermitidos, true) && !in_array($destino, $idsAlmacenesPermitidos, true)) {
                return null;
            }
        }

        $cabecera['detalles'] = $this->db->table('stock_movimiento_detalles d')
            ->select('d.*, pr.codigo, pr.nombre AS producto_nombre, pr.unidad_medida, oi.descripcion AS oc_item_descripcion')
            ->join('stock_productos pr', 'pr.id_producto = d.id_producto', 'left')
            ->join('oc_items oi',        'oi.id_oc_item = d.id_oc_item',   'left')
            ->where('d.id_movimiento', $id_movimiento)
            ->get()->getResultArray();

        $cabecera['archivos'] = $this->db->table('stock_movimiento_archivos')
            ->where('id_movimiento', $id_movimiento)
            ->orderBy('idarchivo', 'ASC')
            ->get()->getResultArray();

        return $cabecera;
    }

    /**
     * Crea la cabecera del movimiento (estado 'borrador') junto con sus líneas,
     * en una transacción. $lineas: array de ['id_producto','cantidad','precio_unitario'?,'lote'?,'fecha_vencimiento'?].
     * Devuelve el id del movimiento creado, o null si no había líneas válidas.
     */
    public function crearConDetalles(array $cabecera, array $lineas): ?int
    {
        // Una línea es válida si tiene artículo, O si viene de un ítem de OC
        // sin artículo (regla 11: "se reciben contra la OC pero no mueven
        // stock" — no tienen id_producto, pero sí id_oc_item).
        $lineasValidas = array_filter($lineas, fn ($l) => (!empty($l['id_producto']) || !empty($l['id_oc_item'])) && (float) ($l['cantidad'] ?? 0) > 0);
        if (empty($lineasValidas)) {
            return null;
        }

        $db = $this->db;
        $db->transStart();

        $this->insert($cabecera);
        $idMovimiento = $this->getInsertID();

        $detalleModel = $db->table('stock_movimiento_detalles');
        foreach ($lineasValidas as $l) {
            $detalleModel->insert([
                'id_movimiento'     => $idMovimiento,
                'id_producto'       => !empty($l['id_producto']) ? (int) $l['id_producto'] : null,
                'cantidad'          => (float) $l['cantidad'],
                'precio_unitario'   => (float) ($l['precio_unitario'] ?? 0),
                'lote'              => $l['lote'] ?? null,
                'fecha_vencimiento' => $l['fecha_vencimiento'] ?? null,
                'id_oc_item'        => !empty($l['id_oc_item']) ? (int) $l['id_oc_item'] : null,
            ]);
        }

        $db->transComplete();
        return $idMovimiento;
    }

    /**
     * Salidas de stock vinculadas a una OT (botón "+ Salida de stock" de la
     * OT, regla 9 — destinatario siempre el vehículo de la OT).
     */
    public function getDeOrdenTrabajo(int $idOt): array
    {
        return $this->db->table('stock_movimientos m')
            ->select('m.*, a.nombre AS almacen_origen_nombre')
            ->join('stock_almacenes a', 'a.id_almacen = m.id_almacen_origen', 'left')
            ->where('m.id_orden_trabajo', $idOt)
            ->where('m.tipo', 'salida')
            ->orderBy('m.id_movimiento', 'DESC')
            ->get()->getResultArray();
    }

    public function actualizarEstado(int $id_movimiento, string $estado): void
    {
        $this->update($id_movimiento, ['estado' => $estado]);
    }
}
