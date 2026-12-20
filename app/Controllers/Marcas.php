<?php

namespace App\Controllers;

use App\Models\MarcaModel;
use App\Models\TipoAccesorioModel;

class Marcas extends BaseController
{
    protected $marcaModel;
    protected $tipoModel;

    public function __construct()
    {
        $this->marcaModel = new MarcaModel();
        $this->tipoModel  = new TipoAccesorioModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('marcas/index', [
            'titulo'    => 'Marcas',
            'marcas'    => $this->marcaModel->getListadoConTipos($id_cuenta),
            'tipos'     => $this->tipoModel->getListado($id_cuenta),
            'id_cuenta' => $id_cuenta,
        ]);
    }

    public function guardar()
    {
        $marca = trim($this->request->getPost('marca'));
        if (!$marca) {
            return redirect()->to('/marcas')->with('error', 'El nombre de la marca es requerido.');
        }
        $this->marcaModel->insert([
            'marca'     => $marca,
            'id_cuenta' => session('id_cuenta') ?: null,
        ]);
        return redirect()->to('/marcas')->with('success', 'Marca registrada.');
    }

    public function actualizar($id)
    {
        $marca = $this->marcaModel->getUna((int) $id, (int) session('id_cuenta'));
        if (!$marca) {
            return redirect()->to('/marcas')->with('error', 'Marca no encontrada.');
        }

        $nombre = trim($this->request->getPost('marca'));
        if (!$nombre) {
            return redirect()->to('/marcas')->with('error', 'El nombre de la marca es requerido.');
        }
        $this->marcaModel->update($id, ['marca' => $nombre]);
        return redirect()->to('/marcas')->with('success', 'Marca actualizada.');
    }

    public function sincronizarTiposRoute($id)
    {
        $marca = $this->marcaModel->getUna((int) $id, (int) session('id_cuenta'));
        if (!$marca) {
            return redirect()->to('/marcas')->with('error', 'Marca no encontrada.');
        }

        $tipos = $this->request->getPost('tipos') ?? [];
        $this->marcaModel->sincronizarTipos((int)$id, $tipos);
        return redirect()->to('/marcas')->with('success', 'Tipos actualizados.');
    }

    public function eliminar($id)
    {
        $marca = $this->marcaModel->getUna((int) $id, (int) session('id_cuenta'));
        if (!$marca) {
            return redirect()->to('/marcas')->with('error', 'Marca no encontrada.');
        }
        if ($this->marcaModel->enUso((int) $id)) {
            return redirect()->to('/marcas')->with('error', 'No se puede eliminar: la marca está en uso en vehículos o accesorios.');
        }
        $this->marcaModel->delete($id);
        return redirect()->to('/marcas')->with('success', 'Marca eliminada.');
    }

    // AJAX: retorna marcas filtradas por tipo, dentro del catálogo visible para la cuenta activa
    public function marcasPorTipo($idTipo)
    {
        return $this->response->setJSON(
            $this->marcaModel->getMarcasPorTipo((int)$idTipo, (int) session('id_cuenta'))
        );
    }
}
