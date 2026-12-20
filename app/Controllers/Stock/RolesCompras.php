<?php

namespace App\Controllers\Stock;

use App\Controllers\BaseController;
use App\Models\Stock\ComprasRolModel;
use App\Models\CuentaUsuarioModel;

class RolesCompras extends BaseController
{
    protected ComprasRolModel $rolModel;
    protected CuentaUsuarioModel $cuentaUsuarioModel;

    public function __construct()
    {
        $this->rolModel           = new ComprasRolModel();
        $this->cuentaUsuarioModel = new CuentaUsuarioModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        $usuarios  = $this->cuentaUsuarioModel->getAdminsYColaboradoresDeCuenta($id_cuenta);

        $actuales = [];
        foreach (ComprasRolModel::ROLES_VALIDOS as $rol) {
            $actuales[$rol] = array_column($this->rolModel->getUsuariosDeRol($rol, $id_cuenta), 'id_usuario');
        }

        return view('stock/roles_compras/index', [
            'titulo'   => 'Roles de Compras',
            'usuarios' => $usuarios,
            'actuales' => $actuales,
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');

        foreach (ComprasRolModel::ROLES_VALIDOS as $rol) {
            $this->rolModel->sincronizarRol($rol, $id_cuenta, (array) $this->request->getPost($rol));
        }

        return redirect()->to('/stock/roles-compras')->with('success', 'Roles de compras actualizados correctamente.');
    }
}
