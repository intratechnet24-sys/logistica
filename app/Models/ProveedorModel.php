<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Models\TipoDocumentacionModel;
use App\Models\DocumentacionModel;

class ProveedorModel extends Model
{
    protected $table            = 'proveedores';
    protected $primaryKey       = 'id_proveedor';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_cuenta', 'cuit_cuil_dni', 'razon_social', 'direccion', 'id_localidad', 'telefono', 'whatsapp', 'email', 'condicion_pago'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = '';

    public function getListado(int $id_cuenta)
    {
        return $this->db->table('proveedores p')
            ->select('p.*, l.localidad, pr.provincia, pr.id_provincia')
            ->join('localidades l',  'l.id_localidad = p.id_localidad', 'left')
            ->join('provincias pr',  'pr.id_provincia = l.id_provincia', 'left')
            ->where('p.id_cuenta', $id_cuenta)
            ->orderBy('p.razon_social', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Devuelve el proveedor solo si pertenece a la cuenta indicada (evita IDOR).
     */
    public function getUno(int $id, int $id_cuenta): ?array
    {
        $row = $this->db->table('proveedores p')
            ->select('p.*, l.localidad, pr.provincia, pr.id_provincia')
            ->join('localidades l',  'l.id_localidad = p.id_localidad', 'left')
            ->join('provincias pr',  'pr.id_provincia = l.id_provincia', 'left')
            ->where('p.id_proveedor', $id)
            ->get()->getRowArray();

        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }

    public function getProveedorDeUsuario(int $id_usuario): ?array
    {
        return $this->db->table('proveedores p')
            ->select('p.*, up.rol, l.localidad, pr.provincia, pr.id_provincia')
            ->join('usuariosproveedores up', 'up.id_proveedor = p.id_proveedor')
            ->join('localidades l', 'l.id_localidad = p.id_localidad', 'left')
            ->join('provincias pr', 'pr.id_provincia = l.id_provincia', 'left')
            ->where('up.id_usuario', $id_usuario)
            ->get()->getRowArray();
    }

    public function getRubros(int $idProveedor): array
    {
        return $this->db->table('proveedor_rubros pr')
            ->select('c.id_categoria, c.nombre')
            ->join('stock_categorias c', 'c.id_categoria = pr.id_categoria')
            ->where('pr.id_proveedor', $idProveedor)
            ->orderBy('c.nombre', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Reemplaza la lista completa de rubros de un proveedor (borra y vuelve
     * a insertar, mismo patrón que AlmacenEncargadoModel::sincronizarEncargados()).
     */
    public function sincronizarRubros(int $idProveedor, array $idsCategorias): void
    {
        $this->db->table('proveedor_rubros')->where('id_proveedor', $idProveedor)->delete();
        foreach ($idsCategorias as $idCategoria) {
            $idCategoria = (int) $idCategoria;
            if ($idCategoria > 0) {
                $this->db->table('proveedor_rubros')->insert(['id_proveedor' => $idProveedor, 'id_categoria' => $idCategoria]);
            }
        }
    }

    /**
     * Legajo completo (regla 3 de Compras — bloquea emitir una OC): todos
     * los tipos de documentación activos con titular_tipo='proveedor' de
     * la cuenta tienen un documento vigente o por_vencer cargado para este
     * proveedor. Si la cuenta no tiene ningún tipo "proveedor" activo, no
     * hay nada que exigir y se considera completo.
     */
    public function legajoCompleto(int $idProveedor, int $id_cuenta): bool
    {
        $tipos = (new TipoDocumentacionModel())->getListado($id_cuenta, 'proveedor', true);
        if (empty($tipos)) {
            return true;
        }

        $docs = (new DocumentacionModel())->getPorTitular('proveedor', $idProveedor, $id_cuenta);
        $estadosPorTipo = [];
        foreach ($docs as $d) {
            $estadosPorTipo[(int) $d['idtipodocumentacion']] = $d['estado'];
        }

        foreach ($tipos as $t) {
            $estado = $estadosPorTipo[(int) $t['idtipodocumentacion']] ?? null;
            if (!in_array($estado, ['vigente', 'por_vencer'], true)) {
                return false;
            }
        }
        return true;
    }
}
