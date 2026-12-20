<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class AlmacenModel extends Model
{
    protected $table            = 'stock_almacenes';
    protected $primaryKey       = 'id_almacen';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_cuenta', 'codigo', 'nombre', 'descripcion', 'estado'];
    protected $useTimestamps    = false;

    public function getListado(?int $id_cuenta = null, bool $soloActivos = false): array
    {
        $q = $this->orderBy('nombre', 'ASC');
        if ($id_cuenta !== null) {
            $q->where('id_cuenta', $id_cuenta);
        }
        if ($soloActivos) {
            $q->where('estado', 1);
        }
        return $q->findAll();
    }

    /**
     * Listado de almacenes con estadísticas de stock (total de unidades y
     * cantidad de productos distintos con stock > 0).
     */
    public function conEstadisticas(int $id_cuenta): array
    {
        return $this->db->table('stock_almacenes a')
            ->select("a.*, COALESCE(SUM(i.cantidad), 0) AS stock_total, COUNT(DISTINCT CASE WHEN i.cantidad > 0 THEN i.id_producto END) AS productos_distintos, GROUP_CONCAT(DISTINCT CONCAT(u.nombre, ' ', u.apellido) ORDER BY u.nombre SEPARATOR ', ') AS encargados")
            ->join('stock_inventario i', 'i.id_almacen = a.id_almacen', 'left')
            ->join('stock_almacen_encargados e', 'e.id_almacen = a.id_almacen', 'left')
            ->join('usuarios u', 'u.id_usuario = e.id_usuario', 'left')
            ->where('a.id_cuenta', $id_cuenta)
            ->groupBy('a.id_almacen')
            ->orderBy('a.nombre', 'ASC')
            ->get()->getResultArray();
    }

    public function getUno(int $id_almacen, int $id_cuenta): ?array
    {
        $row = $this->find($id_almacen);
        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }

    /**
     * Almacenes activos visibles para el usuario actual: todos los de la
     * cuenta si es administrador, o solo los que tiene asignados como
     * encargado en caso contrario.
     */
    public function getListadoParaUsuario(int $id_cuenta, bool $esAdmin, array $idsAsignados): array
    {
        if ($esAdmin) {
            return $this->getListado($id_cuenta, true);
        }
        if (empty($idsAsignados)) {
            return [];
        }
        return $this->whereIn('id_almacen', $idsAsignados)
            ->where('estado', 1)
            ->orderBy('nombre', 'ASC')
            ->findAll();
    }
}
