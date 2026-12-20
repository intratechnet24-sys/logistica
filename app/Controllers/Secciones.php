<?php

namespace App\Controllers;

use App\Models\SeccionModel;

class Secciones extends BaseController
{
    protected $model;

    public function __construct()
    {
        $this->model = new SeccionModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('secciones/index', [
            'titulo'    => 'Secciones',
            'secciones' => $this->model->getListado($id_cuenta),
            'id_cuenta' => $id_cuenta,
        ]);
    }

    public function guardar()
    {
        $nombre = trim($this->request->getPost('nombre'));
        if (!$nombre) {
            return redirect()->to('/secciones')->with('error', 'El nombre es requerido.');
        }
        $this->model->save([
            'nombre'    => $nombre,
            'id_cuenta' => session('id_cuenta') ?: null,
        ]);
        return redirect()->to('/secciones')->with('success', 'Sección registrada.');
    }

    public function actualizar($id)
    {
        $seccion = $this->model->getUna((int) $id, (int) session('id_cuenta'));
        if (!$seccion) {
            return redirect()->to('/secciones')->with('error', 'Sección no encontrada.');
        }

        $nombre = trim($this->request->getPost('nombre'));
        if (!$nombre) {
            return redirect()->to('/secciones')->with('error', 'El nombre es requerido.');
        }
        $this->model->update($id, ['nombre' => $nombre]);
        return redirect()->to('/secciones')->with('success', 'Sección actualizada.');
    }

    public function eliminar($id)
    {
        $seccion = $this->model->getUna((int) $id, (int) session('id_cuenta'));
        if (!$seccion) {
            return redirect()->to('/secciones')->with('error', 'Sección no encontrada.');
        }
        if ($this->model->enUso((int) $id)) {
            return redirect()->to('/secciones')->with('error', 'No se puede eliminar: hay accesorios usando esta sección.');
        }
        $this->model->delete($id);
        return redirect()->to('/secciones')->with('success', 'Sección eliminada.');
    }
}
