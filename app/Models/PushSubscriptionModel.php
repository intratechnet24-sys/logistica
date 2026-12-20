<?php

namespace App\Models;

use CodeIgniter\Model;

class PushSubscriptionModel extends Model
{
    protected $table         = 'push_subscriptions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_usuario', 'endpoint', 'p256dh', 'auth'];
    protected $useTimestamps = false;

    public function guardar(int $idUsuario, string $endpoint, string $p256dh, string $auth): void
    {
        // Evita duplicados: si ya existía esta suscripción (mismo endpoint) la reemplaza.
        $this->where('endpoint', $endpoint)->delete();
        $this->insert([
            'id_usuario' => $idUsuario,
            'endpoint'   => $endpoint,
            'p256dh'     => $p256dh,
            'auth'       => $auth,
        ]);
    }

    public function getPorUsuario(int $idUsuario): array
    {
        return $this->where('id_usuario', $idUsuario)->findAll();
    }

    public function eliminarPorEndpoint(string $endpoint): void
    {
        $this->where('endpoint', $endpoint)->delete();
    }
}
