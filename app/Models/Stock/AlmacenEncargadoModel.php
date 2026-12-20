<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class AlmacenEncargadoModel extends Model
{
    protected $table         = 'stock_almacen_encargados';
    protected $primaryKey    = 'id_almacen'; // compuesta con id_usuario; no se usa find() sobre este modelo
    protected $returnType    = 'array';
    protected $allowedFields = ['id_almacen', 'id_usuario'];
    protected $useTimestamps = false;

    public function getEncargados(int $idAlmacen): array
    {
        return $this->db->table('stock_almacen_encargados e')
            ->select('u.id_usuario, u.nombre, u.apellido, u.email')
            ->join('usuarios u', 'u.id_usuario = e.id_usuario')
            ->where('e.id_almacen', $idAlmacen)
            ->orderBy('u.nombre', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * IDs de los almacenes (de esta cuenta) de los que el usuario es encargado.
     */
    public function getIdsAlmacenesDeUsuario(int $idUsuario, int $idCuenta): array
    {
        $rows = $this->db->table('stock_almacen_encargados e')
            ->select('e.id_almacen')
            ->join('stock_almacenes a', 'a.id_almacen = e.id_almacen')
            ->where('e.id_usuario', $idUsuario)
            ->where('a.id_cuenta', $idCuenta)
            ->get()->getResultArray();

        return array_map('intval', array_column($rows, 'id_almacen'));
    }

    public function esEncargadoDeAlgunAlmacen(int $idUsuario, int $idCuenta): bool
    {
        return $this->db->table('stock_almacen_encargados e')
            ->join('stock_almacenes a', 'a.id_almacen = e.id_almacen')
            ->where('e.id_usuario', $idUsuario)
            ->where('a.id_cuenta', $idCuenta)
            ->countAllResults() > 0;
    }

    /**
     * Reemplaza la lista completa de encargados de un almacén (borra y
     * vuelve a insertar, igual que el patrón ya usado para marca_tipo_accesorio).
     */
    public function sincronizarEncargados(int $idAlmacen, array $idsUsuarios): void
    {
        $this->db->table('stock_almacen_encargados')->where('id_almacen', $idAlmacen)->delete();
        foreach ($idsUsuarios as $idUsuario) {
            $idUsuario = (int) $idUsuario;
            if ($idUsuario > 0) {
                $this->db->table('stock_almacen_encargados')->insert(['id_almacen' => $idAlmacen, 'id_usuario' => $idUsuario]);
            }
        }
    }
}
