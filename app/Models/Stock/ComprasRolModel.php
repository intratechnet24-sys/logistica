<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class ComprasRolModel extends Model
{
    protected $table         = 'compras_roles';
    protected $primaryKey    = 'id_cuenta'; // compuesta con id_usuario y rol; no se usa find() sobre este modelo
    protected $returnType    = 'array';
    protected $allowedFields = ['id_cuenta', 'id_usuario', 'rol'];
    protected $useTimestamps = false;

    public const ROLES_VALIDOS = ['solicitante', 'aprobador', 'compras'];

    public function getUsuariosDeRol(string $rol, int $id_cuenta): array
    {
        return $this->db->table('compras_roles cr')
            ->select('u.id_usuario, u.nombre, u.apellido')
            ->join('usuarios u', 'u.id_usuario = cr.id_usuario')
            ->where('cr.id_cuenta', $id_cuenta)
            ->where('cr.rol', $rol)
            ->orderBy('u.nombre', 'ASC')
            ->get()->getResultArray();
    }

    public function tieneRol(int $id_usuario, int $id_cuenta, string $rol): bool
    {
        return $this->where('id_cuenta', $id_cuenta)
            ->where('id_usuario', $id_usuario)
            ->where('rol', $rol)
            ->countAllResults() > 0;
    }

    public function tieneAlgunRol(int $id_usuario, int $id_cuenta): bool
    {
        return $this->where('id_cuenta', $id_cuenta)
            ->where('id_usuario', $id_usuario)
            ->countAllResults() > 0;
    }

    /**
     * Reemplaza la lista completa de usuarios con un rol dado, dentro de
     * una cuenta (borra y vuelve a insertar, mismo patrón que
     * AlmacenEncargadoModel::sincronizarEncargados()).
     */
    public function sincronizarRol(string $rol, int $id_cuenta, array $idsUsuarios): void
    {
        $this->db->table('compras_roles')->where('id_cuenta', $id_cuenta)->where('rol', $rol)->delete();
        foreach ($idsUsuarios as $idUsuario) {
            $idUsuario = (int) $idUsuario;
            if ($idUsuario > 0) {
                $this->db->table('compras_roles')->insert(['id_cuenta' => $id_cuenta, 'id_usuario' => $idUsuario, 'rol' => $rol]);
            }
        }
    }
}
