<?php

namespace App\Controllers;

use App\Libraries\Imputador;
use App\Models\ContratoModel;
use App\Models\CuentaModel;
use App\Models\EquipoModel;
use App\Models\EspecialidadModel;
use App\Models\OrdenServicioModel;
use App\Models\OrdenTrabajoModel;
use App\Models\OtHoraModel;
use App\Models\OtServicioModel;
use App\Models\OtSectorModel;
use App\Models\OtTareaModel;
use App\Models\OtTerceroModel;
use App\Models\PersonalModel;
use App\Models\ProveedorModel;
use App\Models\ServicioModel;
use App\Models\Stock\AlmacenModel;
use App\Models\Stock\CentroCostoModel;
use App\Models\Stock\Compras\SolicitudModel;
use App\Models\Stock\MovimientoModel;
use App\Models\TipoOtModel;

class OrdenesTrabajo extends BaseController
{
    protected OrdenTrabajoModel     $otModel;
    protected OtServicioModel       $otServicioModel;
    protected OtTareaModel          $otTareaModel;
    protected OtHoraModel           $otHoraModel;
    protected OtTerceroModel        $otTerceroModel;
    protected TipoOtModel           $tipoOtModel;
    protected OtSectorModel         $sectorModel;
    protected EspecialidadModel     $especialidadModel;
    protected EquipoModel           $equipoModel;
    protected AlmacenModel          $almacenModel;
    protected CentroCostoModel      $centroModel;
    protected ContratoModel         $contratoModel;
    protected PersonalModel         $personalModel;
    protected ProveedorModel        $proveedorModel;
    protected ServicioModel         $servicioModel;
    protected OrdenServicioModel    $ordenServicioModel;
    protected MovimientoModel       $movimientoModel;
    protected SolicitudModel        $solicitudModel;
    protected CuentaModel           $cuentaModel;

    public function __construct()
    {
        $this->otModel            = new OrdenTrabajoModel();
        $this->otServicioModel    = new OtServicioModel();
        $this->otTareaModel       = new OtTareaModel();
        $this->otHoraModel        = new OtHoraModel();
        $this->otTerceroModel     = new OtTerceroModel();
        $this->tipoOtModel        = new TipoOtModel();
        $this->sectorModel        = new OtSectorModel();
        $this->especialidadModel  = new EspecialidadModel();
        $this->equipoModel        = new EquipoModel();
        $this->almacenModel       = new AlmacenModel();
        $this->centroModel        = new CentroCostoModel();
        $this->contratoModel      = new ContratoModel();
        $this->personalModel      = new PersonalModel();
        $this->proveedorModel     = new ProveedorModel();
        $this->servicioModel      = new ServicioModel();
        $this->ordenServicioModel = new OrdenServicioModel();
        $this->movimientoModel    = new MovimientoModel();
        $this->solicitudModel     = new SolicitudModel();
        $this->cuentaModel        = new CuentaModel();
    }

    /**
     * Abrir/ejecutar/cerrar/anular es de encargado_taller o administrador
     * (regla 15). El resto (listado, ver) está abierto a cualquier rol no
     * conductor — el conductor ya queda bloqueado antes de llegar acá por
     * ConductorFilter (el prefijo ordenes-trabajo no está en su allowlist).
     */
    private function _puedeGestionar(): bool
    {
        return in_array(session('rol_activo'), ['administrador', 'encargado_taller'], true);
    }

    // -------------------------------------------------------
    // Listado
    // -------------------------------------------------------

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');

        $filtros = array_filter([
            'estado'     => $this->request->getGet('estado'),
            'id_tipo_ot' => $this->request->getGet('tipo'),
            'id_equipo'  => $this->request->getGet('equipo'),
        ]);

        return view('ordenes_trabajo/index', [
            'titulo'  => 'Órdenes de Trabajo',
            'ordenes' => $this->otModel->getListado($id_cuenta, $filtros),
            'tipos'   => $this->tipoOtModel->getListado($id_cuenta),
            'equipos' => $this->equipoModel->getEquiposActivos($id_cuenta),
        ]);
    }

    // -------------------------------------------------------
    // Alta
    // -------------------------------------------------------

    public function nuevo($idEquipo = null)
    {
        if (!$this->_puedeGestionar()) {
            return redirect()->to('/ordenes-trabajo')->with('error', 'No tenés permisos para abrir una OT.');
        }

        $id_cuenta = (int) session('id_cuenta');
        $idEquipo  = (int) ($idEquipo ?? 0);

        // §5.1: contrato sugerido = el de la OS en curso del vehículo (editable).
        $idContratoSugerido = null;
        if ($idEquipo) {
            $osEnCurso = $this->ordenServicioModel->getEnEjecucionPorEquipo($idEquipo);
            $idContratoSugerido = $osEnCurso['id_contrato'] ?? null;
        }

        return view('ordenes_trabajo/form', array_merge($this->_datosFormulario($id_cuenta), [
            'titulo'          => 'Nueva Orden de Trabajo',
            'id_equipo_preseleccionado'   => $idEquipo,
            'id_contrato_sugerido'        => $idContratoSugerido,
            'numero'          => $this->otModel->generarNumero($id_cuenta),
        ]));
    }

    public function guardar()
    {
        if (!$this->_puedeGestionar()) {
            return redirect()->to('/ordenes-trabajo')->with('error', 'No tenés permisos para abrir una OT.');
        }

        $id_cuenta = (int) session('id_cuenta');
        $cuenta    = $this->cuentaModel->find($id_cuenta);
        $p         = $this->request->getPost();

        $idEquipo = (int) ($p['id_equipo'] ?? 0);
        $equipo   = $this->equipoModel->find($idEquipo);
        if (!$equipo || (int) $equipo['id_cuenta'] !== $id_cuenta) {
            return redirect()->back()->withInput()->with('error', 'Elegí un vehículo válido.');
        }

        $idTipo = (int) ($p['id_tipo_ot'] ?? 0);
        $tipo   = $this->tipoOtModel->getUno($idTipo, $id_cuenta);
        if (!$tipo || !$tipo['activo']) {
            return redirect()->back()->withInput()->with('error', 'Elegí un tipo de OT válido.');
        }

        $idAlmacen = (int) ($p['id_almacen'] ?? 0);
        $almacen   = $this->almacenModel->find($idAlmacen);
        if (!$almacen || (int) $almacen['id_cuenta'] !== $id_cuenta) {
            return redirect()->back()->withInput()->with('error', 'Elegí un depósito válido.');
        }

        $idCentro = (int) ($p['id_centro_costo'] ?? 0);
        $centro   = $this->centroModel->getUno($idCentro, $id_cuenta);
        if (!$centro) {
            return redirect()->back()->withInput()->with('error', 'Elegí un centro de costo válido.');
        }

        $idContrato = (int) ($p['id_contrato'] ?? 0) ?: null;
        if ($idContrato) {
            $contrato = $this->contratoModel->getUnoConDetalle($idContrato);
            if (!$contrato || (int) $contrato['cuenta_id'] !== $id_cuenta) {
                return redirect()->back()->withInput()->with('error', 'El contrato elegido no es válido.');
            }
        }
        if (!$idContrato && !empty($cuenta['contrato_obligatorio'])) {
            $idContrato = $cuenta['id_contrato_estructura'] ?? null;
            if (!$idContrato) {
                return redirect()->back()->withInput()->with('error',
                    'Esta cuenta exige contrato en toda OT. Elegí uno, o configurá el "contrato interno" en Configuración de Taller.');
            }
        }

        $idChofer = (int) ($p['id_personal_chofer'] ?? 0) ?: null;
        if ($idChofer) {
            $chofer = $this->personalModel->find($idChofer);
            if (!$chofer || (int) $chofer['id_cuenta'] !== $id_cuenta) {
                return redirect()->back()->withInput()->with('error', 'El chofer elegido no es válido.');
            }
        }

        // Servicios a resolver (regla 1: obligatorio si el tipo resuelve_servicios).
        $idsServicios = array_filter(array_map('intval', (array) ($p['servicios'] ?? [])));
        if (!empty($tipo['resuelve_servicios']) && empty($idsServicios)) {
            return redirect()->back()->withInput()->with('error', 'Este tipo de OT exige elegir al menos un servicio a resolver.');
        }
        foreach ($idsServicios as $idServicio) {
            $servicio = $this->servicioModel->find($idServicio);
            if (!$servicio || (int) $servicio['id_cuenta'] !== $id_cuenta || (int) $servicio['id_equipo'] !== $idEquipo) {
                return redirect()->back()->withInput()->with('error', 'Uno de los servicios elegidos no pertenece a este vehículo.');
            }
            if ($this->otModel->servicioEnOtraOtAbierta($idServicio)) {
                return redirect()->back()->withInput()->with('error',
                    "El servicio «{$servicio['descripcion']}» ya está en otra OT abierta o en ejecución.");
            }
        }

        // Lecturas de ingreso (regla 7: lectura menor a la última, rechazada salvo admin+motivo).
        $kmIngreso = trim((string) ($p['km_ingreso'] ?? '')) !== '' ? (float) $p['km_ingreso'] : null;
        $hsIngreso = trim((string) ($p['hs_ingreso'] ?? '')) !== '' ? (float) $p['hs_ingreso'] : null;
        $motivoAjuste = trim((string) ($p['motivo_ajuste_lectura'] ?? ''));

        $chequeoLectura = $this->_chequearLectura($equipo, 'odometro_actual', $kmIngreso, $motivoAjuste)
            ?? $this->_chequearLectura($equipo, 'horometro_actual', $hsIngreso, $motivoAjuste);
        if ($chequeoLectura !== null) {
            return redirect()->back()->withInput()->with('error', $chequeoLectura);
        }

        $fechaIngreso = trim((string) ($p['fecha_ingreso'] ?? '')) ?: date('Y-m-d H:i:s');
        $combustible  = in_array($p['combustible'] ?? null, ['vacio', '1/4', '1/2', '3/4', 'lleno'], true) ? $p['combustible'] : null;

        $db = db_connect();
        $db->transStart();

        $idOt = $this->otModel->insert([
            'id_cuenta'          => $id_cuenta,
            'numero'             => $this->otModel->generarNumero($id_cuenta),
            'id_tipo_ot'         => $idTipo,
            'id_equipo'          => $idEquipo,
            'id_almacen'         => $idAlmacen,
            'id_contrato'        => $idContrato,
            'id_centro_costo'    => $idCentro,
            'id_personal_chofer' => $idChofer,
            'fecha_ingreso'      => $fechaIngreso,
            'km_ingreso'         => $kmIngreso,
            'hs_ingreso'         => $hsIngreso,
            'combustible'        => $combustible,
            'inspeccion_visual'  => trim((string) ($p['inspeccion_visual'] ?? '')) ?: null,
            'observaciones'      => trim((string) ($p['observaciones'] ?? '')) ?: null,
            'estado'             => 'abierta',
            'id_usuario_alta'    => session('id_usuario'),
        ]);

        if ($idsServicios) {
            $this->otServicioModel->vincular($idOt, $idsServicios);
        }

        if ($kmIngreso !== null) {
            $this->_registrarLectura($id_cuenta, $idEquipo, 'km', $kmIngreso, $idOt, $motivoAjuste);
        }
        if ($hsIngreso !== null) {
            $this->_registrarLectura($id_cuenta, $idEquipo, 'horas', $hsIngreso, $idOt, $motivoAjuste);
        }

        $db->table('ot_auditoria')->insert([
            'id_ot'      => $idOt,
            'accion'     => 'apertura',
            'id_usuario' => session('id_usuario'),
            'fecha'      => date('Y-m-d H:i:s'),
        ]);

        $db->transComplete();

        return redirect()->to('/ordenes-trabajo/' . $idOt)->with('success', 'Orden de trabajo abierta correctamente.');
    }

    /**
     * AJAX: servicios vencidos/en alerta de un vehículo, que no estén ya en
     * otra OT abierta — para el selector de "servicios a resolver" del alta.
     */
    public function serviciosDelEquipo($idEquipo)
    {
        $id_cuenta = (int) session('id_cuenta');
        $equipo    = $this->equipoModel->find((int) $idEquipo);
        if (!$equipo || (int) $equipo['id_cuenta'] !== $id_cuenta) {
            return $this->response->setJSON([]);
        }

        $servicios = $this->servicioModel->getServiciosDeEquipo((int) $idEquipo, $id_cuenta);
        $resultado = [];
        foreach ($servicios as $s) {
            if (!in_array($s['estado'], ['vencido', 'alerta'], true)) continue;
            if ($this->otModel->servicioEnOtraOtAbierta((int) $s['id_servicio'])) continue;
            $resultado[] = [
                'id_servicio' => $s['id_servicio'],
                'descripcion' => $s['descripcion'],
                'estado'      => $s['estado'],
            ];
        }

        return $this->response->setJSON($resultado);
    }

    // -------------------------------------------------------
    // Ejecución
    // -------------------------------------------------------

    public function ver($id)
    {
        $ot = $this->_getOt((int) $id);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'Orden de trabajo no encontrada.');

        $id_cuenta = (int) session('id_cuenta');

        return view('ordenes_trabajo/ver', [
            'titulo'        => 'OT ' . $ot['numero'],
            'ot'            => $ot,
            'puedeGestionar'=> $this->_puedeGestionar(),
            'servicios'     => $this->otServicioModel->getDeOt($ot['id_ot']),
            'tareas'        => $this->otTareaModel->getDeOt($ot['id_ot']),
            'sectores'      => $this->sectorModel->getListado($id_cuenta, true),
            'operarios'     => $this->personalModel->getOperariosTallerActivos($id_cuenta),
            'horas'         => $this->otHoraModel->getDeOt($ot['id_ot']),
            'especialidades'=> $this->especialidadModel->getListado($id_cuenta, true),
            'terceros'      => $this->otTerceroModel->getDeOt($ot['id_ot']),
            'proveedores'   => $this->proveedorModel->getListado($id_cuenta),
            'salidas'       => $this->movimientoModel->getDeOrdenTrabajo($ot['id_ot']),
            'solicitudes'   => $this->solicitudModel->getDeOrdenTrabajo($ot['id_ot']),
            'costos'        => Imputador::totalesPorOt($ot['id_ot']),
        ]);
    }

    public function pasarEnEjecucion($id)
    {
        $ot = $this->_getOt((int) $id);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'Orden de trabajo no encontrada.');
        if (!$this->_puedeGestionar()) {
            return redirect()->back()->with('error', 'No tenés permisos para esta acción.');
        }
        if ($ot['estado'] !== 'abierta') {
            return redirect()->back()->with('error', 'Solo una OT abierta puede pasar a en ejecución.');
        }

        $this->otModel->update($ot['id_ot'], ['estado' => 'en_ejecucion']);
        return redirect()->back()->with('success', 'OT pasada a en ejecución.');
    }

    // -------------------------------------------------------
    // Cierre, anulación, reapertura
    // -------------------------------------------------------

    public function cerrar($id)
    {
        $ot = $this->_getOt((int) $id);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'Orden de trabajo no encontrada.');
        if (!$this->_puedeGestionar()) {
            return redirect()->back()->with('error', 'No tenés permisos para esta acción.');
        }
        if (!in_array($ot['estado'], ['abierta', 'en_ejecucion'], true)) {
            return redirect()->back()->with('error', 'Esta OT no se puede cerrar desde su estado actual.');
        }

        $db = db_connect();

        // Regla 8: no se cierra con Salidas de stock en borrador.
        $hayBorrador = $db->table('stock_movimientos')
            ->where('id_orden_trabajo', $ot['id_ot'])->where('tipo', 'salida')->where('estado', 'borrador')
            ->countAllResults() > 0;
        if ($hayBorrador) {
            return redirect()->back()->with('error', 'No se puede cerrar: hay Salidas de stock en borrador de esta OT. Confirmalas o eliminalas primero.');
        }

        $p            = $this->request->getPost();
        $fechaEntrega = trim((string) ($p['fecha_entrega'] ?? '')) ?: date('Y-m-d H:i:s');
        $kmSalida     = trim((string) ($p['km_salida'] ?? '')) !== '' ? (float) $p['km_salida'] : null;
        $hsSalida     = trim((string) ($p['hs_salida'] ?? '')) !== '' ? (float) $p['hs_salida'] : null;
        $motivoAjuste = trim((string) ($p['motivo_ajuste_lectura'] ?? ''));

        // Regla 6 (absoluta, igual que el CHECK de la base): salida nunca por debajo del ingreso de esta misma OT.
        if ($ot['km_ingreso'] !== null && $kmSalida !== null && $kmSalida < (float) $ot['km_ingreso']) {
            return redirect()->back()->withInput()->with('error', 'El km de salida no puede ser menor al km de ingreso de esta OT.');
        }
        if ($ot['hs_ingreso'] !== null && $hsSalida !== null && $hsSalida < (float) $ot['hs_ingreso']) {
            return redirect()->back()->withInput()->with('error', 'Las horas de salida no pueden ser menores a las de ingreso de esta OT.');
        }

        // Regla 7: contra la última lectura conocida del vehículo (puede ser más nueva que el ingreso de esta OT).
        $equipo         = $this->equipoModel->find((int) $ot['id_equipo']);
        $chequeoLectura = $this->_chequearLectura($equipo, 'odometro_actual', $kmSalida, $motivoAjuste)
            ?? $this->_chequearLectura($equipo, 'horometro_actual', $hsSalida, $motivoAjuste);
        if ($chequeoLectura !== null) {
            return redirect()->back()->withInput()->with('error', $chequeoLectura);
        }

        $facturable = !empty($p['facturable_cliente']) ? 1 : 0;

        $db->transStart();

        // Regla 4: renovar cada servicio resuelto (solo tipos que resuelve_servicios).
        if (!empty($ot['resuelve_servicios'])) {
            foreach ($this->otServicioModel->getDeOt($ot['id_ot']) as $s) {
                $servicioActual = $this->servicioModel->find($s['id_servicio']);
                if (!$servicioActual) continue;

                $db->table('ot_servicios')->where('id_ot', $ot['id_ot'])->where('id_servicio', $s['id_servicio'])->update([
                    'base_anterior_num'   => $servicioActual['lectura_base_num'],
                    'base_anterior_fecha' => $servicioActual['lectura_base_fecha'],
                ]);

                // Resetea el aviso por mail (regla 4) — email_vencido_enviado es TINYINT NOT
                // NULL (va a 0, nunca null); email_alerta_enviado es DATE NULL (sí acepta null).
                $update = ['email_vencido_enviado' => 0, 'email_alerta_enviado' => null];
                if (in_array($servicioActual['tipo'], ['kilometros', 'km'], true) && $kmSalida !== null) {
                    $update['lectura_base_num']   = $kmSalida;
                    $update['lectura_actual_num'] = $kmSalida;
                } elseif (in_array($servicioActual['tipo'], ['horas', 'hs'], true) && $hsSalida !== null) {
                    $update['lectura_base_num']   = $hsSalida;
                    $update['lectura_actual_num'] = $hsSalida;
                } elseif ($servicioActual['tipo'] === 'fecha') {
                    $fechaBase                      = substr($fechaEntrega, 0, 10);
                    $update['lectura_base_fecha']   = $fechaBase;
                    $update['lectura_actual_fecha'] = $fechaBase;
                }
                $update['estado'] = $this->servicioModel->calcularEstado(array_merge($servicioActual, $update));

                $this->servicioModel->update($s['id_servicio'], $update);
            }
        }

        // Regla 5: lecturas de salida.
        if ($kmSalida !== null) {
            $this->_registrarLectura((int) session('id_cuenta'), (int) $ot['id_equipo'], 'km', $kmSalida, $ot['id_ot'], $motivoAjuste);
        }
        if ($hsSalida !== null) {
            $this->_registrarLectura((int) session('id_cuenta'), (int) $ot['id_equipo'], 'horas', $hsSalida, $ot['id_ot'], $motivoAjuste);
        }

        // Regla 13: imputar mano de obra, un renglón por cada ot_horas cargada.
        foreach ($this->otHoraModel->getDeOt($ot['id_ot']) as $hora) {
            Imputador::imputar([
                'id_cuenta'       => session('id_cuenta'),
                'fecha'           => $hora['fecha'],
                'importe'         => $hora['importe'],
                'id_centro_costo' => $ot['id_centro_costo'],
                'id_contrato'     => $ot['id_contrato'],
                'id_equipo'       => $ot['id_equipo'],
                'id_ot'           => $ot['id_ot'],
                'tipo_costo'      => 'mano_obra',
                'origen_tipo'     => 'ot_hora',
                'origen_id'       => $hora['id_ot_hora'],
            ]);
        }

        $this->otModel->update($ot['id_ot'], [
            'fecha_entrega'      => $fechaEntrega,
            'km_salida'          => $kmSalida,
            'hs_salida'          => $hsSalida,
            'estado'             => 'cerrada',
            'facturable_cliente' => $facturable,
            'estado_cobro'       => $facturable ? 'pendiente' : 'no_aplica',
            'id_usuario_cierre'  => session('id_usuario'),
            'fecha_cierre'       => date('Y-m-d H:i:s'),
        ]);

        $db->table('ot_auditoria')->insert([
            'id_ot' => $ot['id_ot'], 'accion' => 'cierre', 'id_usuario' => session('id_usuario'), 'fecha' => date('Y-m-d H:i:s'),
        ]);

        $db->transComplete();

        return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('success', 'Orden de trabajo cerrada correctamente.');
    }

    public function anular($id)
    {
        $ot = $this->_getOt((int) $id);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'Orden de trabajo no encontrada.');
        if (!$this->_puedeGestionar()) {
            return redirect()->back()->with('error', 'No tenés permisos para esta acción.');
        }
        if ($ot['estado'] === 'anulada') {
            return redirect()->back()->with('error', 'Esta OT ya está anulada.');
        }

        $motivo = trim((string) $this->request->getPost('motivo_anulacion'));
        if ($motivo === '') {
            return redirect()->back()->with('error', 'El motivo de anulación es obligatorio.');
        }

        $db = db_connect();

        // Regla 10: con Salidas ya confirmadas, se exige anularlas antes desde Stock
        // (ese flujo ya revierte inventario e imputaciones — no se duplica acá).
        $hayConfirmadas = $db->table('stock_movimientos')
            ->where('id_orden_trabajo', $ot['id_ot'])->where('tipo', 'salida')->where('estado', 'confirmado')
            ->countAllResults() > 0;
        if ($hayConfirmadas) {
            return redirect()->back()->with('error', 'Esta OT tiene Salidas de stock confirmadas — anulalas primero desde Stock › Salidas.');
        }

        $db->transStart();

        // Regla 10: las Salidas en borrador de la OT quedan anuladas junto con la OT.
        $borradores = $db->table('stock_movimientos')
            ->where('id_orden_trabajo', $ot['id_ot'])->where('tipo', 'salida')->where('estado', 'borrador')
            ->get()->getResultArray();
        foreach ($borradores as $mov) {
            $this->movimientoModel->actualizarEstado((int) $mov['id_movimiento'], 'anulado');
        }

        // Cualquier imputación vigente de esta OT (mano de obra, terceros vía Compras) queda anulada.
        $db->table('imputaciones_costo')->where('id_ot', $ot['id_ot'])->where('estado', 'vigente')->update(['estado' => 'anulada']);

        // Regla 11: si estaba cerrada y era preventiva, devolver a cada servicio su base anterior.
        if ($ot['estado'] === 'cerrada' && !empty($ot['resuelve_servicios'])) {
            foreach ($this->otServicioModel->getDeOt($ot['id_ot']) as $s) {
                if ($s['base_anterior_num'] === null && $s['base_anterior_fecha'] === null) continue;
                $servicioActual = $this->servicioModel->find($s['id_servicio']);
                if (!$servicioActual) continue;

                // Solo se revierte la "base" (el punto de referencia del último service).
                // lectura_actual_num/fecha NO se tocan: siguen siendo la lectura real más
                // reciente conocida del vehículo (la que haya, tomada o no durante esta OT),
                // no el valor viejo de la base — si se pisaran con base_anterior, un vehículo
                // con muchos km reales recorridos quedaría mostrando "vigente" por error.
                $update = [
                    'lectura_base_num'   => $s['base_anterior_num'],
                    'lectura_base_fecha' => $s['base_anterior_fecha'],
                ];
                $update['estado'] = $this->servicioModel->calcularEstado(array_merge($servicioActual, $update));
                $this->servicioModel->update($s['id_servicio'], $update);
            }
        }

        $this->otModel->update($ot['id_ot'], ['estado' => 'anulada', 'motivo_anulacion' => $motivo]);

        $db->table('ot_auditoria')->insert([
            'id_ot' => $ot['id_ot'], 'accion' => 'anulacion', 'motivo' => $motivo,
            'id_usuario' => session('id_usuario'), 'fecha' => date('Y-m-d H:i:s'),
        ]);

        $db->transComplete();

        return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('success', 'Orden de trabajo anulada.');
    }

    public function reabrir($id)
    {
        $ot = $this->_getOt((int) $id);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'Orden de trabajo no encontrada.');
        if (session('rol_activo') !== 'administrador') {
            return redirect()->back()->with('error', 'Solo un administrador puede reabrir una OT.');
        }
        if ($ot['estado'] !== 'cerrada') {
            return redirect()->back()->with('error', 'Solo se puede reabrir una OT cerrada.');
        }

        $motivo = trim((string) $this->request->getPost('motivo_reapertura'));
        if ($motivo === '') {
            return redirect()->back()->with('error', 'El motivo de reapertura es obligatorio.');
        }

        $db = db_connect();
        $db->transStart();

        // Las imputaciones de mano de obra se anulan — se regeneran al volver a cerrar
        // (el mismo id_ot_hora puede volver a imputarse: vigente_flag queda NULL en la anulada).
        $db->table('imputaciones_costo')
            ->where('id_ot', $ot['id_ot'])->where('tipo_costo', 'mano_obra')->where('estado', 'vigente')
            ->update(['estado' => 'anulada']);

        $this->otModel->update($ot['id_ot'], [
            'estado'            => 'en_ejecucion',
            'fecha_entrega'     => null,
            'km_salida'         => null,
            'hs_salida'         => null,
            'id_usuario_cierre' => null,
            'fecha_cierre'      => null,
            'hash_cierre'       => null,
        ]);

        $db->table('ot_auditoria')->insert([
            'id_ot' => $ot['id_ot'], 'accion' => 'reapertura', 'motivo' => $motivo,
            'id_usuario' => session('id_usuario'), 'fecha' => date('Y-m-d H:i:s'),
        ]);

        $db->transComplete();

        return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('success', 'Orden de trabajo reabierta.');
    }

    // -------------------------------------------------------
    // Tareas
    // -------------------------------------------------------

    public function guardarTarea($id)
    {
        $ot = $this->_getOtEditable((int) $id);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'No se puede modificar esta OT.');

        $id_cuenta = (int) session('id_cuenta');
        $idSector  = (int) $this->request->getPost('id_ot_sector');
        $sector    = $this->sectorModel->getUno($idSector, $id_cuenta);
        if (!$sector) {
            return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('error', 'Elegí un sector válido.');
        }

        $descripcion = trim((string) $this->request->getPost('descripcion'));
        if ($descripcion === '') {
            return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('error', 'La descripción de la tarea es obligatoria.');
        }

        $idPersonal = (int) $this->request->getPost('id_personal') ?: null;
        if ($idPersonal) {
            $personal = $this->personalModel->find($idPersonal);
            if (!$personal || (int) $personal['id_cuenta'] !== $id_cuenta || !$personal['es_operario_taller']) {
                return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('error', 'El operario elegido no es válido.');
            }
        }

        $panos = null;
        if (!empty($sector['usa_panos'])) {
            $panosPost = trim((string) $this->request->getPost('panos'));
            $panos = $panosPost !== '' ? (float) $panosPost : null;
        }

        $this->otTareaModel->insert([
            'id_ot'        => $ot['id_ot'],
            'id_ot_sector' => $idSector,
            'descripcion'  => $descripcion,
            'id_personal'  => $idPersonal,
            'panos'        => $panos,
            'realizada'    => 0,
        ]);

        return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('success', 'Tarea agregada.');
    }

    public function toggleTarea($idTarea)
    {
        $ot     = $this->_getOtDesdeHijo('ot_tareas', 'id_ot_tarea', (int) $idTarea);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'Tarea no encontrada.');
        if (!$this->_puedeGestionar()) {
            return redirect()->back()->with('error', 'No tenés permisos para esta acción.');
        }

        $tarea = $this->otTareaModel->getUna((int) $idTarea, $ot['id_ot']);
        $this->otTareaModel->update($idTarea, ['realizada' => $tarea['realizada'] ? 0 : 1]);

        return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('success', 'Tarea actualizada.');
    }

    public function eliminarTarea($idTarea)
    {
        $ot = $this->_getOtDesdeHijo('ot_tareas', 'id_ot_tarea', (int) $idTarea);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'Tarea no encontrada.');
        if (!$this->_puedeGestionar() || $ot['estado'] === 'cerrada') {
            return redirect()->back()->with('error', 'No se puede modificar esta OT.');
        }

        $this->otTareaModel->delete($idTarea);
        return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('success', 'Tarea eliminada.');
    }

    // -------------------------------------------------------
    // Horas
    // -------------------------------------------------------

    public function guardarHora($id)
    {
        $ot = $this->_getOtEditable((int) $id);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'No se puede modificar esta OT.');

        $id_cuenta = (int) session('id_cuenta');

        $idPersonal = (int) $this->request->getPost('id_personal');
        $personal   = $this->personalModel->find($idPersonal);
        if (!$personal || (int) $personal['id_cuenta'] !== $id_cuenta || !$personal['es_operario_taller']) {
            return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('error', 'Elegí un operario válido.');
        }

        $idEspecialidad = (int) $this->request->getPost('id_especialidad');
        $especialidad   = $this->especialidadModel->getUna($idEspecialidad, $id_cuenta);
        if (!$especialidad) {
            return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('error', 'Elegí una especialidad válida.');
        }

        $horas = (float) str_replace(',', '.', (string) $this->request->getPost('horas'));
        if ($horas <= 0) {
            return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('error', 'Las horas tienen que ser mayores a 0.');
        }

        $fecha = $this->request->getPost('fecha') ?: date('Y-m-d');

        // El costo_hora se copia de la especialidad en este momento (regla 14):
        // cambios posteriores al valor de la especialidad no alteran horas ya cargadas.
        $this->otHoraModel->insert([
            'id_ot'            => $ot['id_ot'],
            'id_personal'      => $idPersonal,
            'id_especialidad'  => $idEspecialidad,
            'fecha'            => $fecha,
            'horas'            => $horas,
            'costo_hora'       => $especialidad['costo_hora'],
            'id_usuario_carga' => session('id_usuario'),
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('success', 'Horas cargadas.');
    }

    public function eliminarHora($idHora)
    {
        $ot = $this->_getOtDesdeHijo('ot_horas', 'id_ot_hora', (int) $idHora);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'Registro no encontrado.');
        if (!$this->_puedeGestionar() || $ot['estado'] === 'cerrada') {
            return redirect()->back()->with('error', 'No se puede modificar esta OT.');
        }

        $this->otHoraModel->delete($idHora);
        return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('success', 'Registro de horas eliminado.');
    }

    // -------------------------------------------------------
    // Terceros
    // -------------------------------------------------------

    public function guardarTercero($id)
    {
        $ot = $this->_getOtEditable((int) $id);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'No se puede modificar esta OT.');

        $id_cuenta   = (int) session('id_cuenta');
        $idProveedor = (int) $this->request->getPost('id_proveedor');
        $proveedor   = $this->proveedorModel->getUno($idProveedor, $id_cuenta);
        if (!$proveedor) {
            return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('error', 'Elegí un proveedor válido.');
        }

        $descripcion = trim((string) $this->request->getPost('descripcion'));
        if ($descripcion === '') {
            return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('error', 'La descripción es obligatoria.');
        }

        $importeEstimado = trim((string) $this->request->getPost('importe_estimado'));

        $this->otTerceroModel->insert([
            'id_ot'            => $ot['id_ot'],
            'id_proveedor'     => $idProveedor,
            'descripcion'      => $descripcion,
            'importe_estimado' => $importeEstimado !== '' ? (float) str_replace(',', '.', $importeEstimado) : null,
            'nro_comprobante'  => trim((string) $this->request->getPost('nro_comprobante')) ?: null,
        ]);

        return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('success', 'Tercero agregado.');
    }

    public function eliminarTercero($idTercero)
    {
        $ot = $this->_getOtDesdeHijo('ot_terceros', 'id_ot_tercero', (int) $idTercero);
        if (!$ot) return redirect()->to('/ordenes-trabajo')->with('error', 'Registro no encontrado.');
        if (!$this->_puedeGestionar() || $ot['estado'] === 'cerrada') {
            return redirect()->back()->with('error', 'No se puede modificar esta OT.');
        }

        $tercero = $this->otTerceroModel->getUno($idTercero, $ot['id_ot']);
        if ($tercero && $tercero['id_oc_item']) {
            return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('error', 'No se puede eliminar: ya está vinculado a un ítem de Compras.');
        }

        $this->otTerceroModel->delete($idTercero);
        return redirect()->to('/ordenes-trabajo/' . $ot['id_ot'])->with('success', 'Tercero eliminado.');
    }

    // -------------------------------------------------------
    // Privados
    // -------------------------------------------------------

    private function _getOt(int $id): ?array
    {
        return $this->otModel->getUnoConDetalle($id, (int) session('id_cuenta'));
    }

    /**
     * OT propia, en un estado que todavía admite cargar tareas/horas/terceros
     * (regla 8: no se cierra con salidas en borrador, pero eso se chequia en
     * el cierre — acá solo se bloquea sobre una OT ya cerrada o anulada), y
     * con permisos de gestión.
     */
    private function _getOtEditable(int $id): ?array
    {
        $ot = $this->_getOt($id);
        if (!$ot) return null;
        if (!$this->_puedeGestionar()) return null;
        if (in_array($ot['estado'], ['cerrada', 'anulada'], true)) return null;
        return $ot;
    }

    /**
     * Resuelve la OT dueña de un hijo (tarea/hora/tercero) validando cuenta,
     * sin exigir permisos de gestión todavía (lo hace el caller según la
     * acción — leer vs. escribir).
     */
    private function _getOtDesdeHijo(string $tabla, string $pk, int $idHijo): ?array
    {
        $fila = db_connect()->table($tabla)->where($pk, $idHijo)->get()->getRowArray();
        if (!$fila) return null;
        return $this->_getOt((int) $fila['id_ot']);
    }

    /**
     * Regla 7: una lectura nueva menor a la última registrada se rechaza,
     * salvo que el usuario sea administrador y haya cargado un motivo.
     * Devuelve un mensaje de error, o null si está todo OK.
     */
    private function _chequearLectura(array $equipo, string $campoEquipo, ?float $valorNuevo, string $motivo): ?string
    {
        if ($valorNuevo === null) return null;
        $anterior = $equipo[$campoEquipo] ?? null;
        if ($anterior === null || $valorNuevo >= (float) $anterior) return null;

        if (session('rol_activo') !== 'administrador') {
            return 'La lectura no puede ser menor a la última registrada (' . $anterior . '). Pedile a un administrador que la cargue con motivo.';
        }
        if ($motivo === '') {
            return 'La lectura es menor a la última registrada (' . $anterior . '): hace falta un motivo para poder guardarla igual.';
        }
        return null;
    }

    /**
     * Registra la lectura de ingreso en equipo_lecturas y actualiza equipos
     * (regla 5). $unidad: 'km' u 'horas'.
     */
    private function _registrarLectura(int $id_cuenta, int $idEquipo, string $unidad, float $valor, int $idOt, string $motivo): void
    {
        $db = db_connect();
        $db->table('equipo_lecturas')->insert([
            'id_cuenta'  => $id_cuenta,
            'id_equipo'  => $idEquipo,
            'unidad'     => $unidad,
            'valor'      => $valor,
            'fecha'      => date('Y-m-d H:i:s'),
            'origen'     => 'ot',
            'id_origen'  => $idOt,
            'motivo'     => $motivo !== '' ? $motivo : null,
            'id_usuario' => session('id_usuario'),
        ]);

        $campo = $unidad === 'km' ? 'odometro_actual' : 'horometro_actual';
        $this->equipoModel->update($idEquipo, [$campo => $valor, 'fecha_ultima_lectura' => date('Y-m-d H:i:s')]);
    }

    /**
     * Datos comunes del formulario de alta.
     */
    private function _datosFormulario(int $id_cuenta): array
    {
        return [
            'tipos'     => $this->tipoOtModel->getListado($id_cuenta, true),
            'equipos'   => $this->equipoModel->getEquiposActivos($id_cuenta),
            'almacenes' => $this->almacenModel->getListado($id_cuenta, true),
            'centros'   => $this->centroModel->getListado($id_cuenta),
            'contratos' => $this->contratoModel->getConDetalle($id_cuenta),
            'choferes'  => $this->personalModel->getChoferesActivos($id_cuenta),
        ];
    }
}
