<?php

namespace App\Models;

use CodeIgniter\Model;

class InvitacionModel extends Model
{
    protected $table         = 'invitaciones';
    protected $primaryKey    = 'id_invitacion';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_cuenta', 'nombre', 'apellido', 'email', 'rol', 'token', 'estado'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    // Las invitaciones son válidas por 7 días desde su creación (coincide con
    // el texto del email de invitación).
    const DIAS_VALIDEZ = 7;

    public function findByToken(string $token)
    {
        $vencimiento = date('Y-m-d H:i:s', strtotime('-' . self::DIAS_VALIDEZ . ' days'));

        return $this->db->table('invitaciones i')
            ->select('i.*, c.nombre_cuenta')
            ->join('cuentas c', 'c.id_cuenta = i.id_cuenta', 'left')
            ->where('i.token', $token)
            ->where('i.estado', 'pendiente')
            ->where('i.created_at >=', $vencimiento)
            ->get()->getRowArray();
    }

    public function getPendientesDeCuenta(int $id_cuenta)
    {
        return $this->where('id_cuenta', $id_cuenta)
                    ->where('estado', 'pendiente')
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
    }
}
