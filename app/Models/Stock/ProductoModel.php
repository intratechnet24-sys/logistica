<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class ProductoModel extends Model
{
    protected $table            = 'stock_productos';
    protected $primaryKey       = 'id_producto';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_cuenta', 'codigo', 'codigo_barras', 'nombre', 'descripcion', 'id_categoria',
        'unidad_medida', 'precio_costo', 'precio_venta', 'stock_minimo', 'stock_maximo',
        'imagen', 'estado', 'controla_stock',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function conCategoria(int $id_cuenta, bool $soloActivos = false): array
    {
        $q = $this->db->table('stock_productos p')
            ->select('p.*, c.nombre AS categoria_nombre')
            ->join('stock_categorias c', 'c.id_categoria = p.id_categoria', 'left')
            ->where('p.id_cuenta', $id_cuenta);
        if ($soloActivos) {
            $q->where('p.estado', 1);
        }
        return $q->orderBy('p.nombre', 'ASC')->get()->getResultArray();
    }

    public function getUno(int $id_producto, int $id_cuenta): ?array
    {
        $row = $this->db->table('stock_productos p')
            ->select('p.*, c.nombre AS categoria_nombre')
            ->join('stock_categorias c', 'c.id_categoria = p.id_categoria', 'left')
            ->where('p.id_producto', $id_producto)
            ->get()->getRowArray();

        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }

    /**
     * Stock del producto en cada almacén de la cuenta (para la vista de detalle).
     */
    public function stockPorAlmacen(int $id_producto): array
    {
        return $this->db->table('stock_inventario i')
            ->select('i.cantidad, a.id_almacen, a.codigo, a.nombre')
            ->join('stock_almacenes a', 'a.id_almacen = i.id_almacen')
            ->where('i.id_producto', $id_producto)
            ->orderBy('a.nombre', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Typeahead usado por los formularios de movimiento (GET productos/buscar?q=).
     */
    public function buscar(int $id_cuenta, string $q): array
    {
        return $this->where('id_cuenta', $id_cuenta)
            ->where('estado', 1)
            ->groupStart()
                ->like('codigo', $q)
                ->orLike('codigo_barras', $q)
                ->orLike('nombre', $q)
            ->groupEnd()
            ->orderBy('nombre', 'ASC')
            ->findAll(20);
    }
}
