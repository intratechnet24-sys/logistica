<?php

namespace App\Models;

use CodeIgniter\Model;

class OtTerceroModel extends Model
{
    protected $table            = 'ot_terceros';
    protected $primaryKey       = 'id_ot_tercero';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_ot', 'id_proveedor', 'descripcion', 'importe_estimado', 'id_oc_item', 'nro_comprobante'];
    protected $useTimestamps    = false;

    public function getDeOt(int $idOt): array
    {
        return $this->db->table('ot_terceros t')
            ->select('t.*, p.razon_social AS proveedor_nombre, oi.cantidad, oi.cantidad_recibida, oi.precio_unitario, oc.numero AS oc_numero')
            ->join('proveedores p', 'p.id_proveedor = t.id_proveedor')
            ->join('oc_items oi',   'oi.id_oc_item = t.id_oc_item', 'left')
            ->join('ordenes_compra oc', 'oc.id_orden_compra = oi.id_orden_compra', 'left')
            ->where('t.id_ot', $idOt)
            ->get()->getResultArray();
    }

    public function getUno(int $id, int $idOt): ?array
    {
        $row = $this->find($id);
        if (!$row || (int) $row['id_ot'] !== $idOt) {
            return null;
        }
        return $row;
    }
}
