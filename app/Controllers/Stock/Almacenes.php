<?php

namespace App\Controllers\Stock;

use App\Controllers\BaseController;
use App\Models\Stock\AlmacenModel;
use App\Models\Stock\AlmacenEncargadoModel;
use App\Models\CuentaUsuarioModel;

class Almacenes extends BaseController
{
    protected AlmacenModel $almacenModel;
    protected AlmacenEncargadoModel $encargadoModel;
    protected CuentaUsuarioModel $cuentaUsuarioModel;

    public function __construct()
    {
        $this->almacenModel       = new AlmacenModel();
        $this->encargadoModel     = new AlmacenEncargadoModel();
        $this->cuentaUsuarioModel = new CuentaUsuarioModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('stock/almacenes/index', [
            'titulo'    => 'Almacenes / Depósitos',
            'almacenes' => $this->almacenModel->conEstadisticas($id_cuenta),
        ]);
    }

    public function nuevo()
    {
        return view('stock/almacenes/form', [
            'titulo'     => 'Nuevo Almacén',
            'almacen'    => null,
            'usuarios'   => $this->cuentaUsuarioModel->getAdminsYColaboradoresDeCuenta((int) session('id_cuenta')),
            'encargados' => [],
        ]);
    }

    public function guardar()
    {
        $rules = [
            'codigo' => 'required|max_length[20]',
            'nombre' => 'required|max_length[100]',
        ];
        if (!$this->validate($rules)) {
            return view('stock/almacenes/form', [
                'titulo'     => 'Nuevo Almacén',
                'almacen'    => null,
                'usuarios'   => $this->cuentaUsuarioModel->getAdminsYColaboradoresDeCuenta((int) session('id_cuenta')),
                'encargados' => [],
                'validation' => $this->validator,
            ]);
        }

        $this->almacenModel->save([
            'id_cuenta'   => session('id_cuenta') ?: null,
            'codigo'      => $this->request->getPost('codigo'),
            'nombre'      => $this->request->getPost('nombre'),
            'descripcion' => $this->request->getPost('descripcion'),
            'estado'      => 1,
        ]);
        $idAlmacen = $this->almacenModel->getInsertID();

        $this->encargadoModel->sincronizarEncargados($idAlmacen, $this->request->getPost('encargados') ?? []);

        return redirect()->to('/stock/almacenes')->with('success', 'Almacén registrado correctamente.');
    }

    public function editar($id)
    {
        $almacen = $this->almacenModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$almacen) {
            return redirect()->to('/stock/almacenes')->with('error', 'Almacén no encontrado.');
        }

        return view('stock/almacenes/form', [
            'titulo'     => 'Editar Almacén',
            'almacen'    => $almacen,
            'usuarios'   => $this->cuentaUsuarioModel->getAdminsYColaboradoresDeCuenta((int) session('id_cuenta')),
            'encargados' => array_column($this->encargadoModel->getEncargados((int) $id), 'id_usuario'),
        ]);
    }

    public function actualizar($id)
    {
        $almacen = $this->almacenModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$almacen) {
            return redirect()->to('/stock/almacenes')->with('error', 'Almacén no encontrado.');
        }

        $rules = [
            'codigo' => 'required|max_length[20]',
            'nombre' => 'required|max_length[100]',
        ];
        if (!$this->validate($rules)) {
            return view('stock/almacenes/form', [
                'titulo'     => 'Editar Almacén',
                'almacen'    => $almacen,
                'usuarios'   => $this->cuentaUsuarioModel->getAdminsYColaboradoresDeCuenta((int) session('id_cuenta')),
                'encargados' => array_column($this->encargadoModel->getEncargados((int) $id), 'id_usuario'),
                'validation' => $this->validator,
            ]);
        }

        $this->almacenModel->update($id, [
            'codigo'      => $this->request->getPost('codigo'),
            'nombre'      => $this->request->getPost('nombre'),
            'descripcion' => $this->request->getPost('descripcion'),
            'estado'      => $this->request->getPost('estado') ?? 1,
        ]);

        $this->encargadoModel->sincronizarEncargados((int) $id, $this->request->getPost('encargados') ?? []);

        return redirect()->to('/stock/almacenes')->with('success', 'Almacén actualizado correctamente.');
    }

    public function eliminar($id)
    {
        $almacen = $this->almacenModel->getUno((int) $id, (int) session('id_cuenta'));
        if ($almacen) {
            $this->almacenModel->update($id, ['estado' => 0]);
        }
        return redirect()->to('/stock/almacenes')->with('success', 'Almacén desactivado.');
    }
}
