<?php

namespace App\Controllers;

use App\Models\ClienteModel;
use App\Models\ProvinciaModel;
use App\Models\LocalidadModel;
use App\Models\Gva53Model;

class Clientes extends BaseController
{
    protected $clienteModel;
    protected $provinciaModel;
    protected $localidadModel;
    protected $gva53Model;

    public function __construct()
    {
        $this->clienteModel  = new ClienteModel();
        $this->provinciaModel = new ProvinciaModel();
        $this->localidadModel = new LocalidadModel();
        $this->gva53Model     = new Gva53Model();
    }

    public function index()
    {
        $id_cuenta = (int)session('id_cuenta');
        return view('clientes/index', [
            'titulo'     => 'Clientes',
            'clientes'   => $id_cuenta ? $this->clienteModel->getListado($id_cuenta) : [],
            'sin_cuenta' => !$id_cuenta,
        ]);
    }

    public function nuevo()
    {
        if (!(int)session('id_cuenta')) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa antes de continuar.');
        }
        return view('clientes/form', [
            'titulo'     => 'Nuevo Cliente',
            'cliente'    => null,
            'provincias' => $this->provinciaModel->orderBy('provincia', 'ASC')->findAll(),
            'localidades'=> [],
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int)session('id_cuenta');
        if (!$id_cuenta) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa antes de continuar.');
        }

        if (!$this->validate([
            'cod_cliente'  => 'required|max_length[30]',
            'razon_social' => 'required|max_length[150]',
            'cuit'         => 'required|regex_match[/^\d{2}-\d{8}-\d{1}$/]|cuitValido',
        ], [
            'cuit' => ['regex_match' => 'El CUIT debe tener el formato 20-12345678-9.'],
        ])) {
            return view('clientes/form', [
                'titulo'     => 'Nuevo Cliente',
                'cliente'    => null,
                'provincias' => $this->provinciaModel->orderBy('provincia', 'ASC')->findAll(),
                'localidades'=> [],
                'validation' => $this->validator,
            ]);
        }

        $cod_cliente = trim((string) $this->request->getPost('cod_cliente'));
        if ($this->clienteModel->codigoExiste($id_cuenta, $cod_cliente)) {
            $this->validator->setError('cod_cliente', 'Ya existe un cliente con ese código.');
            return view('clientes/form', [
                'titulo'     => 'Nuevo Cliente',
                'cliente'    => null,
                'provincias' => $this->provinciaModel->orderBy('provincia', 'ASC')->findAll(),
                'localidades'=> [],
                'validation' => $this->validator,
            ]);
        }

        $this->clienteModel->insert([
            'cuenta_id'    => $id_cuenta,
            'cod_cliente'  => $cod_cliente,
            'razon_social' => $this->request->getPost('razon_social'),
            'cuit'         => $this->request->getPost('cuit'),
            'direccion'    => $this->request->getPost('direccion'),
            'id_provincia' => $this->request->getPost('id_provincia') ?: null,
            'id_localidad' => $this->request->getPost('id_localidad') ?: null,
            'lat'          => $this->request->getPost('lat') ?: null,
            'lng'          => $this->request->getPost('lng') ?: null,
        ]);

        return redirect()->to('/clientes')->with('success', 'Cliente registrado correctamente.');
    }

    public function editar($id)
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/clientes')->with('error', 'Los conductores solo pueden cargar clientes nuevos.');
        }
        if (!(int)session('id_cuenta')) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa antes de continuar.');
        }
        $cliente = $this->_getCliente((int) $id);
        if (!$cliente) {
            return redirect()->to('/clientes')->with('error', 'Cliente no encontrado.');
        }

        $localidades = !empty($cliente['id_provincia'])
            ? $this->localidadModel->getPorProvincia($cliente['id_provincia'])
            : [];

        return view('clientes/form', [
            'titulo'     => 'Editar Cliente',
            'cliente'    => $cliente,
            'provincias' => $this->provinciaModel->orderBy('provincia', 'ASC')->findAll(),
            'localidades'=> $localidades,
        ]);
    }

    public function actualizar($id)
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/clientes')->with('error', 'Los conductores solo pueden cargar clientes nuevos.');
        }
        $id_cuenta = (int)session('id_cuenta');
        if (!$id_cuenta) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa antes de continuar.');
        }

        $cliente = $this->_getCliente((int) $id);
        if (!$cliente) {
            return redirect()->to('/clientes')->with('error', 'Cliente no encontrado.');
        }

        if (!$this->validate([
            'cod_cliente'  => 'required|max_length[30]',
            'razon_social' => 'required|max_length[150]',
            'cuit'         => 'required|regex_match[/^\d{2}-\d{8}-\d{1}$/]|cuitValido',
        ], [
            'cuit' => ['regex_match' => 'El CUIT debe tener el formato 20-12345678-9.'],
        ])) {
            return view('clientes/form', [
                'titulo'     => 'Editar Cliente',
                'cliente'    => $cliente,
                'provincias' => $this->provinciaModel->orderBy('provincia', 'ASC')->findAll(),
                'localidades'=> !empty($cliente['id_provincia'])
                    ? $this->localidadModel->getPorProvincia($cliente['id_provincia'])
                    : [],
                'validation' => $this->validator,
            ]);
        }

        $cod_cliente = trim((string) $this->request->getPost('cod_cliente'));
        if ($this->clienteModel->codigoExiste($id_cuenta, $cod_cliente, (int) $id)) {
            $this->validator->setError('cod_cliente', 'Ya existe un cliente con ese código.');
            return view('clientes/form', [
                'titulo'     => 'Editar Cliente',
                'cliente'    => $cliente,
                'provincias' => $this->provinciaModel->orderBy('provincia', 'ASC')->findAll(),
                'localidades'=> !empty($cliente['id_provincia'])
                    ? $this->localidadModel->getPorProvincia($cliente['id_provincia'])
                    : [],
                'validation' => $this->validator,
            ]);
        }

        $this->clienteModel->update($id, [
            'cod_cliente'  => $cod_cliente,
            'razon_social' => $this->request->getPost('razon_social'),
            'cuit'         => $this->request->getPost('cuit'),
            'direccion'    => $this->request->getPost('direccion'),
            'id_provincia' => $this->request->getPost('id_provincia') ?: null,
            'id_localidad' => $this->request->getPost('id_localidad') ?: null,
            'lat'          => $this->request->getPost('lat') ?: null,
            'lng'          => $this->request->getPost('lng') ?: null,
        ]);

        return redirect()->to('/clientes')->with('success', 'Cliente actualizado correctamente.');
    }

    public function eliminar($id)
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/clientes')->with('error', 'Los conductores solo pueden cargar clientes nuevos.');
        }
        if (!$this->_getCliente((int) $id)) {
            return redirect()->to('/clientes')->with('error', 'Cliente no encontrado.');
        }

        $this->clienteModel->delete($id);
        return redirect()->to('/clientes')->with('success', 'Cliente eliminado.');
    }

    public function compras($id)
    {
        $id_cuenta = (int)session('id_cuenta');
        if (!$id_cuenta) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa antes de continuar.');
        }

        $cliente = $this->_getCliente((int) $id);
        if (!$cliente) {
            return redirect()->to('/clientes')->with('error', 'Cliente no encontrado.');
        }

        $desde     = date('Y-m-d', strtotime('-30 days'));
        $articulos = $this->gva53Model->getResumenPorArticulo($id_cuenta, $cliente['cod_cliente'], $desde);

        return view('clientes/compras', [
            'titulo'    => 'Compras de ' . $cliente['razon_social'],
            'cliente'   => $cliente,
            'articulos' => $articulos,
            'desde'     => $desde,
        ]);
    }

    /**
     * Busca un cliente por id y valida que pertenezca a la cuenta activa.
     * Devuelve null si no existe o es de otra cuenta (evita IDOR).
     */
    private function _getCliente(int $id): ?array
    {
        $cliente = $this->clienteModel->find($id);
        if (!$cliente || (int) $cliente['cuenta_id'] !== (int) session('id_cuenta')) return null;
        return $cliente;
    }
}
