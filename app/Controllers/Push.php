<?php

namespace App\Controllers;

use App\Models\PushSubscriptionModel;

class Push extends BaseController
{
    protected $pushModel;

    public function __construct()
    {
        $this->pushModel = new PushSubscriptionModel();
    }

    public function suscribir()
    {
        $id_usuario = session('id_usuario');
        $data       = $this->request->getJSON(true);

        $endpoint = $data['endpoint'] ?? null;
        $p256dh   = $data['keys']['p256dh'] ?? null;
        $auth     = $data['keys']['auth'] ?? null;

        if (!$id_usuario || !$endpoint || !$p256dh || !$auth) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'Datos incompletos.']);
        }

        $this->pushModel->guardar((int) $id_usuario, $endpoint, $p256dh, $auth);

        return $this->response->setJSON(['ok' => true, 'csrf_hash' => csrf_hash()]);
    }

    public function desuscribir()
    {
        $data     = $this->request->getJSON(true);
        $endpoint = $data['endpoint'] ?? null;

        if ($endpoint) {
            $this->pushModel->eliminarPorEndpoint($endpoint);
        }

        return $this->response->setJSON(['ok' => true, 'csrf_hash' => csrf_hash()]);
    }
}
