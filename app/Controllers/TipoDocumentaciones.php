<?php

namespace App\Controllers;

use App\Models\TipoDocumentacionModel;

class TipoDocumentaciones extends BaseController
{
    protected TipoDocumentacionModel $tipoModel;

    public function __construct()
    {
        $this->tipoModel = new TipoDocumentacionModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('tipo_documentaciones/index', [
            'titulo' => 'Tipos de Documentación',
            'tipos'  => $this->tipoModel->getListado($id_cuenta),
        ]);
    }

    public function nuevo()
    {
        return view('tipo_documentaciones/form', [
            'titulo' => 'Nuevo Tipo de Documentación',
            'tipo'   => null,
            'campos' => [],
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');
        $codigo    = strtoupper(trim((string) $this->request->getPost('codigo')));

        if (!$this->validate($this->_reglas()) || $this->_codigoDuplicado($id_cuenta, $codigo)) {
            if ($this->validator->getErrors() === [] && $codigo !== '') {
                $this->validator->setError('codigo', 'Ya existe un tipo con ese código en esta cuenta.');
            }
            return view('tipo_documentaciones/form', [
                'titulo'     => 'Nuevo Tipo de Documentación',
                'tipo'       => null,
                'campos'     => $this->_camposDelPost(),
                'validation' => $this->validator,
            ]);
        }

        $manejaVenc = $this->request->getPost('maneja_vencimiento') ? 1 : 0;

        $id = $this->tipoModel->insert([
            'id_cuenta'          => $id_cuenta,
            'codigo'             => $codigo,
            'descripcion'        => $this->request->getPost('descripcion'),
            'titular_tipo'       => $this->request->getPost('titular_tipo'),
            'maneja_vencimiento' => $manejaVenc,
            'vigencia_meses'     => $manejaVenc && $this->request->getPost('vigencia_meses') ? (int) $this->request->getPost('vigencia_meses') : null,
            'dias_preaviso'      => (int) $this->request->getPost('dias_preaviso') ?: 10,
        ]);
        $this->tipoModel->guardarCampos((int) $id, $this->_camposDelPost());

        return redirect()->to('/tipo-documentaciones')->with('success', 'Tipo creado correctamente.');
    }

    public function editar($id)
    {
        $tipo = $this->tipoModel->getUna((int) $id, (int) session('id_cuenta'));
        if (!$tipo) return redirect()->to('/tipo-documentaciones')->with('error', 'Tipo no encontrado.');

        return view('tipo_documentaciones/form', [
            'titulo' => 'Editar Tipo de Documentación',
            'tipo'   => $tipo,
            'campos' => $this->tipoModel->getCampos((int) $id),
        ]);
    }

    public function actualizar($id)
    {
        $tipo = $this->tipoModel->getUna((int) $id, (int) session('id_cuenta'));
        if (!$tipo) return redirect()->to('/tipo-documentaciones')->with('error', 'Tipo no encontrado.');

        $rules = $this->_reglas();
        unset($rules['codigo']); // el código no se puede cambiar al editar

        if (!$this->validate($rules)) {
            return view('tipo_documentaciones/form', [
                'titulo'     => 'Editar Tipo de Documentación',
                'tipo'       => $tipo,
                'campos'     => $this->_camposDelPost(),
                'validation' => $this->validator,
            ]);
        }

        $manejaVenc = $this->request->getPost('maneja_vencimiento') ? 1 : 0;

        $this->tipoModel->update($id, [
            'descripcion'        => $this->request->getPost('descripcion'),
            'titular_tipo'       => $this->request->getPost('titular_tipo'),
            'maneja_vencimiento' => $manejaVenc,
            'vigencia_meses'     => $manejaVenc && $this->request->getPost('vigencia_meses') ? (int) $this->request->getPost('vigencia_meses') : null,
            'dias_preaviso'      => (int) $this->request->getPost('dias_preaviso') ?: 10,
            'activo'             => $this->request->getPost('activo') ? 1 : 0,
        ]);
        $this->tipoModel->guardarCampos((int) $id, $this->_camposDelPost());

        return redirect()->to('/tipo-documentaciones')->with('success', 'Tipo actualizado.');
    }

    public function eliminar($id)
    {
        $tipo = $this->tipoModel->getUna((int) $id, (int) session('id_cuenta'));
        if (!$tipo) return redirect()->to('/tipo-documentaciones')->with('error', 'Tipo no encontrado.');

        $enUso = $this->tipoModel->enUso((int) $id);
        if ($enUso > 0) {
            return redirect()->to('/tipo-documentaciones')->with('error', "No se puede eliminar: tiene {$enUso} documento(s) cargado(s). Desactivalo en su lugar.");
        }

        $this->tipoModel->delete($id);
        return redirect()->to('/tipo-documentaciones')->with('success', 'Tipo eliminado.');
    }

    private function _reglas(): array
    {
        return [
            'codigo'       => 'required|max_length[20]',
            'descripcion'  => 'required|min_length[2]|max_length[150]',
            'titular_tipo' => 'required|in_list[vehiculo,personal,empresa,proveedor]',
            'dias_preaviso'=> 'permit_empty|integer|greater_than[0]',
        ];
    }

    /**
     * is_unique no sirve acá: su 2do/3er parámetro son para "ignorar esta
     * fila" (edición), no para acotar el WHERE a la cuenta. Se valida a
     * mano, igual que Personal::_dniDuplicado(). El código solo se pide al
     * crear (no se puede editar), así que no hace falta excluir el propio id.
     */
    /**
     * Compara contra los tipos propios de la cuenta Y contra el catálogo
     * Base (id_cuenta IS NULL) — si no, se podía crear un tipo propio con
     * el mismo código que uno Base (ej. "DNI"), que conviven sin chocar en
     * la base (la unique key es (id_cuenta, codigo)) pero confunden en la
     * UI al mostrarse ambos como "DNI" en el mismo combo.
     */
    private function _codigoDuplicado(int $id_cuenta, string $codigo): bool
    {
        return $this->tipoModel
            ->groupStart()
                ->where('id_cuenta', $id_cuenta)
                ->orWhere('id_cuenta', null)
            ->groupEnd()
            ->where('codigo', $codigo)
            ->countAllResults() > 0;
    }

    /**
     * Arma el array de "datos extra" desde los campos planos del form
     * (etiqueta[], tipo_dato[], obligatorio[]), para re-mostrarlos si la
     * validación del resto del form falla.
     */
    private function _camposDelPost(): array
    {
        $etiquetas = (array) $this->request->getPost('campo_etiqueta');
        $tipos     = (array) $this->request->getPost('campo_tipo_dato');
        $obligs    = (array) $this->request->getPost('campo_obligatorio');

        $campos = [];
        foreach ($etiquetas as $i => $etiqueta) {
            if (trim((string) $etiqueta) === '') continue;
            $campos[] = [
                'etiqueta'    => $etiqueta,
                'tipo_dato'   => $tipos[$i] ?? 'texto',
                'obligatorio' => !empty($obligs[$i]) ? 1 : 0,
                'orden'       => $i,
            ];
        }
        return $campos;
    }
}
