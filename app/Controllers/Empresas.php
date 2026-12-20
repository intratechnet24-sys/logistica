<?php

namespace App\Controllers;

use App\Models\EmpresaModel;

class Empresas extends BaseController
{
    protected EmpresaModel $model;

    public function __construct()
    {
        $this->model = new EmpresaModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('empresas/index', [
            'titulo'   => 'Empresas',
            'empresas' => $this->model->getListado($id_cuenta),
        ]);
    }

    public function nuevo()
    {
        return view('empresas/form', [
            'titulo'  => 'Nueva Empresa',
            'empresa' => null,
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');
        $cuit      = trim((string) $this->request->getPost('cuit'));

        if (!$this->validate($this->_reglas()) || $this->_cuitDuplicado($id_cuenta, $cuit)) {
            if ($this->validator->getErrors() === [] && $cuit !== '') {
                $this->validator->setError('cuit', 'Ya existe una empresa con ese CUIT en esta cuenta.');
            }
            return view('empresas/form', [
                'titulo'     => 'Nueva Empresa',
                'empresa'    => null,
                'validation' => $this->validator,
            ]);
        }

        $this->model->insert([
            'id_cuenta'    => $id_cuenta,
            'razon_social' => $this->request->getPost('razon_social'),
            'cuit'         => $cuit,
        ]);

        return redirect()->to('/empresas')->with('success', 'Empresa registrada correctamente.');
    }

    public function editar($id)
    {
        $empresa = $this->_getEmpresa((int) $id);
        if (!$empresa) return redirect()->to('/empresas')->with('error', 'Empresa no encontrada.');

        return view('empresas/form', [
            'titulo'  => 'Editar Empresa',
            'empresa' => $empresa,
        ]);
    }

    public function actualizar($id)
    {
        $empresa = $this->_getEmpresa((int) $id);
        if (!$empresa) return redirect()->to('/empresas')->with('error', 'Empresa no encontrada.');

        $id_cuenta = (int) session('id_cuenta');
        $cuit      = trim((string) $this->request->getPost('cuit'));

        if (!$this->validate($this->_reglas()) || $this->_cuitDuplicado($id_cuenta, $cuit, (int) $id)) {
            if ($this->validator->getErrors() === [] && $cuit !== '') {
                $this->validator->setError('cuit', 'Ya existe una empresa con ese CUIT en esta cuenta.');
            }
            return view('empresas/form', [
                'titulo'     => 'Editar Empresa',
                'empresa'    => $empresa,
                'validation' => $this->validator,
            ]);
        }

        $this->model->update($id, [
            'razon_social' => $this->request->getPost('razon_social'),
            'cuit'         => $cuit,
            'activo'       => $this->request->getPost('activo') ? 1 : 0,
        ]);

        return redirect()->to('/empresas')->with('success', 'Empresa actualizada.');
    }

    public function eliminar($id)
    {
        $empresa = $this->_getEmpresa((int) $id);
        if (!$empresa) return redirect()->to('/empresas')->with('error', 'Empresa no encontrada.');

        $enUso = db_connect()->table('documentaciones')->where('id_empresa', $id)->countAllResults();
        if ($enUso > 0) {
            return redirect()->to('/empresas')->with('error', "No se puede eliminar: tiene {$enUso} documento(s) cargado(s). Desactivala en su lugar.");
        }

        $this->model->delete($id);
        return redirect()->to('/empresas')->with('success', 'Empresa eliminada.');
    }

    private function _reglas(): array
    {
        return [
            'razon_social' => 'required|max_length[150]',
            'cuit'         => 'required|max_length[13]|cuitValido',
        ];
    }

    /**
     * is_unique no sirve acá: su 2do/3er parámetro son para "ignorar esta
     * fila" (edición), no para acotar el WHERE a la cuenta. Se valida a
     * mano, igual que Personal::_dniDuplicado().
     */
    private function _cuitDuplicado(int $id_cuenta, string $cuit, ?int $idActual = null): bool
    {
        $q = $this->model->where('id_cuenta', $id_cuenta)->where('cuit', $cuit);
        if ($idActual) {
            $q->where('id_empresa !=', $idActual);
        }
        return $q->countAllResults() > 0;
    }

    private function _getEmpresa(int $id): ?array
    {
        $empresa = $this->model->find($id);
        if (!$empresa || (int) $empresa['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $empresa;
    }
}
