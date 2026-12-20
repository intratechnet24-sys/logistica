<?php

namespace App\Controllers;

use App\Models\TipoAccesorioModel;
use App\Models\MarcaModel;

class TipoAccesorios extends BaseController
{
    protected $model;
    protected $marcaModel;

    public function __construct()
    {
        $this->model      = new TipoAccesorioModel();
        $this->marcaModel = new MarcaModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('tipo_accesorios/index', [
            'titulo'    => 'Tipos Accesorios / Componentes',
            'tipos'     => $this->model->getListadoConMarcas($id_cuenta),
            'marcas'    => $this->marcaModel->getListado($id_cuenta),
            'id_cuenta' => $id_cuenta,
        ]);
    }

    public function guardar()
    {
        $nombre = trim($this->request->getPost('nombre'));
        if (!$nombre) {
            return redirect()->to('/tipo-accesorios')->with('error', 'El nombre es requerido.');
        }
        $this->model->insert([
            'nombre'    => $nombre,
            'id_cuenta' => session('id_cuenta') ?: null,
        ]);
        return redirect()->to('/tipo-accesorios')->with('success', 'Tipo de accesorio registrado.');
    }

    public function actualizar($id)
    {
        $tipo = $this->model->getUno((int) $id, (int) session('id_cuenta'));
        if (!$tipo) {
            return redirect()->to('/tipo-accesorios')->with('error', 'Tipo no encontrado.');
        }

        $nombre = trim($this->request->getPost('nombre'));
        if (!$nombre) {
            return redirect()->to('/tipo-accesorios')->with('error', 'El nombre es requerido.');
        }
        $this->model->update($id, ['nombre' => $nombre]);
        return redirect()->to('/tipo-accesorios')->with('success', 'Tipo de accesorio actualizado.');
    }

    public function eliminar($id)
    {
        $tipo = $this->model->getUno((int) $id, (int) session('id_cuenta'));
        if (!$tipo) {
            return redirect()->to('/tipo-accesorios')->with('error', 'Tipo no encontrado.');
        }
        if ($this->model->enUso((int) $id)) {
            return redirect()->to('/tipo-accesorios')->with('error', 'No se puede eliminar: hay accesorios usando este tipo.');
        }
        $this->model->delete($id);
        return redirect()->to('/tipo-accesorios')->with('success', 'Tipo de accesorio eliminado.');
    }

    public function sincronizarMarcas($id)
    {
        $tipo = $this->model->getUno((int) $id, (int) session('id_cuenta'));
        if (!$tipo) {
            return redirect()->to('/tipo-accesorios')->with('error', 'Tipo no encontrado.');
        }

        $marcas = $this->request->getPost('marcas') ?? [];
        $this->marcaModel->sincronizarMarcasDeTipo((int)$id, $marcas);
        return redirect()->to('/tipo-accesorios')->with('success', 'Marcas actualizadas.');
    }
}
