<?php

namespace App\Controllers;

use App\Models\ZonaModel;

class Zonas extends BaseController
{
    protected $zonaModel;

    public function __construct()
    {
        $this->zonaModel = new ZonaModel();
    }

    public function index()
    {
        $id_cuenta = (int)session('id_cuenta');
        return view('zonas/index', [
            'titulo'     => 'Zonas',
            'zonas'      => $id_cuenta ? $this->zonaModel->getListado($id_cuenta) : [],
            'sin_cuenta' => !$id_cuenta,
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int)session('id_cuenta');
        if (!$id_cuenta) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa antes de continuar.');
        }
        $descripcion = trim($this->request->getPost('descripcion') ?? '');
        if (!$descripcion) {
            return redirect()->to('/zonas')->with('error', 'La descripción es requerida.');
        }
        $this->zonaModel->insert([
            'cuenta_id'   => $id_cuenta,
            'descripcion' => $descripcion,
        ]);
        return redirect()->to('/zonas')->with('success', 'Zona registrada.');
    }

    public function actualizar($id)
    {
        if (!(int)session('id_cuenta')) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa antes de continuar.');
        }
        if (!$this->_getZona((int) $id)) {
            return redirect()->to('/zonas')->with('error', 'Zona no encontrada.');
        }
        $descripcion = trim($this->request->getPost('descripcion') ?? '');
        if (!$descripcion) {
            return redirect()->to('/zonas')->with('error', 'La descripción es requerida.');
        }
        $this->zonaModel->update($id, ['descripcion' => $descripcion]);
        return redirect()->to('/zonas')->with('success', 'Zona actualizada.');
    }

    public function eliminar($id)
    {
        if (!$this->_getZona((int) $id)) {
            return redirect()->to('/zonas')->with('error', 'Zona no encontrada.');
        }

        $this->zonaModel->delete($id);
        return redirect()->to('/zonas')->with('success', 'Zona eliminada.');
    }

    /**
     * Busca una zona por id y valida que pertenezca a la cuenta activa.
     * Devuelve null si no existe o es de otra cuenta (evita IDOR).
     */
    private function _getZona(int $id): ?array
    {
        $zona = $this->zonaModel->find($id);
        if (!$zona || (int) $zona['cuenta_id'] !== (int) session('id_cuenta')) return null;
        return $zona;
    }
}
