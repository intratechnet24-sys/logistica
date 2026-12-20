<?php

namespace App\Controllers\Configuracion;

use App\Controllers\BaseController;
use App\Models\TipoNovedadModel;

class TiposNovedad extends BaseController
{
    protected TipoNovedadModel $tipoModel;

    public function __construct()
    {
        $this->tipoModel = new TipoNovedadModel();
    }

    public function index()
    {
        return view('configuracion/tipos_novedad/index', [
            'titulo' => 'Tipos de Novedad',
            'tipos'  => $this->tipoModel->getListado((int) session('id_cuenta')),
        ]);
    }

    public function nuevo()
    {
        return view('configuracion/tipos_novedad/form', [
            'titulo' => 'Nuevo Tipo de Novedad',
            'tipo'   => null,
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');
        $codigo    = strtoupper(trim((string) $this->request->getPost('codigo')));
        $rules     = $this->_reglas();

        if (!$this->validate($rules) || $this->_codigoDuplicado($id_cuenta, $codigo)) {
            if ($this->validator->getErrors() === [] && $codigo !== '') {
                $this->validator->setError('codigo', 'Ya existe un tipo de novedad con ese código.');
            }
            return view('configuracion/tipos_novedad/form', [
                'titulo'     => 'Nuevo Tipo de Novedad',
                'tipo'       => null,
                'validation' => $this->validator,
            ]);
        }

        $this->tipoModel->insert([
            'id_cuenta'             => $id_cuenta,
            'codigo'                => $codigo,
            'descripcion'           => $this->request->getPost('descripcion'),
            'letra'                 => $this->request->getPost('letra') ?: null,
            'color'                 => $this->request->getPost('color'),
            'uso'                   => 'manual', // los de uso roster/guia solo vienen de los seeds del sistema
            'afecta_disponibilidad' => $this->request->getPost('afecta_disponibilidad') ? 1 : 0,
            'informa_liquidacion'   => $this->request->getPost('informa_liquidacion') ? 1 : 0,
            'orden'                 => (int) $this->request->getPost('orden') ?: 0,
            'activo'                => 1,
        ]);

        return redirect()->to('/configuracion/tipos-novedad')->with('success', 'Tipo de novedad creado correctamente.');
    }

    public function editar($id)
    {
        $tipo = $this->tipoModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$tipo) return redirect()->to('/configuracion/tipos-novedad')->with('error', 'Tipo de novedad no encontrado.');

        return view('configuracion/tipos_novedad/form', [
            'titulo' => 'Editar Tipo de Novedad',
            'tipo'   => $tipo,
        ]);
    }

    public function actualizar($id)
    {
        $tipo = $this->tipoModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$tipo) return redirect()->to('/configuracion/tipos-novedad')->with('error', 'Tipo de novedad no encontrado.');

        $rules = $this->_reglas();
        unset($rules['codigo']); // el código no se edita
        if ($tipo['uso'] !== 'manual') {
            unset($rules['descripcion']); // deshabilitado en el form para tipos roster/guia
        }

        if (!$this->validate($rules)) {
            return view('configuracion/tipos_novedad/form', [
                'titulo'     => 'Editar Tipo de Novedad',
                'tipo'       => $tipo,
                'validation' => $this->validator,
            ]);
        }

        $this->tipoModel->update($id, [
            'descripcion'           => $tipo['uso'] === 'manual' ? $this->request->getPost('descripcion') : $tipo['descripcion'],
            'letra'                 => $this->request->getPost('letra') ?: null,
            'color'                 => $this->request->getPost('color'),
            'afecta_disponibilidad' => $this->request->getPost('afecta_disponibilidad') ? 1 : 0,
            'informa_liquidacion'   => $this->request->getPost('informa_liquidacion') ? 1 : 0,
            'orden'                 => (int) $this->request->getPost('orden') ?: 0,
            'activo'                => $this->request->getPost('activo') ? 1 : 0,
        ]);

        return redirect()->to('/configuracion/tipos-novedad')->with('success', 'Tipo de novedad actualizado correctamente.');
    }

    public function eliminar($id)
    {
        $tipo = $this->tipoModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$tipo) return redirect()->to('/configuracion/tipos-novedad')->with('error', 'Tipo de novedad no encontrado.');

        $enUso = $this->tipoModel->enUso((int) $id);
        if ($enUso > 0) {
            return redirect()->to('/configuracion/tipos-novedad')->with('error', "No se puede eliminar: tiene {$enUso} novedad(es) cargada(s). Desactivalo en su lugar.");
        }

        $this->tipoModel->delete($id);
        return redirect()->to('/configuracion/tipos-novedad')->with('success', 'Tipo de novedad eliminado.');
    }

    private function _reglas(): array
    {
        return [
            'codigo'      => 'required|max_length[10]',
            'descripcion' => 'required|max_length[100]',
            'color'       => 'required|regex_match[/^#[0-9A-Fa-f]{6}$/]',
        ];
    }

    private function _codigoDuplicado(int $id_cuenta, string $codigo): bool
    {
        return $this->tipoModel
            ->where('id_cuenta', $id_cuenta)
            ->where('codigo', $codigo)
            ->countAllResults() > 0;
    }
}
