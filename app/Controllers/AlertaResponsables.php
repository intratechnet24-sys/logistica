<?php

namespace App\Controllers;

use App\Models\AlertaResponsableModel;
use App\Models\CuentaUsuarioModel;

class AlertaResponsables extends BaseController
{
    protected AlertaResponsableModel $model;
    protected CuentaUsuarioModel $cuentaUsuarioModel;

    const TITULARES = ['vehiculo' => 'Vehículo', 'personal' => 'Personal', 'empresa' => 'Empresa'];

    public function __construct()
    {
        $this->model              = new AlertaResponsableModel();
        $this->cuentaUsuarioModel = new CuentaUsuarioModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('alerta_responsables/index', [
            'titulo'       => 'Responsables de Alertas',
            'responsables' => $this->model->getListado($id_cuenta),
            'usuarios'     => $this->cuentaUsuarioModel->getAdminsYColaboradoresDeCuenta($id_cuenta),
            'titulares'    => self::TITULARES,
        ]);
    }

    public function guardar()
    {
        $id_cuenta    = (int) session('id_cuenta');
        $titularTipo  = (string) $this->request->getPost('titular_tipo');
        $idUsuario    = (int) $this->request->getPost('id_usuario');

        if (!array_key_exists($titularTipo, self::TITULARES) || !$idUsuario) {
            return redirect()->to('/alerta-responsables')->with('error', 'Elegí un titular y un usuario.');
        }

        $usuarios = array_column($this->cuentaUsuarioModel->getAdminsYColaboradoresDeCuenta($id_cuenta), 'id_usuario');
        if (!in_array($idUsuario, array_map('intval', $usuarios), true)) {
            return redirect()->to('/alerta-responsables')->with('error', 'Usuario no válido para esta cuenta.');
        }

        $existe = $this->model->where('id_cuenta', $id_cuenta)
            ->where('titular_tipo', $titularTipo)
            ->where('id_usuario', $idUsuario)
            ->countAllResults() > 0;
        if ($existe) {
            return redirect()->to('/alerta-responsables')->with('error', 'Ese usuario ya es responsable de ese titular.');
        }

        $this->model->insert([
            'id_cuenta'    => $id_cuenta,
            'titular_tipo' => $titularTipo,
            'id_usuario'   => $idUsuario,
        ]);

        return redirect()->to('/alerta-responsables')->with('success', 'Responsable agregado.');
    }

    public function eliminar($id)
    {
        $fila = $this->model->getUna((int) $id, (int) session('id_cuenta'));
        if (!$fila) return redirect()->to('/alerta-responsables')->with('error', 'Registro no encontrado.');

        $this->model->delete($id);
        return redirect()->to('/alerta-responsables')->with('success', 'Responsable quitado.');
    }
}
