<?php

namespace App\Controllers;

use App\Models\TipoServicioModel;

class TipoServicios extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new TipoServicioModel();
    }

    public function index()
    {
        return view('tipo_servicios/index', [
            'titulo' => 'Tipos de Servicio',
            'tipos'  => $this->model->getListado(),
        ]);
    }

    public function guardar()
    {
        $nombre = trim($this->request->getPost('nombre'));
        if (!$nombre) {
            return redirect()->to('/tipo-servicios')->with('error', 'El nombre es requerido.');
        }
        $this->model->insert(['nombre' => $nombre]);
        return redirect()->to('/tipo-servicios')->with('success', 'Tipo de servicio registrado.');
    }

    public function actualizar($id)
    {
        $nombre = trim($this->request->getPost('nombre'));
        if (!$nombre) {
            return redirect()->to('/tipo-servicios')->with('error', 'El nombre es requerido.');
        }
        $this->model->update($id, ['nombre' => $nombre]);
        return redirect()->to('/tipo-servicios')->with('success', 'Tipo de servicio actualizado.');
    }

    public function eliminar($id)
    {
        $this->model->delete($id);
        return redirect()->to('/tipo-servicios')->with('success', 'Tipo de servicio eliminado.');
    }
}
