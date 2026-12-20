<?php

namespace App\Controllers\Stock\Compras;

use App\Controllers\BaseController;
use App\Models\Stock\Compras\SolicitudModel;
use App\Models\Stock\ComprasRolModel;

class Aprobaciones extends BaseController
{
    protected SolicitudModel $solicitudModel;
    protected ComprasRolModel $rolModel;

    public function __construct()
    {
        $this->solicitudModel = new SolicitudModel();
        $this->rolModel       = new ComprasRolModel();
    }

    /**
     * [esAdmin, esAprobador].
     */
    private function _acceso(): array
    {
        $esAdmin = session('rol_activo') === 'administrador';
        if ($esAdmin) {
            return [true, true];
        }
        $esAprobador = $this->rolModel->tieneRol((int) session('id_usuario'), (int) session('id_cuenta'), 'aprobador');
        return [false, $esAprobador];
    }

    public function index()
    {
        [, $esAprobador] = $this->_acceso();
        if (!$esAprobador) {
            return redirect()->to('/')->with('error', 'No tenés el rol de aprobador.');
        }

        $id_cuenta = (int) session('id_cuenta');
        return view('stock/compras/aprobaciones/index', [
            'titulo'      => 'Bandeja de Aprobación',
            'solicitudes' => $this->solicitudModel->getPendientes($id_cuenta),
        ]);
    }

    public function ver($id)
    {
        [, $esAprobador] = $this->_acceso();
        if (!$esAprobador) {
            return redirect()->to('/')->with('error', 'No tenés el rol de aprobador.');
        }

        $id_cuenta = (int) session('id_cuenta');
        $solicitud = $this->solicitudModel->conItems((int) $id, $id_cuenta);
        if (!$solicitud) {
            return redirect()->to('/stock/compras/aprobaciones')->with('error', 'Solicitud no encontrada.');
        }

        return view('stock/compras/aprobaciones/ver', [
            'titulo'    => 'Aprobar Solicitud ' . $solicitud['numero'],
            'solicitud' => $solicitud,
        ]);
    }

    public function aprobar($id)
    {
        [, $esAprobador] = $this->_acceso();
        if (!$esAprobador) {
            return redirect()->to('/')->with('error', 'No tenés el rol de aprobador.');
        }

        $id_cuenta = (int) session('id_cuenta');
        $solicitud = $this->solicitudModel->getUno((int) $id, $id_cuenta);
        if (!$solicitud || $solicitud['estado'] !== 'pendiente') {
            return redirect()->to('/stock/compras/aprobaciones')->with('error', 'La solicitud no se puede aprobar.');
        }

        $this->solicitudModel->cambiarEstado((int) $id, 'aprobada', [
            'id_usuario_aprobador' => session('id_usuario'),
            'fecha_aprobacion'     => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/stock/compras/aprobaciones')->with('success', 'Solicitud aprobada.');
    }

    public function rechazar($id)
    {
        [, $esAprobador] = $this->_acceso();
        if (!$esAprobador) {
            return redirect()->to('/')->with('error', 'No tenés el rol de aprobador.');
        }

        $id_cuenta = (int) session('id_cuenta');
        $solicitud = $this->solicitudModel->getUno((int) $id, $id_cuenta);
        if (!$solicitud || $solicitud['estado'] !== 'pendiente') {
            return redirect()->to('/stock/compras/aprobaciones')->with('error', 'La solicitud no se puede rechazar.');
        }

        $rules = ['motivo_rechazo' => 'required|max_length[255]'];
        if (!$this->validate($rules)) {
            return redirect()->to('/stock/compras/aprobaciones/ver/' . $id)->with('error', 'El motivo de rechazo es obligatorio.');
        }

        $this->solicitudModel->cambiarEstado((int) $id, 'rechazada', [
            'id_usuario_aprobador' => session('id_usuario'),
            'fecha_aprobacion'     => date('Y-m-d H:i:s'),
            'motivo_rechazo'       => $this->request->getPost('motivo_rechazo'),
        ]);

        return redirect()->to('/stock/compras/aprobaciones')->with('success', 'Solicitud rechazada.');
    }
}
