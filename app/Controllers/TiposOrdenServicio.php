<?php

namespace App\Controllers;

use App\Models\TipoOrdenServicioModel;

class TiposOrdenServicio extends BaseController
{
    protected TipoOrdenServicioModel $model;

    public function __construct()
    {
        $this->model = new TipoOrdenServicioModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('tipo_orden_servicio/index', [
            'titulo' => 'Tipos de Orden de Servicio',
            'tipos'  => $this->model->getListadoConConteo($id_cuenta),
        ]);
    }

    public function guardar()
    {
        $id_cuenta    = (int) session('id_cuenta');
        $denominacion = trim((string) $this->request->getPost('denominacion'));
        $codigo       = strtoupper(trim((string) $this->request->getPost('codigo')));

        if (!$codigo || !$denominacion) {
            return redirect()->to('/tipos-orden-servicio')->with('error', 'Código y denominación son requeridos.');
        }

        $existe = $this->model->where('id_cuenta', $id_cuenta)->where('codigo', $codigo)->first();
        if ($existe) {
            return redirect()->to('/tipos-orden-servicio')->with('error', 'Ya existe un tipo con ese código.');
        }

        $this->model->insert([
            'id_cuenta'    => $id_cuenta,
            'codigo'       => $codigo,
            'denominacion' => $denominacion,
            'descripcion'  => $this->request->getPost('descripcion'),
            'genera_guia'  => $this->request->getPost('genera_guia') ? 1 : 0,
        ]);

        return redirect()->to('/tipos-orden-servicio')->with('success', 'Tipo de orden de servicio creado.');
    }

    public function actualizar($id)
    {
        $tipo = $this->_getTipo((int) $id);
        if (!$tipo) {
            return redirect()->to('/tipos-orden-servicio')->with('error', 'Tipo no encontrado.');
        }

        $denominacion = trim((string) $this->request->getPost('denominacion'));
        if (!$denominacion) {
            return redirect()->to('/tipos-orden-servicio')->with('error', 'La denominación es requerida.');
        }

        $this->model->update($id, [
            'denominacion' => $denominacion,
            'descripcion'  => $this->request->getPost('descripcion'),
            'genera_guia'  => $this->request->getPost('genera_guia') ? 1 : 0,
        ]);

        return redirect()->to('/tipos-orden-servicio')->with('success', 'Tipo actualizado.');
    }

    public function cambiarEstado($id)
    {
        $tipo = $this->_getTipo((int) $id);
        if (!$tipo) {
            return redirect()->to('/tipos-orden-servicio')->with('error', 'Tipo no encontrado.');
        }

        $this->model->update($id, ['activo' => $tipo['activo'] ? 0 : 1]);
        return redirect()->to('/tipos-orden-servicio')->with('success', $tipo['activo'] ? 'Tipo desactivado.' : 'Tipo reactivado.');
    }

    public function eliminar($id)
    {
        $tipo = $this->_getTipo((int) $id);
        if (!$tipo) {
            return redirect()->to('/tipos-orden-servicio')->with('error', 'Tipo no encontrado.');
        }

        $enUso = db_connect()->table('ordenes_servicio')->where('id_tipo_orden_servicio', $id)->countAllResults();
        if ($enUso > 0) {
            return redirect()->to('/tipos-orden-servicio')->with('error', "No se puede eliminar: tiene {$enUso} orden(es) de servicio asociada(s). Desactivalo en su lugar.");
        }

        $this->model->delete($id);
        return redirect()->to('/tipos-orden-servicio')->with('success', 'Tipo eliminado.');
    }

    private function _getTipo(int $id): ?array
    {
        $tipo = $this->model->find($id);
        if (!$tipo || (int) $tipo['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $tipo;
    }
}
