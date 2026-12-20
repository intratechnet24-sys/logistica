<?php

namespace App\Models\Stock\Compras;

use CodeIgniter\Model;

class CotizacionModel extends Model
{
    protected $table            = 'cotizaciones';
    protected $primaryKey       = 'id_cotizacion';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_solicitud', 'id_proveedor', 'fecha', 'plazo_entrega_dias', 'observaciones_calidad', 'elegida', 'adjunto'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = '';

    public function getPorSolicitud(int $idSolicitud): array
    {
        return $this->db->table('cotizaciones c')
            ->select('c.*, p.razon_social AS proveedor_nombre')
            ->join('proveedores p', 'p.id_proveedor = c.id_proveedor')
            ->where('c.id_solicitud', $idSolicitud)
            ->orderBy('c.id_cotizacion', 'ASC')
            ->get()->getResultArray();
    }

    public function getUna(int $id): ?array
    {
        return $this->find($id);
    }

    public function getItems(int $idCotizacion): array
    {
        return $this->db->table('cotizacion_items ci')
            ->select('ci.*, si.id_producto, si.descripcion, si.cantidad, si.unidad, p.codigo, p.nombre AS producto_nombre')
            ->join('solicitud_items si', 'si.id_solicitud_item = ci.id_solicitud_item')
            ->join('stock_productos p', 'p.id_producto = si.id_producto', 'left')
            ->where('ci.id_cotizacion', $idCotizacion)
            ->get()->getResultArray();
    }

    public function crearConItems(array $cabecera, array $items): ?int
    {
        $itemsValidos = array_filter($items, fn ($i) => !empty($i['id_solicitud_item']) && (float) ($i['precio_unitario'] ?? -1) >= 0);
        if (empty($itemsValidos)) {
            return null;
        }

        $db = $this->db;
        $db->transStart();

        $this->insert($cabecera);
        $idCotizacion = $this->getInsertID();

        $tabla = $db->table('cotizacion_items');
        foreach ($itemsValidos as $i) {
            $tabla->insert([
                'id_cotizacion'     => $idCotizacion,
                'id_solicitud_item' => (int) $i['id_solicitud_item'],
                'precio_unitario'   => (float) $i['precio_unitario'],
            ]);
        }

        $db->transComplete();
        return $idCotizacion;
    }

    /**
     * Marca una cotización como elegida y desmarca las demás de la misma solicitud.
     */
    public function marcarElegida(int $idCotizacion, int $idSolicitud): void
    {
        $db = $this->db;
        $db->transStart();
        $this->where('id_solicitud', $idSolicitud)->set(['elegida' => 0])->update();
        $this->update($idCotizacion, ['elegida' => 1]);
        $db->transComplete();
    }
}
