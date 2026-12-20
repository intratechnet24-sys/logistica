<?php

namespace App\Controllers;

use App\Models\PlantillaDocModel;
use App\Models\TipoDocumentacionModel;
use App\Models\PerfilModel;

class PlantillasDoc extends BaseController
{
    protected PlantillaDocModel $model;
    protected TipoDocumentacionModel $tipoModel;
    protected PerfilModel $perfilModel;

    public function __construct()
    {
        $this->model      = new PlantillaDocModel();
        $this->tipoModel  = new TipoDocumentacionModel();
        $this->perfilModel = new PerfilModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('plantillas_doc/index', [
            'titulo'     => 'Plantillas de Documentación',
            'plantillas' => $this->model->getListado($id_cuenta),
        ]);
    }

    public function nuevo()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('plantillas_doc/form', [
            'titulo'    => 'Nueva Plantilla',
            'plantilla' => null,
            'items'     => [],
            'tipos'     => $this->tipoModel->getListado($id_cuenta, null, true),
            'perfiles'  => $this->perfilModel->getListado($id_cuenta, true),
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');
        $nombre    = trim((string) $this->request->getPost('nombre'));

        if (!$nombre) {
            return view('plantillas_doc/form', [
                'titulo'    => 'Nueva Plantilla',
                'plantilla' => null,
                'items'     => $this->_itemsDelPost($id_cuenta),
                'tipos'     => $this->tipoModel->getListado($id_cuenta, null, true),
                'perfiles'  => $this->perfilModel->getListado($id_cuenta, true),
                'error'     => 'El nombre es requerido.',
            ]);
        }

        $id = $this->model->insert([
            'id_cuenta'   => $id_cuenta,
            'nombre'      => $nombre,
            'descripcion' => $this->request->getPost('descripcion'),
        ]);
        $this->model->guardarItems((int) $id, $this->_itemsDelPost($id_cuenta));

        return redirect()->to('/plantillas-doc')->with('success', 'Plantilla creada.');
    }

    public function editar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $plantilla = $this->model->getUna((int) $id, $id_cuenta);
        if (!$plantilla) return redirect()->to('/plantillas-doc')->with('error', 'Plantilla no encontrada.');

        return view('plantillas_doc/form', [
            'titulo'    => 'Editar Plantilla',
            'plantilla' => $plantilla,
            'items'     => $this->model->getItems((int) $id),
            'tipos'     => $this->tipoModel->getListado($id_cuenta, null, true),
            'perfiles'  => $this->perfilModel->getListado($id_cuenta, true),
        ]);
    }

    public function actualizar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $plantilla = $this->model->getUna((int) $id, $id_cuenta);
        if (!$plantilla) return redirect()->to('/plantillas-doc')->with('error', 'Plantilla no encontrada.');

        $nombre = trim((string) $this->request->getPost('nombre'));
        if (!$nombre) {
            return redirect()->to('/plantillas-doc')->with('error', 'El nombre es requerido.');
        }

        $this->model->update($id, [
            'nombre'      => $nombre,
            'descripcion' => $this->request->getPost('descripcion'),
            'activo'      => $this->request->getPost('activo') ? 1 : 0,
        ]);
        $this->model->guardarItems((int) $id, $this->_itemsDelPost($id_cuenta));

        return redirect()->to('/plantillas-doc')->with('success', 'Plantilla actualizada.');
    }

    public function eliminar($id)
    {
        $plantilla = $this->model->getUna((int) $id, (int) session('id_cuenta'));
        if (!$plantilla) return redirect()->to('/plantillas-doc')->with('error', 'Plantilla no encontrada.');

        $this->model->delete($id);
        return redirect()->to('/plantillas-doc')->with('success', 'Plantilla eliminada.');
    }

    /**
     * Arma los ítems desde los campos planos del form, validando que el
     * tipo y el perfil elegidos sean realmente visibles/propios de la
     * cuenta (evita IDOR vía un POST armado a mano).
     */
    private function _itemsDelPost(int $id_cuenta): array
    {
        $tiposVisibles = array_map('intval', array_column($this->tipoModel->getListado($id_cuenta), 'idtipodocumentacion'));
        $perfilesProp  = array_map('intval', array_column($this->perfilModel->getListado($id_cuenta), 'id_perfil'));

        $idsTipo  = (array) $this->request->getPost('idtipodocumentacion');
        $obligs   = (array) $this->request->getPost('obligatorio');
        $idsPerf  = (array) $this->request->getPost('id_perfil');

        $items = [];
        foreach ($idsTipo as $i => $idTipo) {
            $idTipo = (int) $idTipo;
            if (!$idTipo || !in_array($idTipo, $tiposVisibles, true)) continue;

            $idPerfil = !empty($idsPerf[$i]) ? (int) $idsPerf[$i] : null;
            if ($idPerfil && !in_array($idPerfil, $perfilesProp, true)) $idPerfil = null;

            $items[] = [
                'idtipodocumentacion' => $idTipo,
                'obligatorio'         => !empty($obligs[$i]) ? 1 : 0,
                'id_perfil'           => $idPerfil,
            ];
        }
        return $items;
    }
}
