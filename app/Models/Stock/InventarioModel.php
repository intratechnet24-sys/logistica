<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class InventarioModel extends Model
{
    protected $table            = 'stock_inventario';
    protected $primaryKey       = 'id_inventario';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_cuenta', 'id_producto', 'id_almacen', 'cantidad'];
    protected $useTimestamps    = false;

    /**
     * Listado completo de stock de la cuenta, con datos de producto
     * (incluida descripción y categoría) y almacén. El filtrado por código/
     * almacén/categoría se hace en el cliente (DataTable); acá solo se
     * restringe por $idsAlmacenesPermitidos cuando corresponde (encargados,
     * no admin) — eso sí es una restricción de acceso, no un filtro de UI.
     */
    public function listadoCompleto(int $id_cuenta, ?array $idsAlmacenesPermitidos = null): array
    {
        if ($idsAlmacenesPermitidos !== null && empty($idsAlmacenesPermitidos)) {
            return [];
        }

        $q = $this->db->table('stock_inventario i')
            ->select('i.*, p.codigo, p.nombre AS producto_nombre, p.descripcion AS producto_descripcion, p.unidad_medida, p.stock_minimo, c.nombre AS categoria_nombre, a.nombre AS almacen_nombre')
            ->join('stock_productos p', 'p.id_producto = i.id_producto')
            ->join('stock_categorias c', 'c.id_categoria = p.id_categoria', 'left')
            ->join('stock_almacenes a', 'a.id_almacen = i.id_almacen')
            ->where('i.id_cuenta', $id_cuenta);
        if ($idsAlmacenesPermitidos !== null) {
            $q->whereIn('i.id_almacen', $idsAlmacenesPermitidos);
        }
        return $q->orderBy('p.nombre', 'ASC')->get()->getResultArray();
    }

    /**
     * Productos cuyo stock está en o por debajo del stock mínimo configurado.
     * Si se pasa $idsAlmacenesPermitidos, suma solo esos depósitos (encargados);
     * si no, suma todos los de la cuenta (admin).
     */
    public function productosConStockBajo(int $id_cuenta, ?array $idsAlmacenesPermitidos = null): array
    {
        if ($idsAlmacenesPermitidos !== null && empty($idsAlmacenesPermitidos)) {
            return [];
        }

        $q = $this->db->table('stock_productos p')
            ->select('p.id_producto, p.codigo, p.nombre, p.stock_minimo, p.unidad_medida, COALESCE(SUM(i.cantidad), 0) AS stock_total')
            ->join('stock_inventario i', 'i.id_producto = p.id_producto' . ($idsAlmacenesPermitidos !== null ? ' AND i.id_almacen IN (' . implode(',', array_map('intval', $idsAlmacenesPermitidos)) . ')' : ''), 'left')
            ->where('p.id_cuenta', $id_cuenta)
            ->where('p.estado', 1)
            ->where('p.stock_minimo >', 0)
            ->groupBy('p.id_producto')
            ->having('stock_total <=', 'stock_minimo', false)
            ->orderBy('p.nombre', 'ASC');

        return $q->get()->getResultArray();
    }

    public function stockActual(int $id_producto, int $id_almacen): float
    {
        $row = $this->where('id_producto', $id_producto)->where('id_almacen', $id_almacen)->first();
        return (float) ($row['cantidad'] ?? 0);
    }

    /**
     * Suma cantidad al stock de un producto en un almacén (upsert). Operación
     * atómica: si la fila existe, incrementa con un UPDATE directo; si no
     * existe, la crea.
     */
    public function sumar(int $id_cuenta, int $id_producto, int $id_almacen, float $cantidad): void
    {
        $row = $this->where('id_producto', $id_producto)->where('id_almacen', $id_almacen)->first();

        if ($row) {
            $this->db->query(
                'UPDATE stock_inventario SET cantidad = cantidad + ?, updated_at = NOW() WHERE id_inventario = ?',
                [$cantidad, $row['id_inventario']]
            );
        } else {
            $this->insert([
                'id_cuenta'   => $id_cuenta,
                'id_producto' => $id_producto,
                'id_almacen'  => $id_almacen,
                'cantidad'    => $cantidad,
            ]);
        }
    }

    /**
     * Resta cantidad del stock de un producto en un almacén, de forma atómica:
     * el UPDATE sólo afecta la fila si hay stock suficiente (cantidad >=
     * $cantidad), evitando la condición de carrera de leer-y-luego-escribir.
     * Devuelve false si no había stock suficiente (no se modificó nada).
     */
    public function restar(int $id_producto, int $id_almacen, float $cantidad): bool
    {
        $this->db->query(
            'UPDATE stock_inventario SET cantidad = cantidad - ?, updated_at = NOW()
             WHERE id_producto = ? AND id_almacen = ? AND cantidad >= ?',
            [$cantidad, $id_producto, $id_almacen, $cantidad]
        );

        return $this->db->affectedRows() > 0;
    }
}
