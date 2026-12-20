<?php

namespace App\Models\Stock\Compras;

use CodeIgniter\Model;

class ApropiacionSetupModel extends Model
{
    protected $table            = 'apropiacion_setup';
    protected $primaryKey       = 'id_setup';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_cuenta', 'id_categoria', 'id_producto', 'id_centro_costo', 'porcentaje'];
    protected $useTimestamps    = false;

    public function getListado(int $id_cuenta): array
    {
        return $this->db->table('apropiacion_setup aps')
            ->select('aps.*, c.nombre AS categoria_nombre, p.codigo, p.nombre AS producto_nombre, cc.nombre AS centro_costo_nombre')
            ->join('stock_categorias c', 'c.id_categoria = aps.id_categoria', 'left')
            ->join('stock_productos p', 'p.id_producto = aps.id_producto', 'left')
            ->join('centros_costo cc', 'cc.id_centro_costo = aps.id_centro_costo', 'left')
            ->where('aps.id_cuenta', $id_cuenta)
            ->orderBy('aps.id_setup', 'DESC')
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

    /**
     * Setup aplicable a un producto: primero por el propio producto, si no
     * hay, por su categoría (regla 23).
     */
    public function getParaProducto(int $idProducto, ?int $idCategoria, int $id_cuenta): array
    {
        $porProducto = $this->where('id_cuenta', $id_cuenta)->where('id_producto', $idProducto)->findAll();
        if (!empty($porProducto)) {
            return ['origen' => 'articulo', 'filas' => $porProducto];
        }

        if ($idCategoria) {
            $porCategoria = $this->where('id_cuenta', $id_cuenta)->where('id_categoria', $idCategoria)->findAll();
            if (!empty($porCategoria)) {
                return ['origen' => 'categoria', 'filas' => $porCategoria];
            }
        }

        return ['origen' => null, 'filas' => []];
    }

    /**
     * Suma de % ya configurado para una categoría o un producto (regla 25:
     * setup + ítem suman <= 100%, acá se valida solo el setup entre sí).
     */
    public function sumaExistente(int $id_cuenta, ?int $idCategoria, ?int $idProducto, ?int $excluirId = null): float
    {
        $q = $this->where('id_cuenta', $id_cuenta);
        if ($idProducto) {
            $q->where('id_producto', $idProducto);
        } else {
            $q->where('id_categoria', $idCategoria)->where('id_producto', null);
        }
        if ($excluirId) {
            $q->where('id_setup !=', $excluirId);
        }
        $filas = $q->findAll();
        return array_sum(array_column($filas, 'porcentaje'));
    }
}
