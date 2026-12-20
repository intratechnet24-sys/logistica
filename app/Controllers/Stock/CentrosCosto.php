<?php

namespace App\Controllers\Stock;

use App\Controllers\BaseController;
use App\Models\Stock\CentroCostoModel;

class CentrosCosto extends BaseController
{
    protected CentroCostoModel $centroModel;

    public function __construct()
    {
        $this->centroModel = new CentroCostoModel();
    }

    public function index()
    {
        return view('stock/centros_costo/index', [
            'titulo'  => 'Centros de Costo',
            'centros' => $this->centroModel->getListado((int) session('id_cuenta')),
        ]);
    }

    public function nuevo()
    {
        return view('stock/centros_costo/form', [
            'titulo'     => 'Nuevo Centro de Costo',
            'centro'     => null,
            'auxiliares' => $this->centroModel->getAuxiliares((int) session('id_cuenta')),
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');
        $rules     = $this->_reglas();

        if (!$this->validate($rules) || ($err = $this->_errorPadre($id_cuenta, $this->request->getPost('id_centro_padre')))) {
            if ($err) $this->validator->setError('id_centro_padre', $err);
            return view('stock/centros_costo/form', [
                'titulo'     => 'Nuevo Centro de Costo',
                'centro'     => null,
                'auxiliares' => $this->centroModel->getAuxiliares($id_cuenta),
                'validation' => $this->validator,
            ]);
        }

        $this->centroModel->insert([
            'id_cuenta'       => $id_cuenta,
            'tipo_auxiliar'   => $this->request->getPost('tipo_auxiliar'),
            'codigo'          => $this->request->getPost('codigo'),
            'nombre'          => $this->request->getPost('nombre'),
            'id_centro_padre' => $this->request->getPost('id_centro_padre') ?: null,
            'activo'          => 1,
        ]);

        return redirect()->to('/stock/centros-costo')->with('success', 'Centro de costo creado correctamente.');
    }

    public function editar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $centro    = $this->centroModel->getUno((int) $id, $id_cuenta);
        if (!$centro) return redirect()->to('/stock/centros-costo')->with('error', 'Centro de costo no encontrado.');

        return view('stock/centros_costo/form', [
            'titulo'     => 'Editar Centro de Costo',
            'centro'     => $centro,
            'auxiliares' => array_filter($this->centroModel->getAuxiliares($id_cuenta), fn ($a) => (int) $a['id_centro_costo'] !== (int) $id),
        ]);
    }

    public function actualizar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $centro    = $this->centroModel->getUno((int) $id, $id_cuenta);
        if (!$centro) return redirect()->to('/stock/centros-costo')->with('error', 'Centro de costo no encontrado.');

        $rules = $this->_reglas();
        unset($rules['tipo_auxiliar'], $rules['codigo']); // no se editan una vez creado (forman la clave uq_cc)

        $idPadre = $this->request->getPost('id_centro_padre') ?: null;
        $err     = ($idPadre && (int) $idPadre === (int) $id) ? 'Un centro no puede ser padre de sí mismo.' : $this->_errorPadre($id_cuenta, $idPadre);

        if (!$this->validate($rules) || $err) {
            if ($err) $this->validator->setError('id_centro_padre', $err);
            return view('stock/centros_costo/form', [
                'titulo'     => 'Editar Centro de Costo',
                'centro'     => $centro,
                'auxiliares' => array_filter($this->centroModel->getAuxiliares($id_cuenta), fn ($a) => (int) $a['id_centro_costo'] !== (int) $id),
                'validation' => $this->validator,
            ]);
        }

        $this->centroModel->update($id, [
            'nombre'          => $this->request->getPost('nombre'),
            'id_centro_padre' => $idPadre,
            'activo'          => $this->request->getPost('activo') ?? 1,
        ]);

        return redirect()->to('/stock/centros-costo')->with('success', 'Centro de costo actualizado correctamente.');
    }

    public function eliminar($id)
    {
        $centro = $this->centroModel->getUno((int) $id, (int) session('id_cuenta'));
        if ($centro) {
            $this->centroModel->update($id, ['activo' => 0]);
        }
        return redirect()->to('/stock/centros-costo')->with('success', 'Centro de costo desactivado.');
    }

    private function _reglas(): array
    {
        return [
            'tipo_auxiliar' => 'required|max_length[10]',
            'codigo'        => 'required|max_length[20]',
            'nombre'        => 'required|max_length[100]',
        ];
    }

    /**
     * Regla 20: solo 2 niveles — un centro con padre no puede a su vez ser
     * elegido como padre de otro (ya tendría 3 niveles).
     */
    private function _errorPadre(int $id_cuenta, $idPadre): ?string
    {
        if (!$idPadre) return null;
        $padre = $this->centroModel->getUno((int) $idPadre, $id_cuenta);
        if (!$padre) return 'Centro padre no válido.';
        if ($padre['id_centro_padre'] !== null) return 'El centro elegido como padre ya es un subauxiliar — solo se permiten 2 niveles.';
        return null;
    }
}
