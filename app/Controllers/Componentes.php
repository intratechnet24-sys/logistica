<?php

namespace App\Controllers;

use App\Models\ComponenteModel;
use App\Models\EquipoModel;
use App\Models\MarcaModel;
use App\Models\ProveedorModel;
use App\Models\TipoAccesorioModel;
use App\Models\SeccionModel;
use App\Models\CertificadoModel;
use App\Models\CertificadoDocumentoModel;

class Componentes extends BaseController
{
    protected $componenteModel;
    protected $equipoModel;
    protected $marcaModel;
    protected $proveedorModel;
    protected $tipoAccesorioModel;
    protected $seccionModel;
    protected $certificadoModel;
    protected $certDocModel;

    public function __construct()
    {
        $this->componenteModel    = new ComponenteModel();
        $this->equipoModel        = new EquipoModel();
        $this->marcaModel         = new MarcaModel();
        $this->proveedorModel     = new ProveedorModel();
        $this->tipoAccesorioModel = new TipoAccesorioModel();
        $this->seccionModel       = new SeccionModel();
        $this->certificadoModel   = new CertificadoModel();
        $this->certDocModel       = new CertificadoDocumentoModel();
    }

    public function index()
    {
        $id_cuenta = session('id_cuenta');

        $proveedores    = $this->proveedorModel->getListado((int) $id_cuenta);
        $proveedoresMap = [];
        foreach ($proveedores as $p) {
            $proveedoresMap[(int)$p['id_proveedor']] = $p['razon_social'];
        }

        // Certificados agrupados por accesorio, para desplegarlos en la misma tabla.
        $certificadosPorComponente = [];
        foreach ($this->certificadoModel->getCertificadosConDetalle($id_cuenta) as $cert) {
            $certificadosPorComponente[(int) $cert['id_componente']][] = $cert;
        }

        return view('componentes/index', [
            'titulo'                     => 'Accesorios / Componentes',
            'componentes'                => $this->componenteModel->getComponentesConEquipo($id_cuenta),
            'proveedoresMap'             => $proveedoresMap,
            'certificadosPorComponente'  => $certificadosPorComponente,
            'conteo_docs'                => $this->certDocModel->getConteosPorCertificados(),
        ]);
    }

    public function nuevo($id_equipo = null)
    {
        $id_cuenta = session('id_cuenta');
        return view('componentes/form', [
            'titulo'     => 'Nuevo Accesorio / Componente',
            'componente' => null,
            'equipos'    => $this->equipoModel->getEquiposActivos($id_cuenta),
            'marcas'     => $this->marcaModel->getListado((int) session('id_cuenta')),
            'proveedores'=> $this->proveedorModel->getListado((int) session('id_cuenta')),
            'tipos'      => $this->tipoAccesorioModel->getListado((int) session('id_cuenta')),
            'secciones'  => $this->seccionModel->getListado((int) session('id_cuenta')),
            'id_equipo'  => $id_equipo,
        ]);
    }

    public function guardar()
    {
        $rules = [
            'id_equipo'         => 'required|integer',
            'tipo'              => 'required',
            'seccion'           => 'required',
            'fecha_vencimiento' => 'required|valid_date[Y-m-d]',
        ];

        if (!$this->validate($rules)) {
            $id_cuenta = session('id_cuenta');
            return view('componentes/form', [
                'titulo'     => 'Nuevo Accesorio / Componente',
                'componente' => null,
                'equipos'    => $this->equipoModel->getEquiposActivos($id_cuenta),
                'marcas'     => $this->marcaModel->getListado((int) session('id_cuenta')),
                'proveedores'=> $this->proveedorModel->getListado((int) session('id_cuenta')),
                'tipos'      => $this->tipoAccesorioModel->getListado((int) session('id_cuenta')),
                'secciones'  => $this->seccionModel->getListado((int) session('id_cuenta')),
                'id_equipo'  => $this->request->getPost('id_equipo'),
                'validation' => $this->validator
            ]);
        }

        $equipo = $this->equipoModel->find((int) $this->request->getPost('id_equipo'));
        if (!$equipo || (int) $equipo['id_cuenta'] !== (int) session('id_cuenta')) {
            return redirect()->to('/componentes')->with('error', 'Equipo no encontrado.');
        }

        $this->componenteModel->save([
            'id_cuenta'           => session('id_cuenta') ?: null,
            'id_equipo'           => $this->request->getPost('id_equipo'),
            'tipo'                => $this->request->getPost('tipo'),
            'seccion'             => $this->request->getPost('seccion'),
            'fecha_vencimiento'   => $this->request->getPost('fecha_vencimiento'),
            'codigo_trazabilidad' => $this->request->getPost('codigo_trazabilidad'),
            'lugar'               => $this->request->getPost('lugar'),
            'descripcion'         => $this->request->getPost('descripcion'),
            'id_marca'            => $this->request->getPost('id_marca') ?: null,
            'id_proveedor'        => $this->request->getPost('id_proveedor') ?: null,
        ]);

        return redirect()->to('/componentes')->with('success', 'Accesorio / Componente registrado correctamente.');
    }

    public function editar($id)
    {
        $componente = $this->_getComponente((int) $id);
        if (!$componente) return redirect()->to('/componentes')->with('error', 'Accesorio / Componente no encontrado.');

        $id_cuenta = session('id_cuenta');
        return view('componentes/form', [
            'titulo'     => 'Editar Accesorio / Componente',
            'componente' => $componente,
            'equipos'    => $this->equipoModel->getEquiposActivos($id_cuenta),
            'marcas'     => $this->marcaModel->getListado((int) session('id_cuenta')),
            'proveedores'=> $this->proveedorModel->getListado((int) session('id_cuenta')),
            'tipos'      => $this->tipoAccesorioModel->getListado((int) session('id_cuenta')),
            'secciones'  => $this->seccionModel->getListado((int) session('id_cuenta')),
            'id_equipo'  => $componente['id_equipo'],
        ]);
    }

    public function actualizar($id)
    {
        $rules = [
            'id_equipo'         => 'required|integer',
            'tipo'              => 'required',
            'seccion'           => 'required',
            'fecha_vencimiento' => 'required|valid_date[Y-m-d]',
        ];

        $componente = $this->_getComponente((int) $id);
        if (!$componente) return redirect()->to('/componentes')->with('error', 'Accesorio / Componente no encontrado.');

        if (!$this->validate($rules)) {
            $id_cuenta  = session('id_cuenta');
            return view('componentes/form', [
                'titulo'     => 'Editar Accesorio / Componente',
                'componente' => $componente,
                'equipos'    => $this->equipoModel->getEquiposActivos($id_cuenta),
                'marcas'     => $this->marcaModel->getListado((int) session('id_cuenta')),
                'proveedores'=> $this->proveedorModel->getListado((int) session('id_cuenta')),
                'tipos'      => $this->tipoAccesorioModel->getListado((int) session('id_cuenta')),
                'secciones'  => $this->seccionModel->getListado((int) session('id_cuenta')),
                'id_equipo'  => $this->request->getPost('id_equipo'),
                'validation' => $this->validator
            ]);
        }

        $equipo = $this->equipoModel->find((int) $this->request->getPost('id_equipo'));
        if (!$equipo || (int) $equipo['id_cuenta'] !== (int) session('id_cuenta')) {
            return redirect()->to('/componentes')->with('error', 'Equipo no encontrado.');
        }

        $this->componenteModel->update($id, [
            'id_equipo'           => $this->request->getPost('id_equipo'),
            'tipo'                => $this->request->getPost('tipo'),
            'seccion'             => $this->request->getPost('seccion'),
            'fecha_vencimiento'   => $this->request->getPost('fecha_vencimiento'),
            'codigo_trazabilidad' => $this->request->getPost('codigo_trazabilidad'),
            'lugar'               => $this->request->getPost('lugar'),
            'descripcion'         => $this->request->getPost('descripcion'),
            'id_marca'            => $this->request->getPost('id_marca') ?: null,
            'id_proveedor'        => $this->request->getPost('id_proveedor') ?: null,
        ]);

        return redirect()->to('/componentes')->with('success', 'Accesorio / Componente actualizado correctamente.');
    }

    public function eliminar($id)
    {
        $componente = $this->_getComponente((int) $id);
        if (!$componente) return redirect()->to('/componentes')->with('error', 'Accesorio / Componente no encontrado.');

        $this->componenteModel->delete($id);
        return redirect()->to('/componentes')->with('success', 'Accesorio / Componente eliminado.');
    }

    /**
     * Busca un componente por id y valida que pertenezca a la cuenta activa.
     * Devuelve null si no existe o es de otra cuenta (evita IDOR).
     */
    private function _getComponente(int $id): ?array
    {
        $componente = $this->componenteModel->find($id);
        if (!$componente || (int) $componente['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $componente;
    }
}
