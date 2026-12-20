<?php

namespace App\Controllers;

use App\Models\TipoOtModel;
use App\Models\OtSectorModel;
use App\Models\EspecialidadModel;
use App\Models\CuentaModel;
use App\Models\ContratoModel;

/**
 * Configuración de Taller: catálogos de Tipos de OT, Sectores y
 * Especialidades, más la configuración de cuenta para el módulo de Órdenes
 * de Trabajo (formato de PDF, firma del chofer, modo de imputación de
 * stock, contrato obligatorio / interno). Solo administrador.
 */
class ConfiguracionTaller extends BaseController
{
    protected TipoOtModel $tipoModel;
    protected OtSectorModel $sectorModel;
    protected EspecialidadModel $especialidadModel;
    protected CuentaModel $cuentaModel;

    public function __construct()
    {
        $this->tipoModel         = new TipoOtModel();
        $this->sectorModel       = new OtSectorModel();
        $this->especialidadModel = new EspecialidadModel();
        $this->cuentaModel       = new CuentaModel();
    }

    private function _soloAdmin()
    {
        if (session('rol_activo') !== 'administrador') {
            return redirect()->to('/')->with('error', 'Solo los administradores pueden acceder a la configuración de taller.');
        }
        return null;
    }

    public function index()
    {
        if ($r = $this->_soloAdmin()) return $r;

        $id_cuenta = (int) session('id_cuenta');
        $contratoModel = new ContratoModel();

        return view('configuracion_taller/index', [
            'titulo'        => 'Configuración de Taller',
            'tipos'         => $this->tipoModel->getListadoConConteo($id_cuenta),
            'sectores'      => $this->sectorModel->getListadoConConteo($id_cuenta),
            'especialidades'=> $this->especialidadModel->getListadoConConteo($id_cuenta),
            'cuenta'        => $this->cuentaModel->find($id_cuenta),
            'contratos'     => $contratoModel->getConDetalle($id_cuenta),
        ]);
    }

    // -------------------------------------------------------
    // Tipos de OT
    // -------------------------------------------------------

    public function guardarTipo()
    {
        if ($r = $this->_soloAdmin()) return $r;

        $id_cuenta = (int) session('id_cuenta');
        $nombre    = trim((string) $this->request->getPost('nombre'));
        if (!$nombre) {
            return redirect()->to('/configuracion/taller')->with('error', 'El nombre del tipo de OT es requerido.');
        }
        if ($this->tipoModel->where('id_cuenta', $id_cuenta)->where('nombre', $nombre)->countAllResults() > 0) {
            return redirect()->to('/configuracion/taller')->with('error', 'Ya existe un tipo de OT con ese nombre.');
        }

        $this->tipoModel->insert([
            'id_cuenta'            => $id_cuenta,
            'nombre'               => $nombre,
            'resuelve_servicios'   => $this->request->getPost('resuelve_servicios') ? 1 : 0,
            'fotos_minimas_cierre' => (int) $this->request->getPost('fotos_minimas_cierre') ?: 0,
            'es_base'              => 0,
            'activo'               => 1,
        ]);

        return redirect()->to('/configuracion/taller')->with('success', 'Tipo de OT creado.');
    }

    public function actualizarTipo($id)
    {
        if ($r = $this->_soloAdmin()) return $r;

        $tipo = $this->tipoModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$tipo) {
            return redirect()->to('/configuracion/taller')->with('error', 'Tipo de OT no encontrado.');
        }

        $this->tipoModel->update($id, [
            'resuelve_servicios'   => $this->request->getPost('resuelve_servicios') ? 1 : 0,
            'fotos_minimas_cierre' => (int) $this->request->getPost('fotos_minimas_cierre') ?: 0,
        ]);

        return redirect()->to('/configuracion/taller')->with('success', 'Tipo de OT actualizado.');
    }

    public function cambiarEstadoTipo($id)
    {
        if ($r = $this->_soloAdmin()) return $r;

        $tipo = $this->tipoModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$tipo) {
            return redirect()->to('/configuracion/taller')->with('error', 'Tipo de OT no encontrado.');
        }

        $this->tipoModel->update($id, ['activo' => $tipo['activo'] ? 0 : 1]);
        return redirect()->to('/configuracion/taller')->with('success', $tipo['activo'] ? 'Tipo desactivado.' : 'Tipo reactivado.');
    }

    public function eliminarTipo($id)
    {
        if ($r = $this->_soloAdmin()) return $r;

        $tipo = $this->tipoModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$tipo) {
            return redirect()->to('/configuracion/taller')->with('error', 'Tipo de OT no encontrado.');
        }
        if ($tipo['es_base']) {
            return redirect()->to('/configuracion/taller')->with('error', 'Los tipos base del sistema no se pueden eliminar — desactivalo en su lugar.');
        }

        $enUso = db_connect()->table('ordenes_trabajo')->where('id_tipo_ot', $id)->countAllResults();
        if ($enUso > 0) {
            return redirect()->to('/configuracion/taller')->with('error', "No se puede eliminar: tiene {$enUso} orden(es) de trabajo asociada(s). Desactivalo en su lugar.");
        }

        $this->tipoModel->delete($id);
        return redirect()->to('/configuracion/taller')->with('success', 'Tipo de OT eliminado.');
    }

    // -------------------------------------------------------
    // Sectores
    // -------------------------------------------------------

    public function guardarSector()
    {
        if ($r = $this->_soloAdmin()) return $r;

        $id_cuenta = (int) session('id_cuenta');
        $nombre    = trim((string) $this->request->getPost('nombre'));
        if (!$nombre) {
            return redirect()->to('/configuracion/taller')->with('error', 'El nombre del sector es requerido.');
        }
        if ($this->sectorModel->where('id_cuenta', $id_cuenta)->where('nombre', $nombre)->countAllResults() > 0) {
            return redirect()->to('/configuracion/taller')->with('error', 'Ya existe un sector con ese nombre.');
        }

        $this->sectorModel->insert([
            'id_cuenta' => $id_cuenta,
            'nombre'    => $nombre,
            'usa_panos' => $this->request->getPost('usa_panos') ? 1 : 0,
            'orden'     => (int) $this->request->getPost('orden') ?: 0,
            'activo'    => 1,
        ]);

        return redirect()->to('/configuracion/taller')->with('success', 'Sector creado.');
    }

    public function actualizarSector($id)
    {
        if ($r = $this->_soloAdmin()) return $r;

        $sector = $this->sectorModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$sector) {
            return redirect()->to('/configuracion/taller')->with('error', 'Sector no encontrado.');
        }

        $this->sectorModel->update($id, [
            'usa_panos' => $this->request->getPost('usa_panos') ? 1 : 0,
            'orden'     => (int) $this->request->getPost('orden') ?: 0,
        ]);

        return redirect()->to('/configuracion/taller')->with('success', 'Sector actualizado.');
    }

    public function cambiarEstadoSector($id)
    {
        if ($r = $this->_soloAdmin()) return $r;

        $sector = $this->sectorModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$sector) {
            return redirect()->to('/configuracion/taller')->with('error', 'Sector no encontrado.');
        }

        $this->sectorModel->update($id, ['activo' => $sector['activo'] ? 0 : 1]);
        return redirect()->to('/configuracion/taller')->with('success', $sector['activo'] ? 'Sector desactivado.' : 'Sector reactivado.');
    }

    public function eliminarSector($id)
    {
        if ($r = $this->_soloAdmin()) return $r;

        $sector = $this->sectorModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$sector) {
            return redirect()->to('/configuracion/taller')->with('error', 'Sector no encontrado.');
        }

        $enUso = db_connect()->table('ot_tareas')->where('id_ot_sector', $id)->countAllResults();
        if ($enUso > 0) {
            return redirect()->to('/configuracion/taller')->with('error', "No se puede eliminar: tiene {$enUso} tarea(s) asociada(s). Desactivalo en su lugar.");
        }

        $this->sectorModel->delete($id);
        return redirect()->to('/configuracion/taller')->with('success', 'Sector eliminado.');
    }

    // -------------------------------------------------------
    // Especialidades
    // -------------------------------------------------------

    public function guardarEspecialidad()
    {
        if ($r = $this->_soloAdmin()) return $r;

        $id_cuenta = (int) session('id_cuenta');
        $nombre    = trim((string) $this->request->getPost('nombre'));
        $letra     = trim((string) $this->request->getPost('letra'));
        if (!$nombre || !$letra) {
            return redirect()->to('/configuracion/taller')->with('error', 'Nombre y letra son requeridos.');
        }
        if ($this->especialidadModel->where('id_cuenta', $id_cuenta)->where('nombre', $nombre)->countAllResults() > 0) {
            return redirect()->to('/configuracion/taller')->with('error', 'Ya existe una especialidad con ese nombre.');
        }

        $this->especialidadModel->insert([
            'id_cuenta'  => $id_cuenta,
            'nombre'     => $nombre,
            'letra'      => $letra,
            'costo_hora' => (float) $this->request->getPost('costo_hora') ?: 0,
            'activo'     => 1,
        ]);

        return redirect()->to('/configuracion/taller')->with('success', 'Especialidad creada.');
    }

    public function actualizarEspecialidad($id)
    {
        if ($r = $this->_soloAdmin()) return $r;

        $especialidad = $this->especialidadModel->getUna((int) $id, (int) session('id_cuenta'));
        if (!$especialidad) {
            return redirect()->to('/configuracion/taller')->with('error', 'Especialidad no encontrada.');
        }

        $letra = trim((string) $this->request->getPost('letra'));
        $this->especialidadModel->update($id, [
            'letra'      => $letra ?: $especialidad['letra'],
            'costo_hora' => (float) $this->request->getPost('costo_hora') ?: 0,
        ]);

        return redirect()->to('/configuracion/taller')->with('success', 'Especialidad actualizada. Las horas ya cargadas no cambian de costo.');
    }

    public function cambiarEstadoEspecialidad($id)
    {
        if ($r = $this->_soloAdmin()) return $r;

        $especialidad = $this->especialidadModel->getUna((int) $id, (int) session('id_cuenta'));
        if (!$especialidad) {
            return redirect()->to('/configuracion/taller')->with('error', 'Especialidad no encontrada.');
        }

        $this->especialidadModel->update($id, ['activo' => $especialidad['activo'] ? 0 : 1]);
        return redirect()->to('/configuracion/taller')->with('success', $especialidad['activo'] ? 'Especialidad desactivada.' : 'Especialidad reactivada.');
    }

    public function eliminarEspecialidad($id)
    {
        if ($r = $this->_soloAdmin()) return $r;

        $especialidad = $this->especialidadModel->getUna((int) $id, (int) session('id_cuenta'));
        if (!$especialidad) {
            return redirect()->to('/configuracion/taller')->with('error', 'Especialidad no encontrada.');
        }

        $enUso = db_connect()->table('ot_horas')->where('id_especialidad', $id)->countAllResults()
            + db_connect()->table('ot_horas_tabuladas')->where('id_especialidad', $id)->countAllResults();
        if ($enUso > 0) {
            return redirect()->to('/configuracion/taller')->with('error', "No se puede eliminar: está en uso ({$enUso} referencia(s)). Desactivala en su lugar.");
        }

        $this->especialidadModel->delete($id);
        return redirect()->to('/configuracion/taller')->with('success', 'Especialidad eliminada.');
    }

    // -------------------------------------------------------
    // Configuración de cuenta
    // -------------------------------------------------------

    public function guardarConfig()
    {
        if ($r = $this->_soloAdmin()) return $r;

        $id_cuenta = (int) session('id_cuenta');

        $idContratoEstructura = (int) $this->request->getPost('id_contrato_estructura') ?: null;
        if ($idContratoEstructura) {
            $contratoModel = new ContratoModel();
            $contrato = $contratoModel->getUnoConDetalle($idContratoEstructura);
            if (!$contrato || (int) $contrato['cuenta_id'] !== $id_cuenta) {
                return redirect()->to('/configuracion/taller')->with('error', 'Contrato interno no válido.');
            }
        }

        $this->cuentaModel->update($id_cuenta, [
            'ot_codigo_formulario'        => trim((string) $this->request->getPost('ot_codigo_formulario')) ?: null,
            'ot_revision'                 => trim((string) $this->request->getPost('ot_revision')) ?: null,
            'ot_recomendaciones'          => $this->request->getPost('ot_recomendaciones') ?: null,
            'ot_firma_chofer_obligatoria' => $this->request->getPost('ot_firma_chofer_obligatoria') ? 1 : 0,
            'modo_imputacion_stock'       => in_array($this->request->getPost('modo_imputacion_stock'), ['consumo', 'compra'], true) ? $this->request->getPost('modo_imputacion_stock') : 'consumo',
            'contrato_obligatorio'        => $this->request->getPost('contrato_obligatorio') ? 1 : 0,
            'id_contrato_estructura'      => $idContratoEstructura,
        ]);

        return redirect()->to('/configuracion/taller')->with('success', 'Configuración de taller actualizada.');
    }
}
