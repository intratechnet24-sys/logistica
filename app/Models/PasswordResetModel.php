<?php

namespace App\Models;

use CodeIgniter\Model;

class PasswordResetModel extends Model
{
    protected $table         = 'password_resets';
    protected $primaryKey    = 'id_reset';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_usuario', 'token', 'estado'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    // Ventana de validez corta (es un flujo de seguridad de cuenta, no de
    // onboarding como las invitaciones, que duran 7 días).
    const HORAS_VALIDEZ = 1;

    public function findByToken(string $token): ?array
    {
        $vencimiento = date('Y-m-d H:i:s', strtotime('-' . self::HORAS_VALIDEZ . ' hours'));

        return $this->where('token', $token)
            ->where('estado', 'pendiente')
            ->where('created_at >=', $vencimiento)
            ->first();
    }

    /**
     * Invalida cualquier pedido de reseteo anterior todavía pendiente de este
     * usuario, para que solo el último link enviado funcione.
     */
    public function invalidarPendientesDeUsuario(int $idUsuario): void
    {
        $this->where('id_usuario', $idUsuario)
            ->where('estado', 'pendiente')
            ->set(['estado' => 'usado'])
            ->update();
    }
}
