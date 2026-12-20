<?php

namespace App\Controllers;

use App\Models\ProveedorModel;
use App\Models\LocalidadModel;
use App\Models\ProvinciaModel;
use App\Models\Stock\CategoriaModel;

class Proveedores extends BaseController
{
    protected $proveedorModel;
    protected $localidadModel;
    protected $provinciaModel;
    protected $categoriaModel;

    public function __construct()
    {
        $this->proveedorModel = new ProveedorModel();
        $this->localidadModel = new LocalidadModel();
        $this->provinciaModel = new ProvinciaModel();
        $this->categoriaModel = new CategoriaModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('proveedores/index', [
            'titulo'      => 'Proveedores',
            'proveedores' => $this->proveedorModel->getListado($id_cuenta),
        ]);
    }

    public function nuevo()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('proveedores/form', [
            'titulo'      => 'Nuevo Proveedor',
            'proveedor'   => null,
            'provincias'  => $this->provinciaModel->orderBy('provincia', 'ASC')->findAll(),
            'localidades' => [],
            'rubros'      => $this->categoriaModel->getListado($id_cuenta, true),
            'rubrosElegidos' => [],
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');
        $rules = [
            'razon_social'  => ['label' => 'Razón social', 'rules' => 'required|min_length[2]|max_length[200]'],
            'cuit_cuil_dni' => ['label' => 'CUIT / CUIL / DNI', 'rules' => 'permit_empty|max_length[20]|cuitValido'],
            'email'         => ['label' => 'Email', 'rules' => 'permit_empty|valid_email'],
        ];

        if (!$this->validate($rules)) {
            return view('proveedores/form', [
                'titulo'      => 'Nuevo Proveedor',
                'proveedor'   => null,
                'provincias'  => $this->provinciaModel->orderBy('provincia', 'ASC')->findAll(),
                'localidades' => $this->request->getPost('id_provincia')
                    ? $this->localidadModel->getPorProvincia($this->request->getPost('id_provincia'))
                    : [],
                'rubros'         => $this->categoriaModel->getListado($id_cuenta, true),
                'rubrosElegidos' => array_map('intval', (array) $this->request->getPost('rubros')),
                'validation'  => $this->validator,
            ]);
        }

        $this->proveedorModel->save([
            'id_cuenta'      => $id_cuenta,
            'razon_social'   => $this->request->getPost('razon_social'),
            'cuit_cuil_dni'  => $this->request->getPost('cuit_cuil_dni'),
            'direccion'      => $this->request->getPost('direccion'),
            'id_localidad'   => $this->request->getPost('id_localidad') ?: null,
            'telefono'       => $this->request->getPost('telefono'),
            'whatsapp'       => $this->request->getPost('whatsapp'),
            'email'          => $this->request->getPost('email'),
            'condicion_pago' => $this->request->getPost('condicion_pago'),
        ]);
        $idProveedor = $this->proveedorModel->getInsertID();
        $this->proveedorModel->sincronizarRubros($idProveedor, (array) $this->request->getPost('rubros'));

        return redirect()->to('/proveedores')->with('success', 'Proveedor registrado correctamente.');
    }

    public function editar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $proveedor = $this->proveedorModel->getUno((int) $id, $id_cuenta);
        if (!$proveedor) return redirect()->to('/proveedores')->with('error', 'Proveedor no encontrado.');

        $localidades = $proveedor['id_provincia']
            ? $this->localidadModel->getPorProvincia($proveedor['id_provincia'])
            : [];

        return view('proveedores/form', [
            'titulo'      => 'Editar Proveedor',
            'proveedor'   => $proveedor,
            'provincias'  => $this->provinciaModel->orderBy('provincia', 'ASC')->findAll(),
            'localidades' => $localidades,
            'rubros'         => $this->categoriaModel->getListado($id_cuenta, true),
            'rubrosElegidos' => array_column($this->proveedorModel->getRubros((int) $id), 'id_categoria'),
        ]);
    }

    public function actualizar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $proveedor = $this->proveedorModel->getUno((int) $id, $id_cuenta);
        if (!$proveedor) return redirect()->to('/proveedores')->with('error', 'Proveedor no encontrado.');

        $rules = [
            'razon_social'  => ['label' => 'Razón social', 'rules' => 'required|min_length[2]|max_length[200]'],
            'cuit_cuil_dni' => ['label' => 'CUIT / CUIL / DNI', 'rules' => 'permit_empty|max_length[20]|cuitValido'],
            'email'         => ['label' => 'Email', 'rules' => 'permit_empty|valid_email'],
        ];

        if (!$this->validate($rules)) {
            $localidades = $this->request->getPost('id_provincia')
                ? $this->localidadModel->getPorProvincia($this->request->getPost('id_provincia'))
                : [];
            return view('proveedores/form', [
                'titulo'      => 'Editar Proveedor',
                'proveedor'   => $proveedor,
                'provincias'  => $this->provinciaModel->orderBy('provincia', 'ASC')->findAll(),
                'localidades' => $localidades,
                'rubros'         => $this->categoriaModel->getListado($id_cuenta, true),
                'rubrosElegidos' => array_map('intval', (array) $this->request->getPost('rubros')),
                'validation'  => $this->validator,
            ]);
        }

        $this->proveedorModel->update($id, [
            'razon_social'   => $this->request->getPost('razon_social'),
            'cuit_cuil_dni'  => $this->request->getPost('cuit_cuil_dni'),
            'direccion'      => $this->request->getPost('direccion'),
            'id_localidad'   => $this->request->getPost('id_localidad') ?: null,
            'telefono'       => $this->request->getPost('telefono'),
            'whatsapp'       => $this->request->getPost('whatsapp'),
            'email'          => $this->request->getPost('email'),
            'condicion_pago' => $this->request->getPost('condicion_pago'),
        ]);
        $this->proveedorModel->sincronizarRubros((int) $id, (array) $this->request->getPost('rubros'));

        return redirect()->to('/proveedores')->with('success', 'Proveedor actualizado correctamente.');
    }

    public function eliminar($id)
    {
        $proveedor = $this->proveedorModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$proveedor) return redirect()->to('/proveedores')->with('error', 'Proveedor no encontrado.');

        $this->proveedorModel->delete($id);
        return redirect()->to('/proveedores')->with('success', 'Proveedor eliminado.');
    }

    // AJAX: retorna localidades por provincia
    public function localidadesPorProvincia($id_provincia)
    {
        $localidades = $this->localidadModel->getPorProvincia($id_provincia);
        return $this->response->setJSON($localidades);
    }

    public function buscarAjax()
    {
        $q = trim($this->request->getGet('q') ?? '');

        $proveedores = db_connect()->table('proveedores p')
            ->select('p.id_proveedor, p.razon_social')
            ->where('p.id_cuenta', (int) session('id_cuenta'))
            ->like('p.razon_social', $q)
            ->orderBy('p.razon_social', 'ASC')
            ->limit(10)
            ->get()->getResultArray();

        return $this->response->setJSON($proveedores);
    }
}
