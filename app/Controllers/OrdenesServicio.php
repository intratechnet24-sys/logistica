<?php

namespace App\Controllers;

use App\Libraries\RosterCalculo;
use App\Models\OrdenServicioModel;
use App\Models\OrdenServicioArchivoModel;
use App\Models\ContratoModel;
use App\Models\TipoOrdenServicioModel;
use App\Models\PersonalModel;
use App\Models\EquipoModel;
use App\Models\ClienteModel;
use App\Models\RosterModel;

class OrdenesServicio extends BaseController
{
    protected OrdenServicioModel $ordenModel;
    protected OrdenServicioArchivoModel $archivoModel;
    protected ContratoModel $contratoModel;
    protected TipoOrdenServicioModel $tipoModel;
    protected PersonalModel $personalModel;
    protected EquipoModel $equipoModel;
    protected ClienteModel $clienteModel;

    const MAX_ARCHIVO_MB = 10;
    // FCPATH (como Documentaciones/Certificados), no WRITEPATH: ver nota igual
    // en Contratos.php — "writable/uploads/" nuevo dio 500 en producción.
    const UPLOAD_PATH     = FCPATH . 'uploads/ordenes_servicio/';
    const MIMES_ALLOWED   = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    const EXT_ALLOWED     = ['jpg', 'jpeg', 'png', 'pdf'];

    // Transiciones de estado permitidas (reglas 12 y 13 del documento funcional)
    const TRANSICIONES = [
        'pendiente'    => ['en_ejecucion', 'anulada'],
        'en_ejecucion' => ['pendiente', 'finalizada', 'anulada'],
        'finalizada'   => [],
        'anulada'      => [],
    ];

    public function __construct()
    {
        $this->ordenModel    = new OrdenServicioModel();
        $this->archivoModel  = new OrdenServicioArchivoModel();
        $this->contratoModel = new ContratoModel();
        $this->tipoModel     = new TipoOrdenServicioModel();
        $this->personalModel = new PersonalModel();
        $this->equipoModel   = new EquipoModel();
        $this->clienteModel  = new ClienteModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');

        $filtros = [
            'id_cliente'  => $this->request->getGet('cliente'),
            'id_contrato' => $this->request->getGet('contrato'),
            'id_tipo'     => $this->request->getGet('tipo'),
            'id_chofer'   => $this->request->getGet('chofer'),
            'estado'      => $this->request->getGet('estado'),
        ];

        $ordenes     = $this->ordenModel->getDeCuenta($id_cuenta, array_filter($filtros));
        $conteosDocs = $this->archivoModel->getConteosPorOrdenes();

        return view('ordenes_servicio/index', [
            'titulo'   => 'Órdenes de Servicio',
            'ordenes'  => $ordenes,
            'conteos'  => $this->ordenModel->getConteosPorEstado($id_cuenta),
            'conteosDocs' => $conteosDocs,
            'clientes' => $this->clienteModel->getListado($id_cuenta),
            'tipos'    => $this->tipoModel->getListado($id_cuenta),
            'choferes' => $this->personalModel->getChoferesActivos($id_cuenta),
        ]);
    }

    public function nuevo($id_contrato = null)
    {
        $id_cuenta = (int) session('id_cuenta');
        $contrato  = null;

        if ($id_contrato) {
            $contrato = $this->_getContrato((int) $id_contrato);
            if (!$contrato) {
                return redirect()->to('/contratos')->with('error', 'Contrato no encontrado.');
            }
        }

        return view('ordenes_servicio/form', array_merge($this->_datosFormulario($id_cuenta), [
            'titulo' => 'Nueva Orden de Servicio',
            'orden'  => null,
            'contrato_preseleccionado' => $contrato,
        ]));
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');

        if (!$this->validate($this->_reglas())) {
            return view('ordenes_servicio/form', array_merge($this->_datosFormulario($id_cuenta), [
                'titulo'     => 'Nueva Orden de Servicio',
                'orden'      => null,
                'contrato_preseleccionado' => null,
                'validation' => $this->validator,
            ]));
        }

        $contrato = $this->_getContrato((int) $this->request->getPost('id_contrato'));
        if (!$contrato) {
            return redirect()->back()->withInput()->with('error', 'Contrato no encontrado.');
        }

        $chequeo = $this->_validarDatos($id_cuenta, $contrato);
        if ($chequeo !== true) {
            return redirect()->back()->withInput()->with('error', $chequeo);
        }

        $id = $this->ordenModel->insert([
            'id_contrato'            => $contrato['id_contrato'],
            'id_tipo_orden_servicio' => $this->request->getPost('id_tipo_orden_servicio'),
            'observaciones'          => $this->request->getPost('observaciones'),
            'fecha_inicio_prevista'  => $this->request->getPost('fecha_inicio_prevista'),
            'fecha_fin_prevista'     => $this->request->getPost('fecha_fin_prevista'),
            'id_chofer'              => $this->request->getPost('id_chofer'),
            'id_equipo'              => $this->request->getPost('id_equipo'),
            'nro_plan_viaje'         => $this->request->getPost('nro_plan_viaje'),
            'nro_plan_viaje_subida'  => $this->request->getPost('nro_plan_viaje'),
            'nro_factura'            => $this->request->getPost('nro_factura'),
            'estado'                 => 'pendiente',
        ]);

        return redirect()->to('/ordenes-servicio/editar/' . $id)->with('success', 'Orden de servicio creada correctamente.');
    }

    public function editar($id)
    {
        $orden = $this->_getOrden((int) $id);
        if (!$orden) return redirect()->to('/ordenes-servicio')->with('error', 'Orden de servicio no encontrada.');

        $id_cuenta = (int) session('id_cuenta');
        return view('ordenes_servicio/form', array_merge($this->_datosFormulario($id_cuenta, (int) $orden['id_tipo_orden_servicio']), [
            'titulo'   => 'Orden de Servicio — ' . $orden['tipo_denominacion'],
            'orden'    => $orden,
            'contrato_preseleccionado' => null,
            'archivos' => $this->archivoModel->getPorOrden((int) $id),
        ]));
    }

    public function actualizar($id)
    {
        $orden = $this->_getOrden((int) $id);
        if (!$orden) return redirect()->to('/ordenes-servicio')->with('error', 'Orden de servicio no encontrada.');

        if (in_array($orden['estado'], ['finalizada', 'anulada'], true)) {
            return redirect()->to('/ordenes-servicio/editar/' . $id)->with('error', 'No se puede editar una orden finalizada o anulada.');
        }

        $id_cuenta = (int) session('id_cuenta');

        if (!$this->validate($this->_reglas())) {
            return view('ordenes_servicio/form', array_merge($this->_datosFormulario($id_cuenta, (int) $orden['id_tipo_orden_servicio']), [
                'titulo'     => 'Editar Orden de Servicio',
                'orden'      => $orden,
                'contrato_preseleccionado' => null,
                'archivos'   => $this->archivoModel->getPorOrden((int) $id),
                'validation' => $this->validator,
            ]));
        }

        $contrato = $this->_getContrato((int) $orden['id_contrato']);
        $chequeo  = $this->_validarDatos($id_cuenta, $contrato);
        if ($chequeo !== true) {
            return redirect()->back()->withInput()->with('error', $chequeo);
        }

        $this->ordenModel->update($id, [
            'id_tipo_orden_servicio' => $this->request->getPost('id_tipo_orden_servicio'),
            'observaciones'          => $this->request->getPost('observaciones'),
            'fecha_inicio_prevista'  => $this->request->getPost('fecha_inicio_prevista'),
            'fecha_fin_prevista'     => $this->request->getPost('fecha_fin_prevista'),
            'id_chofer'              => $this->request->getPost('id_chofer'),
            'id_equipo'              => $this->request->getPost('id_equipo'),
            'nro_plan_viaje'         => $this->request->getPost('nro_plan_viaje'),
            'nro_plan_viaje_subida'  => $this->request->getPost('nro_plan_viaje'),
            'nro_factura'            => $this->request->getPost('nro_factura'),
        ]);

        return redirect()->to('/ordenes-servicio/editar/' . $id)->with('success', 'Orden de servicio actualizada.');
    }

    public function cambiarEstado($id)
    {
        $orden = $this->_getOrden((int) $id);
        if (!$orden) return redirect()->to('/ordenes-servicio')->with('error', 'Orden de servicio no encontrada.');

        $nuevoEstado = (string) $this->request->getPost('estado');
        $permitidos  = self::TRANSICIONES[$orden['estado']] ?? [];

        if (!in_array($nuevoEstado, $permitidos, true)) {
            return redirect()->back()->with('error', 'Esa orden no se puede pasar a ese estado.');
        }

        $update = ['estado' => $nuevoEstado];

        if ($nuevoEstado === 'finalizada') {
            $fechaFinReal = $this->request->getPost('fecha_fin_real');
            if (!$fechaFinReal) {
                return redirect()->back()->with('error', 'Para finalizar hace falta la fecha de fin real.');
            }
            if ($fechaFinReal < $orden['fecha_inicio_prevista']) {
                return redirect()->back()->with('error', 'La fecha de fin real no puede ser anterior a la fecha de inicio prevista.');
            }

            $nroBajada = trim((string) $this->request->getPost('nro_plan_viaje_bajada'));
            if (!$nroBajada) {
                return redirect()->back()->with('error', 'Para finalizar hace falta el N° de plan de viaje de bajada.');
            }

            $tieneArchivoBajada = db_connect()->table('ordenes_servicio_archivos')
                ->where('id_orden_servicio', $id)
                ->where('etapa', 'bajada')
                ->countAllResults() > 0;
            if (!$tieneArchivoBajada) {
                return redirect()->back()->with('error', 'Para finalizar hace falta subir al menos un archivo de la etapa "bajada".');
            }

            $update['fecha_fin_real'] = $fechaFinReal;
            $update['nro_plan_viaje_bajada'] = $nroBajada;
        }

        if ($nuevoEstado === 'anulada') {
            $motivo = trim((string) $this->request->getPost('motivo_anulacion'));
            if (!$motivo) {
                return redirect()->back()->with('error', 'Para anular hace falta el motivo.');
            }
            $update['motivo_anulacion'] = $motivo;
        }

        $this->ordenModel->update($id, $update);

        $mensajes = [
            'en_ejecucion' => 'Orden pasada a En ejecución.',
            'pendiente'    => 'Orden vuelta a Pendiente.',
            'finalizada'   => 'Orden finalizada.',
            'anulada'      => 'Orden anulada.',
        ];
        return redirect()->back()->with('success', $mensajes[$nuevoEstado] ?? 'Estado actualizado.');
    }

    // -------------------------------------------------------
    // Archivos del plan de viaje
    // -------------------------------------------------------

    public function subirArchivo($id)
    {
        $orden = $this->_getOrden((int) $id);
        if (!$orden) return redirect()->to('/ordenes-servicio')->with('error', 'Orden de servicio no encontrada.');

        $archivo = $this->request->getFile('archivo');
        if (!$archivo || !$archivo->isValid()) {
            return redirect()->to('ordenes-servicio/editar/' . $id)->with('error', 'Archivo inválido.');
        }

        $mime = $archivo->getClientMimeType();
        $ext  = strtolower($archivo->getClientExtension());

        if (!in_array($mime, self::MIMES_ALLOWED) || !in_array($ext, self::EXT_ALLOWED)) {
            return redirect()->to('ordenes-servicio/editar/' . $id)->with('error', 'Solo se permiten archivos JPG, PNG o PDF.');
        }

        if ($archivo->getSize() > self::MAX_ARCHIVO_MB * 1024 * 1024) {
            return redirect()->to('ordenes-servicio/editar/' . $id)->with('error', 'El archivo supera el límite de ' . self::MAX_ARCHIVO_MB . ' MB.');
        }

        if (!is_dir(self::UPLOAD_PATH) && !mkdir(self::UPLOAD_PATH, 0755, true) && !is_dir(self::UPLOAD_PATH)) {
            log_message('error', '[OrdenesServicio] No se pudo crear la carpeta de uploads: ' . self::UPLOAD_PATH);
            return redirect()->to('ordenes-servicio/editar/' . $id)->with('error', 'No se pudo guardar el archivo (carpeta de destino). Avisale al soporte técnico.');
        }

        $nombreArchivo = 'os_' . $id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destino       = rtrim(self::UPLOAD_PATH, '/') . '/' . $nombreArchivo;
        $movido        = false;

        try {
            $archivo->move(self::UPLOAD_PATH, $nombreArchivo);
            $movido = true;
        } catch (\Throwable $e) {
            log_message('error', '[OrdenesServicio] move() falló: ' . $e->getMessage());
        }

        if (!$movido) {
            // En este hosting move_uploaded_file() puede fallar sin motivo reportado.
            // copy() no depende del registro interno de "archivo subido por HTTP" de PHP.
            $origen = $archivo->getTempName();
            if (is_uploaded_file($origen) && @copy($origen, $destino)) {
                @unlink($origen);
                $movido = true;
            } else {
                log_message('error', sprintf(
                    '[OrdenesServicio] copy() de respaldo también falló. origen=%s existe=%d es_subido=%d destino=%s carpeta_escribible=%d',
                    $origen,
                    file_exists($origen) ? 1 : 0,
                    is_uploaded_file($origen) ? 1 : 0,
                    $destino,
                    is_writable(self::UPLOAD_PATH) ? 1 : 0
                ));
            }
        }

        if (!$movido) {
            return redirect()->to('ordenes-servicio/editar/' . $id)->with('error', 'No se pudo guardar el archivo. Avisale al soporte técnico.');
        }

        $etapa = $this->request->getPost('etapa');
        $this->archivoModel->insert([
            'id_orden_servicio' => $id,
            'nombre_original'   => $archivo->getClientName(),
            'nombre_archivo'    => $nombreArchivo,
            'tipo_mime'         => $mime,
            'tamanio'           => $archivo->getSize(),
            'etapa'             => in_array($etapa, ['subida', 'bajada'], true) ? $etapa : null,
        ]);

        return redirect()->to('ordenes-servicio/editar/' . $id)->with('success', 'Archivo subido correctamente.');
    }

    public function eliminarArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/ordenes-servicio')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (file_exists($ruta)) unlink($ruta);

        $this->archivoModel->delete($idarchivo);
        return redirect()->to('ordenes-servicio/editar/' . $archivo['id_orden_servicio'])->with('success', 'Archivo eliminado.');
    }

    public function verArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/ordenes-servicio')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (!file_exists($ruta)) {
            return redirect()->to('ordenes-servicio/editar/' . $archivo['id_orden_servicio'])->with('error', 'Archivo no encontrado en el servidor.');
        }

        return $this->response
            ->setHeader('Content-Type', $archivo['tipo_mime'])
            ->setHeader('Content-Disposition', 'inline; filename="' . $archivo['nombre_original'] . '"')
            ->setBody(file_get_contents($ruta));
    }

    // -------------------------------------------------------

    private function _reglas(): array
    {
        return [
            'id_contrato'            => 'required|integer',
            'id_tipo_orden_servicio' => 'required|integer',
            'fecha_inicio_prevista'  => 'required|valid_date[Y-m-d]',
            'fecha_fin_prevista'     => 'required|valid_date[Y-m-d]',
            'id_chofer'              => 'required|integer',
            'id_equipo'              => 'required|integer',
        ];
    }

    /**
     * Valida reglas de negocio que no son de formato: fechas, vigencia del
     * contrato (regla 5), pertenencia de chofer/equipo a la cuenta.
     * Devuelve true si todo OK, o un mensaje de error si falla algo.
     */
    private function _validarDatos(int $id_cuenta, array $contrato)
    {
        $inicio = $this->request->getPost('fecha_inicio_prevista');
        $fin    = $this->request->getPost('fecha_fin_prevista');

        if ($fin < $inicio) {
            return 'La fecha de fin prevista no puede ser anterior a la de inicio.';
        }

        if ($inicio < $contrato['fecha_desde'] || $fin > $contrato['fecha_hasta']) {
            return 'Las fechas de la orden de servicio tienen que estar dentro de la vigencia del contrato ('
                . date('d/m/Y', strtotime($contrato['fecha_desde'])) . ' a ' . date('d/m/Y', strtotime($contrato['fecha_hasta'])) . ').';
        }

        $idChofer = (int) $this->request->getPost('id_chofer');
        $chofer   = $this->personalModel->find($idChofer);
        if (!$chofer || (int) $chofer['id_cuenta'] !== $id_cuenta || !$chofer['es_chofer'] || !$chofer['activo']) {
            return 'El chofer elegido no es válido.';
        }

        $idEquipo = (int) $this->request->getPost('id_equipo');
        $equipo   = $this->equipoModel->find($idEquipo);
        if (!$equipo || (int) $equipo['id_cuenta'] !== $id_cuenta) {
            return 'El vehículo elegido no es válido.';
        }

        $idTipo = (int) $this->request->getPost('id_tipo_orden_servicio');
        $tipo   = $this->tipoModel->find($idTipo);
        if (!$tipo || (int) $tipo['id_cuenta'] !== $id_cuenta) {
            return 'El tipo de orden de servicio elegido no es válido.';
        }

        return true;
    }

    /**
     * Avisos no bloqueantes de disponibilidad (reglas 4 y 5 del documento
     * de Novedades/Disponibilidad): chofer en descanso por roster o con una
     * novedad que afecta disponibilidad, o vehículo con otra guía
     * superpuesta. Se recalcula por AJAX porque depende de las fechas que
     * el usuario va completando en el mismo formulario.
     */
    public function chequearDisponibilidad()
    {
        $id_cuenta = (int) session('id_cuenta');
        $idChofer  = (int) $this->request->getGet('id_chofer');
        $idEquipo  = (int) $this->request->getGet('id_equipo');
        $desde     = (string) $this->request->getGet('fecha_inicio_prevista');
        $hasta     = (string) ($this->request->getGet('fecha_fin_prevista') ?: $desde);
        $idOrdenExcluir = (int) ($this->request->getGet('id_orden_servicio') ?: 0) ?: null;

        $respuesta = ['avisoChofer' => false, 'avisoEquipo' => false];

        if ($idChofer && $desde) {
            $persona = $this->personalModel->find($idChofer);
            if ($persona && (int) $persona['id_cuenta'] === $id_cuenta) {
                $cruzadas = db_connect()->table('novedades n')
                    ->join('tipos_novedad tn', 'tn.id_tipo_novedad = n.id_tipo_novedad')
                    ->where('n.id_personal', $idChofer)
                    ->where('tn.afecta_disponibilidad', 1)
                    ->where('n.fecha_desde <=', $hasta)
                    ->where('n.fecha_hasta >=', $desde)
                    ->countAllResults();

                $enDescanso = false;
                if (!empty($persona['id_roster'])) {
                    $roster = (new RosterModel())->find($persona['id_roster']);
                    if ($roster) {
                        $cursor = new \DateTime($desde);
                        $fin    = new \DateTime($hasta);
                        while ($cursor <= $fin) {
                            if (RosterCalculo::resolverDia($roster, $cursor->format('Y-m-d')) === 'DE') {
                                $enDescanso = true;
                                break;
                            }
                            $cursor->modify('+1 day');
                        }
                    }
                }

                $respuesta['avisoChofer'] = $cruzadas > 0 || $enDescanso;
            }
        }

        if ($idEquipo && $desde) {
            $equipo = $this->equipoModel->find($idEquipo);
            if ($equipo && (int) $equipo['id_cuenta'] === $id_cuenta) {
                $respuesta['avisoEquipo'] = $this->ordenModel->hayGuiaCruzando($idEquipo, $desde, $hasta, $idOrdenExcluir);
            }
        }

        return $this->response->setJSON($respuesta);
    }

    /**
     * Datos comunes del formulario: contratos, tipos activos, choferes,
     * equipos (con flag de alerta de documentación — regla 8).
     *
     * $idTipoActual: si se está editando una orden cuyo tipo fue desactivado
     * después de creada, hay que seguir ofreciéndolo en el combo (si no, el
     * combo lo pierde y queda en "-- Seleccionar --", arriesgando perder el
     * dato al guardar). Se lo marca "(inactivo)" para que quede claro.
     */
    private function _datosFormulario(int $id_cuenta, ?int $idTipoActual = null): array
    {
        $equipos = $this->equipoModel->getEquiposActivos($id_cuenta);

        $equiposConAlerta = [];
        if ($equipos) {
            $idsEquipos = array_column($equipos, 'id_equipo');
            $rows = db_connect()->table('documentaciones')
                ->select('id_equipo')
                ->whereIn('id_equipo', $idsEquipos)
                ->whereIn('estado', ['vencido', 'por_vencer'])
                ->get()->getResultArray();
            $equiposConAlerta = array_unique(array_column($rows, 'id_equipo'));
        }

        foreach ($equipos as &$eq) {
            $eq['alerta_documentacion'] = in_array($eq['id_equipo'], $equiposConAlerta);
        }
        unset($eq);

        // Aviso no bloqueante (regla 11): chofer con documentación personal
        // vencida o por vencer, igual que el aviso ya existente para vehículos.
        $choferes = $this->personalModel->getChoferesActivos($id_cuenta);

        $choferesConAlerta = [];
        if ($choferes) {
            $idsChoferes = array_column($choferes, 'id_personal');
            $rows = db_connect()->table('documentaciones')
                ->select('id_personal')
                ->whereIn('id_personal', $idsChoferes)
                ->whereIn('estado', ['vencido', 'por_vencer'])
                ->where('es_actual', 1)
                ->get()->getResultArray();
            $choferesConAlerta = array_unique(array_column($rows, 'id_personal'));
        }

        foreach ($choferes as &$ch) {
            $ch['alerta_documentacion'] = in_array($ch['id_personal'], $choferesConAlerta);
        }
        unset($ch);

        $tipos = $this->tipoModel->getListado($id_cuenta, true);
        if ($idTipoActual && !in_array($idTipoActual, array_column($tipos, 'id_tipo_orden_servicio'))) {
            $tipoInactivo = $this->tipoModel->find($idTipoActual);
            if ($tipoInactivo && (int) $tipoInactivo['id_cuenta'] === $id_cuenta) {
                $tipoInactivo['denominacion'] .= ' (inactivo)';
                $tipos[] = $tipoInactivo;
            }
        }

        return [
            'contratos' => $this->contratoModel->getConDetalle($id_cuenta),
            'tipos'     => $tipos,
            'choferes'  => $choferes,
            'equipos'   => $equipos,
        ];
    }

    private function _getContrato(int $id): ?array
    {
        $contrato = $this->contratoModel->getUnoConDetalle($id);
        if (!$contrato || (int) $contrato['cuenta_id'] !== (int) session('id_cuenta')) return null;
        return $contrato;
    }

    private function _getOrden(int $id): ?array
    {
        $orden = $this->ordenModel->getUnoConDetalle($id);
        if (!$orden || (int) $orden['cuenta_id'] !== (int) session('id_cuenta')) return null;
        return $orden;
    }

    private function _getArchivo(int $idarchivo): ?array
    {
        $archivo = $this->archivoModel->getConDetalle($idarchivo);
        if (!$archivo || (int) $archivo['cuenta_id'] !== (int) session('id_cuenta')) return null;
        return $archivo;
    }
}
