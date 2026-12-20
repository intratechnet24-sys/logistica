<?php

namespace App\Controllers;

use App\Models\EquipoModel;
use App\Models\ComponenteModel;
use App\Models\CertificadoModel;
use App\Models\MarcaModel;
use App\Models\ChecklistModel;
use App\Models\DocumentacionModel;
use App\Models\ServicioModel;

class Equipos extends BaseController
{
    protected $equipoModel;
    protected $componenteModel;
    protected $certificadoModel;
    protected $marcaModel;
    protected $checklistModel;
    protected $docModel;
    protected $servicioModel;

    public function __construct()
    {
        $this->equipoModel      = new EquipoModel();
        $this->componenteModel  = new ComponenteModel();
        $this->certificadoModel = new CertificadoModel();
        $this->marcaModel       = new MarcaModel();
        $this->checklistModel   = new ChecklistModel();
        $this->docModel         = new DocumentacionModel();
        $this->servicioModel    = new ServicioModel();
    }

    public function index()
    {
        $id_cuenta = session('id_cuenta') ?: null;
        $equipos   = $this->equipoModel->getEquiposConCuenta($id_cuenta);

        $alertas = $this->_alertasPorEquipo($id_cuenta);
        foreach ($equipos as &$eq) {
            $eq['checklists']    = $this->checklistModel->getChecklistsDeEquipo((int)$eq['id_equipo']);
            $eq['estado_alerta'] = $alertas[(int)$eq['id_equipo']] ?? 'ok';
        }
        unset($eq);

        return view('equipos/index', [
            'titulo'  => 'Gestión de Equipos',
            'equipos' => $equipos,
        ]);
    }

    /**
     * Para cada equipo, el peor estado entre sus accesorios, certificados,
     * documentación y servicios: 'vencido' | 'alerta' | 'ok'.
     * Se calcula con pocas consultas agregadas (no una por vehículo).
     */
    private function _alertasPorEquipo($id_cuenta): array
    {
        $db   = db_connect();
        $hoy  = date('Y-m-d');
        $en30 = date('Y-m-d', strtotime('+30 days'));

        $vencidos = [];
        $alertas  = [];

        // Accesorios (componentes) con vencimiento propio
        $qc = $db->table('componentes')->select('id_equipo, fecha_vencimiento');
        if ($id_cuenta) $qc->where('id_cuenta', $id_cuenta);
        foreach ($qc->get()->getResultArray() as $c) {
            if (empty($c['fecha_vencimiento'])) continue;
            $idEq = (int) $c['id_equipo'];
            if ($c['fecha_vencimiento'] < $hoy) $vencidos[$idEq] = true;
            elseif ($c['fecha_vencimiento'] <= $en30) $alertas[$idEq] = true;
        }

        // Certificados (vía componentes, para llegar al equipo)
        $qcert = $db->table('certificados cert')
            ->select('c.id_equipo, cert.fecha_vencimiento')
            ->join('componentes c', 'c.id_componente = cert.id_componente');
        if ($id_cuenta) $qcert->where('c.id_cuenta', $id_cuenta);
        foreach ($qcert->get()->getResultArray() as $c) {
            $idEq = (int) $c['id_equipo'];
            if ($c['fecha_vencimiento'] < $hoy) $vencidos[$idEq] = true;
            elseif ($c['fecha_vencimiento'] <= $en30) $alertas[$idEq] = true;
        }

        // Documentación
        $this->docModel->recalcularEstados();
        $qd = $db->table('documentaciones')->select('id_equipo, estado');
        if ($id_cuenta) $qd->where('id_cuenta', $id_cuenta);
        foreach ($qd->get()->getResultArray() as $d) {
            $idEq = (int) $d['id_equipo'];
            if ($d['estado'] === 'vencido') $vencidos[$idEq] = true;
            elseif ($d['estado'] === 'por_vencer') $alertas[$idEq] = true;
        }

        // Servicios de mantenimiento
        foreach ($this->servicioModel->getServiciosDeCuenta($id_cuenta) as $s) {
            $idEq = (int) $s['id_equipo'];
            if ($s['estado'] === 'vencido') $vencidos[$idEq] = true;
            elseif ($s['estado'] === 'alerta') $alertas[$idEq] = true;
        }

        $resultado = [];
        foreach ($alertas as $idEq => $_) $resultado[$idEq] = 'alerta';
        foreach ($vencidos as $idEq => $_) $resultado[$idEq] = 'vencido'; // vencido pisa a alerta
        return $resultado;
    }

    public function nuevo()
    {
        return view('equipos/form', [
            'titulo' => 'Nuevo Equipo',
            'equipo' => null,
            'marcas' => $this->marcaModel->getListado((int) session('id_cuenta')),
        ]);
    }

    public function guardar()
    {
        $rules = [
            'codigo'      => 'required|max_length[50]',
            'descripcion' => 'permit_empty|max_length[255]',
            'marca'       => 'permit_empty|max_length[100]',
            'modelo'      => 'permit_empty|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return view('equipos/form', [
                'titulo'     => 'Nuevo Equipo',
                'equipo'     => null,
                'marcas'     => $this->marcaModel->getListado((int) session('id_cuenta')),
                'validation' => $this->validator,
            ]);
        }

        $fechaIngreso  = $this->request->getPost('fecha_ingreso') ?: null;
        $fechaGarantia = $this->request->getPost('fecha_garantia') ?: null;
        if ($fechaIngreso && $fechaGarantia && $fechaGarantia < $fechaIngreso) {
            return redirect()->back()->withInput()
                ->with('error', 'La fecha de garantía no puede ser anterior a la fecha de ingreso.');
        }

        $codigoInterno = trim((string) $this->request->getPost('codigo_interno')) ?: null;
        if ($codigoInterno && $this->_codigoInternoDuplicado((int) session('id_cuenta'), $codigoInterno)) {
            return redirect()->back()->withInput()->with('error', 'Ya existe un equipo con ese código interno.');
        }

        $this->equipoModel->save([
            'id_cuenta'           => session('id_cuenta') ?: null,
            'codigo'              => $this->request->getPost('codigo'),
            'descripcion'         => $this->request->getPost('descripcion'),
            'id_marca'            => $this->request->getPost('id_marca') ?: null,
            'modelo'              => $this->request->getPost('modelo'),
            'dominio'             => $this->request->getPost('dominio'),
            'numero_serie'        => $this->request->getPost('numero_serie'),
            'fecha_garantia'      => $fechaGarantia,
            'descripcion_tecnica' => $this->request->getPost('descripcion_tecnica'),
            'fecha_ingreso'       => $fechaIngreso,
            'estado'              => 1,
            'codigo_interno'      => $codigoInterno,
            'color'               => $this->request->getPost('color') ?: null,
        ]);

        return redirect()->to('/equipos')->with('success', 'Equipo registrado correctamente.');
    }

    public function editar($id)
    {
        $equipo = $this->_getEquipo((int) $id);
        if (!$equipo) return redirect()->to('/equipos')->with('error', 'Equipo no encontrado.');

        return view('equipos/form', [
            'titulo' => 'Editar Equipo',
            'equipo' => $equipo,
            'marcas' => $this->marcaModel->getListado((int) session('id_cuenta')),
        ]);
    }

    public function actualizar($id)
    {
        $rules = [
            'codigo'      => 'required|max_length[50]',
            'descripcion' => 'permit_empty|max_length[255]',
            'marca'       => 'permit_empty|max_length[100]',
            'modelo'      => 'permit_empty|max_length[100]',
        ];

        $equipo = $this->_getEquipo((int) $id);
        if (!$equipo) return redirect()->to('/equipos')->with('error', 'Equipo no encontrado.');

        if (!$this->validate($rules)) {
            return view('equipos/form', [
                'titulo'     => 'Editar Equipo',
                'equipo'     => $equipo,
                'marcas'     => $this->marcaModel->getListado((int) session('id_cuenta')),
                'validation' => $this->validator,
            ]);
        }

        $fechaIngreso  = $this->request->getPost('fecha_ingreso') ?: null;
        $fechaGarantia = $this->request->getPost('fecha_garantia') ?: null;
        if ($fechaIngreso && $fechaGarantia && $fechaGarantia < $fechaIngreso) {
            return redirect()->back()->withInput()
                ->with('error', 'La fecha de garantía no puede ser anterior a la fecha de ingreso.');
        }

        $codigoInterno = trim((string) $this->request->getPost('codigo_interno')) ?: null;
        if ($codigoInterno && $this->_codigoInternoDuplicado((int) session('id_cuenta'), $codigoInterno, (int) $id)) {
            return redirect()->back()->withInput()->with('error', 'Ya existe un equipo con ese código interno.');
        }

        $this->equipoModel->update($id, [
            'codigo'              => $this->request->getPost('codigo'),
            'descripcion'         => $this->request->getPost('descripcion'),
            'id_marca'            => $this->request->getPost('id_marca') ?: null,
            'modelo'              => $this->request->getPost('modelo'),
            'dominio'             => $this->request->getPost('dominio'),
            'numero_serie'        => $this->request->getPost('numero_serie'),
            'fecha_garantia'      => $fechaGarantia,
            'descripcion_tecnica' => $this->request->getPost('descripcion_tecnica'),
            'fecha_ingreso'       => $fechaIngreso,
            'estado'              => $this->request->getPost('estado') ?? 1,
            'codigo_interno'      => $codigoInterno,
            'color'               => $this->request->getPost('color') ?: null,
        ]);

        return redirect()->to('/equipos')->with('success', 'Equipo actualizado correctamente.');
    }

    public function eliminar($id)
    {
        $equipo = $this->_getEquipo((int) $id);
        if (!$equipo) return redirect()->to('/equipos')->with('error', 'Equipo no encontrado.');

        $this->equipoModel->update($id, ['estado' => 0]);
        return redirect()->to('/equipos')->with('success', 'Equipo desactivado.');
    }

    public function ver($id)
    {
        $equipo = $this->_getEquipo((int) $id);
        if (!$equipo) return redirect()->to('/equipos')->with('error', 'Equipo no encontrado.');

        if (session('rol_activo') === 'conductor') {
            $tieneAcceso = db_connect()
                ->table('circuitos')
                ->where('cuenta_id', session('id_cuenta'))
                ->where('chofer_id', session('id_usuario'))
                ->where('vehiculo_id', $id)
                ->countAllResults() > 0;

            if (!$tieneAcceso) {
                return redirect()->to('/circuitos')->with('error', 'Solo podés ver el vehículo asignado a tus circuitos.');
            }
        }

        $id_cuenta = session('id_cuenta');

        $componentes = $this->componenteModel->getComponentesPorEquipo($id);

        // Para cada accesorio, cargar sus certificados
        $certificadosPorComponente = [];
        foreach ($componentes as $comp) {
            $certificadosPorComponente[$comp['id_componente']] =
                $this->certificadoModel->getCertificadosPorComponente($comp['id_componente']);
        }

        $this->docModel->recalcularEstados();

        return view('equipos/ver', [
            'titulo'                    => 'Detalle del Equipo',
            'equipo'                    => $equipo,
            'componentes'               => $componentes,
            'certificadosPorComponente' => $certificadosPorComponente,
            'documentaciones'           => $this->docModel->getPorEquipo((int) $id, $id_cuenta),
            'servicios'                 => $this->servicioModel->getServiciosDeEquipo((int) $id, $id_cuenta),
        ]);
    }

    /**
     * Busca un equipo por id y valida que pertenezca a la cuenta activa.
     * Devuelve null si no existe o es de otra cuenta (evita IDOR).
     */
    private function _getEquipo(int $id): ?array
    {
        $equipo = $this->equipoModel->getUnoConMarca($id);
        if (!$equipo || (int) $equipo['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $equipo;
    }

    private function _codigoInternoDuplicado(int $id_cuenta, string $codigoInterno, ?int $idActual = null): bool
    {
        $q = $this->equipoModel->where('id_cuenta', $id_cuenta)->where('codigo_interno', $codigoInterno);
        if ($idActual) {
            $q->where('id_equipo !=', $idActual);
        }
        return $q->countAllResults() > 0;
    }
}
