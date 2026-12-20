<?php

namespace App\Controllers;

use App\Models\PerfilModel;

class Perfiles extends BaseController
{
    protected PerfilModel $model;

    public function __construct()
    {
        $this->model = new PerfilModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('perfiles/index', [
            'titulo'   => 'Perfiles',
            'perfiles' => $this->model->getListadoConConteo($id_cuenta),
        ]);
    }

    public function guardar()
    {
        $id_cuenta   = (int) session('id_cuenta');
        $descripcion = trim((string) $this->request->getPost('descripcion'));
        $codigo      = strtoupper(trim((string) $this->request->getPost('codigo')));

        if (!$codigo || !$descripcion) {
            return redirect()->to('/perfiles')->with('error', 'Código y descripción son requeridos.');
        }

        $existe = $this->model->where('id_cuenta', $id_cuenta)->where('codigo', $codigo)->first();
        if ($existe) {
            return redirect()->to('/perfiles')->with('error', 'Ya existe un perfil con ese código.');
        }

        $this->model->insert([
            'id_cuenta'   => $id_cuenta,
            'codigo'      => $codigo,
            'descripcion' => $descripcion,
        ]);

        return redirect()->to('/perfiles')->with('success', 'Perfil creado.');
    }

    public function actualizar($id)
    {
        $perfil = $this->_getPerfil((int) $id);
        if (!$perfil) {
            return redirect()->to('/perfiles')->with('error', 'Perfil no encontrado.');
        }

        $descripcion = trim((string) $this->request->getPost('descripcion'));
        if (!$descripcion) {
            return redirect()->to('/perfiles')->with('error', 'La descripción es requerida.');
        }

        $this->model->update($id, ['descripcion' => $descripcion]);
        return redirect()->to('/perfiles')->with('success', 'Perfil actualizado.');
    }

    public function cambiarEstado($id)
    {
        $perfil = $this->_getPerfil((int) $id);
        if (!$perfil) {
            return redirect()->to('/perfiles')->with('error', 'Perfil no encontrado.');
        }

        $this->model->update($id, ['activo' => $perfil['activo'] ? 0 : 1]);
        return redirect()->to('/perfiles')->with('success', $perfil['activo'] ? 'Perfil desactivado.' : 'Perfil reactivado.');
    }

    public function eliminar($id)
    {
        $perfil = $this->_getPerfil((int) $id);
        if (!$perfil) {
            return redirect()->to('/perfiles')->with('error', 'Perfil no encontrado.');
        }

        $db = db_connect();
        $enUso = $db->table('personal_perfiles')->where('id_perfil', $id)->countAllResults()
            + $db->table('contrato_documentos')->where('id_perfil', $id)->countAllResults()
            + $db->table('plantilla_doc_items')->where('id_perfil', $id)->countAllResults();
        if ($enUso > 0) {
            return redirect()->to('/perfiles')->with('error', "No se puede eliminar: está en uso ({$enUso} referencia(s)). Desactivalo en su lugar.");
        }

        $this->model->delete($id);
        return redirect()->to('/perfiles')->with('success', 'Perfil eliminado.');
    }

    private function _getPerfil(int $id): ?array
    {
        $perfil = $this->model->find($id);
        if (!$perfil || (int) $perfil['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $perfil;
    }
}
