<?php

namespace App\Models;

use CodeIgniter\Model;

class AlertaResponsableModel extends Model
{
    protected $table         = 'alerta_responsables';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_cuenta', 'titular_tipo', 'id_usuario'];
    protected $useTimestamps = false;

    public function getListado(int $id_cuenta): array
    {
        return $this->db->table('alerta_responsables ar')
            ->select('ar.*, u.nombre, u.apellido, u.email')
            ->join('usuarios u', 'u.id_usuario = ar.id_usuario')
            ->where('ar.id_cuenta', $id_cuenta)
            ->orderBy('ar.titular_tipo', 'ASC')
            ->orderBy('u.nombre', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Usuarios (id_usuario) responsables de un tipo de titular en una
     * cuenta — usado por EnviarAlertas para rutear el aviso. Si no hay
     * ninguno configurado, el llamador debe caer a los administradores de
     * la cuenta (regla 14 del documento funcional).
     */
    public function getUsuariosResponsables(int $id_cuenta, string $titularTipo): array
    {
        return array_map('intval', $this->where('id_cuenta', $id_cuenta)
            ->where('titular_tipo', $titularTipo)
            ->findColumn('id_usuario') ?? []);
    }

    public function getUna(int $id, int $id_cuenta): ?array
    {
        $fila = $this->find($id);
        if (!$fila || (int) $fila['id_cuenta'] !== $id_cuenta) return null;
        return $fila;
    }
}
