<?php

namespace App\Models\Stock\Compras;

use CodeIgniter\Model;

class OrdenCompraModel extends Model
{
    protected $table            = 'ordenes_compra';
    protected $primaryKey       = 'id_orden_compra';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_cuenta', 'numero', 'fecha', 'id_proveedor', 'id_solicitud', 'id_cotizacion',
        'id_centro_costo', 'id_almacen_entrega', 'condicion_pago', 'estado', 'motivo_anulacion', 'id_usuario',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function generarNumero(int $id_cuenta): string
    {
        $periodo = date('Ym');
        $like    = 'OC-' . $periodo . '%';

        $ultimo = $this->where('id_cuenta', $id_cuenta)
            ->like('numero', $like, 'none')
            ->orderBy('id_orden_compra', 'DESC')
            ->first();

        $siguiente = 1;
        if ($ultimo && preg_match('/(\d+)$/', $ultimo['numero'], $m)) {
            $siguiente = (int) $m[1] + 1;
        }

        return sprintf('OC-%s-%04d', $periodo, $siguiente);
    }

    public function getListado(int $id_cuenta): array
    {
        return $this->db->table('ordenes_compra oc')
            ->select('oc.*, p.razon_social AS proveedor_nombre, cc.nombre AS centro_costo_nombre')
            ->join('proveedores p',   'p.id_proveedor = oc.id_proveedor', 'left')
            ->join('centros_costo cc', 'cc.id_centro_costo = oc.id_centro_costo', 'left')
            ->where('oc.id_cuenta', $id_cuenta)
            ->orderBy('oc.id_orden_compra', 'DESC')
            ->get()->getResultArray();
    }

    public function getUno(int $id, int $id_cuenta): ?array
    {
        $row = $this->find($id);
        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }

    public function conItems(int $id, int $id_cuenta): ?array
    {
        $oc = $this->db->table('ordenes_compra oc')
            ->select('oc.*, p.razon_social AS proveedor_nombre, p.cuit_cuil_dni, p.direccion AS proveedor_direccion, cc.nombre AS centro_costo_nombre, cc.codigo AS centro_costo_codigo, a.nombre AS almacen_nombre, sp.numero AS solicitud_numero')
            ->join('proveedores p',        'p.id_proveedor = oc.id_proveedor', 'left')
            ->join('centros_costo cc',     'cc.id_centro_costo = oc.id_centro_costo', 'left')
            ->join('stock_almacenes a',    'a.id_almacen = oc.id_almacen_entrega', 'left')
            ->join('solicitudes_pedido sp', 'sp.id_solicitud = oc.id_solicitud', 'left')
            ->where('oc.id_orden_compra', $id)
            ->get()->getRowArray();

        if (!$oc || (int) $oc['id_cuenta'] !== $id_cuenta) {
            return null;
        }

        $oc['items'] = $this->db->table('oc_items i')
            ->select('i.*, p.codigo, p.nombre AS producto_nombre')
            ->join('stock_productos p', 'p.id_producto = i.id_producto', 'left')
            ->where('i.id_orden_compra', $id)
            ->get()->getResultArray();

        return $oc;
    }

    /**
     * Crea la cabecera (estado 'emitida') + oc_items + sus apropiaciones,
     * en una transacción. $items: array de filas con
     * ['id_solicitud_item','id_producto'?,'descripcion'?,'cantidad','precio_unitario','apropiaciones' => [['id_centro_costo','porcentaje','origen'], ...]].
     * Devuelve el id de la OC creada, o null si no había ítems válidos.
     */
    public function crearConItems(array $cabecera, array $items): ?int
    {
        $itemsValidos = array_filter($items, fn ($i) => !empty($i['id_solicitud_item']) && (float) ($i['cantidad'] ?? 0) > 0);
        if (empty($itemsValidos)) {
            return null;
        }

        $db = $this->db;
        $db->transStart();

        $this->insert($cabecera);
        $idOc = $this->getInsertID();

        $tablaItems = $db->table('oc_items');
        $apropModel = new ApropiacionModel();
        foreach ($itemsValidos as $i) {
            $tablaItems->insert([
                'id_orden_compra'   => $idOc,
                'id_solicitud_item' => (int) $i['id_solicitud_item'],
                'id_producto'       => !empty($i['id_producto']) ? (int) $i['id_producto'] : null,
                'descripcion'       => $i['descripcion'] ?? null,
                'cantidad'          => (float) $i['cantidad'],
                'precio_unitario'   => (float) $i['precio_unitario'],
                'id_orden_trabajo'  => !empty($i['id_orden_trabajo']) ? (int) $i['id_orden_trabajo'] : null,
            ]);
            $idOcItem = $db->insertID();
            if (!empty($i['apropiaciones'])) {
                $apropModel->sincronizar($idOcItem, $i['apropiaciones']);
            }
        }

        $db->transComplete();
        return $idOc;
    }

    public function cambiarEstado(int $id, string $estado, array $extra = []): void
    {
        $this->update($id, array_merge(['estado' => $estado], $extra));
    }

    /**
     * Estado de apropiación de la OC (regla 26): 'sin_apropiar' si nada
     * apropiado, 'apropiada' si el 100% del subtotal está apropiado,
     * 'parcial' en el medio. $total/$apropiado en pesos.
     */
    public function estadoApropiacion(int $id): array
    {
        $fila = $this->db->table('oc_items i')
            ->select('SUM(i.cantidad * i.precio_unitario) AS total, SUM(i.cantidad * i.precio_unitario * COALESCE(a.pct, 0) / 100) AS apropiado')
            ->join('(SELECT id_oc_item, SUM(porcentaje) pct FROM oc_item_apropiaciones GROUP BY id_oc_item) a', 'a.id_oc_item = i.id_oc_item', 'left')
            ->where('i.id_orden_compra', $id)
            ->get()->getRowArray();

        $total     = (float) ($fila['total'] ?? 0);
        $apropiado = (float) ($fila['apropiado'] ?? 0);
        $pendiente = round($total - $apropiado, 2);

        if ($apropiado <= 0.0) {
            $estado = 'sin_apropiar';
        } elseif ($pendiente <= 0.009) {
            $estado = 'apropiada';
        } else {
            $estado = 'parcial';
        }

        return ['total' => $total, 'apropiado' => $apropiado, 'pendiente' => max($pendiente, 0), 'estado' => $estado];
    }

    public function tieneRecepcionesConfirmadas(int $id): bool
    {
        return $this->db->table('stock_movimientos')
            ->where('id_orden_compra', $id)
            ->where('estado', 'confirmado')
            ->countAllResults() > 0;
    }

    /**
     * Entradas (recepciones) vinculadas a la OC, con su remito (regla 14:
     * "la OC muestra ... recepciones con remito").
     */
    public function getRecepciones(int $id): array
    {
        return $this->db->table('stock_movimientos m')
            ->select('m.id_movimiento, m.numero, m.fecha, m.nro_remito, m.estado')
            ->where('m.id_orden_compra', $id)
            ->where('m.tipo', 'entrada')
            ->orderBy('m.id_movimiento', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Recalcula el estado de recepción de la OC a partir de
     * oc_items.cantidad_recibida (se llama dentro de la misma transacción
     * que confirma/anula una Entrada vinculada). Si no hay nada recibido
     * todavía, no se toca el estado (puede ser 'emitida'/'enviada'); si al
     * revertir una anulación queda todo en 0, vuelve a 'enviada' (una OC
     * solo puede tener una recepción si ya fue enviada).
     */
    public function recalcularEstado(int $id): void
    {
        $items = $this->db->table('oc_items')->select('cantidad, cantidad_recibida')->where('id_orden_compra', $id)->get()->getResultArray();
        if (empty($items)) {
            return;
        }

        $totalRecibido = array_sum(array_column($items, 'cantidad_recibida'));
        $todoRecibido  = true;
        foreach ($items as $i) {
            if ((float) $i['cantidad_recibida'] < (float) $i['cantidad']) {
                $todoRecibido = false;
                break;
            }
        }

        if ($todoRecibido) {
            $this->cambiarEstado($id, 'recibida_total');
        } elseif ($totalRecibido > 0) {
            $this->cambiarEstado($id, 'recibida_parcial');
        } else {
            $actual = $this->find($id);
            if ($actual && in_array($actual['estado'], ['recibida_parcial', 'recibida_total'], true)) {
                $this->cambiarEstado($id, 'enviada');
            }
        }
    }
}
