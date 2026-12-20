<?php

namespace App\Controllers;

use App\Libraries\GrillaNovedades;
use App\Models\NovedadModel;
use App\Models\OrdenServicioModel;
use App\Models\PersonalModel;
use App\Models\RosterModel;
use App\Models\TipoNovedadModel;

class Novedades extends BaseController
{
    const MAX_ARCHIVO_MB = 10;
    const UPLOAD_PATH     = FCPATH . 'uploads/novedades/';
    const MIMES_ALLOWED   = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    const EXT_ALLOWED     = ['jpg', 'jpeg', 'png', 'pdf'];

    protected NovedadModel $novedadModel;
    protected PersonalModel $personalModel;
    protected TipoNovedadModel $tipoModel;
    protected RosterModel $rosterModel;
    protected OrdenServicioModel $osModel;

    public function __construct()
    {
        $this->novedadModel  = new NovedadModel();
        $this->personalModel = new PersonalModel();
        $this->tipoModel     = new TipoNovedadModel();
        $this->rosterModel   = new RosterModel();
        $this->osModel       = new OrdenServicioModel();
    }

    private function _esAdmin(): bool
    {
        return session('rol_activo') === 'administrador';
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        $filtros = [
            'id_personal' => $this->request->getGet('persona'),
            'desde'       => $this->request->getGet('desde'),
            'hasta'       => $this->request->getGet('hasta'),
        ];

        return view('novedades/index', [
            'titulo'    => 'Novedades',
            'novedades' => $this->novedadModel->getListado($id_cuenta, array_filter($filtros)),
            'personal'  => $this->personalModel->getListado($id_cuenta),
            'esAdmin'   => $this->_esAdmin(),
        ]);
    }

    public function nuevo()
    {
        if (!$this->_esAdmin()) {
            return redirect()->to('/novedades')->with('error', 'Solo un administrador puede cargar novedades.');
        }

        $id_cuenta = (int) session('id_cuenta');

        // Precarga desde un click en una casilla de la grilla (id_personal + fecha).
        $idPersonalPrecarga = (int) ($this->request->getGet('id_personal') ?? 0);
        $fechaPrecarga      = $this->request->getGet('fecha');
        $novedadPrecargada  = null;
        if ($idPersonalPrecarga && $fechaPrecarga) {
            $persona = $this->personalModel->find($idPersonalPrecarga);
            if ($persona && (int) $persona['id_cuenta'] === $id_cuenta) {
                $novedadPrecargada = [
                    'id_personal' => $idPersonalPrecarga,
                    'fecha_desde' => $fechaPrecarga,
                    'fecha_hasta' => $fechaPrecarga,
                ];
            }
        }

        return view('novedades/form', [
            'titulo'   => 'Nueva Novedad',
            'novedad'  => $novedadPrecargada,
            'personal' => $this->personalModel->getListado($id_cuenta),
            'tipos'    => $this->tipoModel->getParaCargaManual($id_cuenta),
        ]);
    }

    /**
     * Grilla de novedades + Resumen de días + Para liquidación (sección 7
     * del documento). No tiene restricción de admin para ver — mismo
     * criterio de acceso que Personal/Órdenes de Servicio.
     */
    public function grilla()
    {
        $id_cuenta = (int) session('id_cuenta');

        $vista       = $this->request->getGet('vista') ?: 'semana';
        $desdeParam  = $this->request->getGet('desde');
        $hastaParam  = $this->request->getGet('hasta');
        [$desde, $hasta] = $this->_resolverPeriodo($vista, $desdeParam, $hastaParam);

        $filtros = array_filter([
            'roster' => $this->request->getGet('roster'),
            'cct'    => $this->request->getGet('cct'),
            'cargo'  => $this->request->getGet('cargo'),
        ]);

        $grilla  = GrillaNovedades::calcular($id_cuenta, $desde, $hasta, $filtros);
        $resumen = $this->_armarResumen($id_cuenta, $grilla);

        $cierre = $this->request->getGet('cierre') ?: date('Y-m-t');
        [$liqDesde, $liqHasta] = $this->_rangoLiquidacion($cierre);
        $liquidacion = $this->_armarLiquidacion($id_cuenta, $liqDesde, $liqHasta);

        [$anteriorDesde, $anteriorHasta]  = $this->_moverPeriodo($vista, $desde, $hasta, -1);
        [$siguienteDesde, $siguienteHasta] = $this->_moverPeriodo($vista, $desde, $hasta, 1);

        $dias = (strtotime($hasta) - strtotime($desde)) / 86400 + 1;

        return view('novedades/grilla', [
            'titulo'          => 'Grilla de Novedades',
            'vista'           => $vista,
            'desde'           => $desde,
            'hasta'           => $hasta,
            'anteriorDesde'   => $anteriorDesde,
            'anteriorHasta'   => $anteriorHasta,
            'siguienteDesde'  => $siguienteDesde,
            'siguienteHasta'  => $siguienteHasta,
            'grilla'          => $grilla,
            'resumen'         => $resumen,
            'cierre'          => $cierre,
            'liqDesde'        => $liqDesde,
            'liqHasta'        => $liqHasta,
            'liquidacion'     => $liquidacion,
            'tipos'           => $this->tipoModel->getListado($id_cuenta, true),
            'rosters'         => $this->rosterModel->getListado($id_cuenta, true),
            'filtros'         => $filtros,
            'soloColor'       => $dias > 45,
            'esAdmin'         => $this->_esAdmin(),
        ]);
    }

    private function _resolverPeriodo(string $vista, ?string $desdeParam, ?string $hastaParam): array
    {
        $hoy = $desdeParam ? new \DateTime($desdeParam) : new \DateTime();

        switch ($vista) {
            case 'mes':
                $inicio = new \DateTime($hoy->format('Y-m-01'));
                $fin    = (clone $inicio)->modify('last day of this month');
                return [$inicio->format('Y-m-d'), $fin->format('Y-m-d')];

            case 'trimestre':
                $mesInicioTrimestre = intdiv((int) $hoy->format('n') - 1, 3) * 3 + 1;
                $inicio = new \DateTime($hoy->format('Y') . '-' . str_pad((string) $mesInicioTrimestre, 2, '0', STR_PAD_LEFT) . '-01');
                $fin    = (clone $inicio)->modify('+2 months')->modify('last day of this month');
                return [$inicio->format('Y-m-d'), $fin->format('Y-m-d')];

            case 'rango':
                return [$desdeParam ?: $hoy->format('Y-m-d'), $hastaParam ?: $hoy->format('Y-m-d')];

            case 'semana':
            default:
                $inicio = (clone $hoy)->modify('monday this week');
                $fin    = (clone $inicio)->modify('+6 days');
                return [$inicio->format('Y-m-d'), $fin->format('Y-m-d')];
        }
    }

    private function _moverPeriodo(string $vista, string $desde, string $hasta, int $direccion): array
    {
        $dIni = new \DateTime($desde);
        $dFin = new \DateTime($hasta);

        switch ($vista) {
            case 'mes':
                $dIni->modify(($direccion > 0 ? '+1' : '-1') . ' month');
                $dIni = new \DateTime($dIni->format('Y-m-01'));
                $dFin = (clone $dIni)->modify('last day of this month');
                break;
            case 'trimestre':
                $meses = 3 * $direccion;
                $dIni->modify(($meses >= 0 ? '+' : '') . $meses . ' months');
                $dFin = (clone $dIni)->modify('+2 months')->modify('last day of this month');
                break;
            case 'rango':
                $largo = (int) (($dFin->getTimestamp() - $dIni->getTimestamp()) / 86400) + 1;
                $dIni->modify(($direccion * $largo) . ' days');
                $dFin->modify(($direccion * $largo) . ' days');
                break;
            case 'semana':
            default:
                $dIni->modify(($direccion * 7) . ' days');
                $dFin->modify(($direccion * 7) . ' days');
                break;
        }

        return [$dIni->format('Y-m-d'), $dFin->format('Y-m-d')];
    }

    /**
     * Cuenta de días por tipo (código) y persona, a partir de la misma
     * matriz ya calculada por GrillaNovedades — sin query nueva.
     */
    private function _armarResumen(int $id_cuenta, array $grilla): array
    {
        $filas = [];
        foreach ($grilla['personas'] as $p) {
            $idPersonal = (int) $p['id_personal'];
            $conteos = [];
            $total   = 0;
            foreach ($grilla['dias'] as $fecha) {
                $celda = $grilla['celdas'][$idPersonal][$fecha] ?? null;
                if (!$celda) {
                    continue;
                }
                $conteos[$celda['codigo']] = ($conteos[$celda['codigo']] ?? 0) + 1;
                $total++;
            }
            $filas[] = ['persona' => $p, 'conteos' => $conteos, 'total' => $total];
        }
        return $filas;
    }

    private function _rangoLiquidacion(string $cierre): array
    {
        $fin    = new \DateTime($cierre);
        $inicio = (clone $fin)->modify('-1 month')->modify('+1 day');
        return [$inicio->format('Y-m-d'), $fin->format('Y-m-d')];
    }

    /**
     * Regla 11: solo tipos informa_liquidacion=1. Observación tal cual, o
     * el texto automático cuando está vacía.
     */
    private function _armarLiquidacion(int $id_cuenta, string $desde, string $hasta): array
    {
        $novedades = $this->novedadModel->getCruzadasEnCuenta($id_cuenta, $desde, $hasta);
        $novedades = array_values(array_filter($novedades, fn ($n) => (int) $n['informa_liquidacion'] === 1));

        $idsPersonal = array_unique(array_column($novedades, 'id_personal'));
        $personas = [];
        foreach ($idsPersonal as $idP) {
            $p = $this->personalModel->find($idP);
            if ($p) {
                $personas[$idP] = $p;
            }
        }

        $porPersona = [];
        foreach ($novedades as $n) {
            $idP = (int) $n['id_personal'];
            if (!isset($personas[$idP])) {
                continue;
            }
            $texto = trim((string) $n['observaciones']) !== ''
                ? $n['observaciones']
                : $n['tipo_descripcion'] . ' del ' . date('d/m/y', strtotime($n['fecha_desde'])) . ' al ' . date('d/m/y', strtotime($n['fecha_hasta'])) . ' inclusive.';
            $porPersona[$idP]['persona'] = $personas[$idP];
            $porPersona[$idP]['items'][] = $texto;
        }

        return array_values($porPersona);
    }

    public function guardar()
    {
        if (!$this->_esAdmin()) {
            return redirect()->to('/novedades')->with('error', 'Solo un administrador puede cargar novedades.');
        }

        $id_cuenta = (int) session('id_cuenta');
        [$datos, $error] = $this->_datosDelPost($id_cuenta);
        if ($error) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $this->novedadModel->insert($datos);
        $idNovedad = $this->novedadModel->getInsertID();

        $this->_avisarSiCruzaGuia((int) $datos['id_personal'], $datos['fecha_desde'], $datos['fecha_hasta']);

        return redirect()->to('/novedades/ver/' . $idNovedad)->with('success', 'Novedad cargada correctamente.');
    }

    /**
     * Regla 3: aviso no bloqueante si la novedad recién cargada/editada se
     * cruza con una guía (OS) del mismo chofer.
     */
    private function _avisarSiCruzaGuia(int $id_personal, string $desde, string $hasta): void
    {
        if ($this->osModel->hayGuiaChoferCruzando($id_personal, $desde, $hasta)) {
            session()->setFlashdata('warning', 'Atención: esta persona tiene una guía (orden de servicio) en fechas que se cruzan con la novedad cargada.');
        }
    }

    public function ver($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $novedad = $this->novedadModel->getConDetalle((int) $id, $id_cuenta);
        if (!$novedad) return redirect()->to('/novedades')->with('error', 'Novedad no encontrada.');

        return view('novedades/ver', [
            'titulo'  => 'Novedad',
            'novedad' => $novedad,
            'archivos'=> db_connect()->table('novedad_archivos')->where('id_novedad', $id)->orderBy('idarchivo', 'ASC')->get()->getResultArray(),
            'esAdmin' => $this->_esAdmin(),
        ]);
    }

    public function editar($id)
    {
        if (!$this->_esAdmin()) {
            return redirect()->to('/novedades')->with('error', 'Solo un administrador puede editar novedades.');
        }

        $id_cuenta = (int) session('id_cuenta');
        $novedad = $this->novedadModel->getUno((int) $id, $id_cuenta);
        if (!$novedad) return redirect()->to('/novedades')->with('error', 'Novedad no encontrada.');

        return view('novedades/form', [
            'titulo'   => 'Editar Novedad',
            'novedad'  => $novedad,
            'personal' => $this->personalModel->getListado($id_cuenta),
            'tipos'    => $this->tipoModel->getParaCargaManual($id_cuenta),
        ]);
    }

    public function actualizar($id)
    {
        if (!$this->_esAdmin()) {
            return redirect()->to('/novedades')->with('error', 'Solo un administrador puede editar novedades.');
        }

        $id_cuenta = (int) session('id_cuenta');
        $novedad = $this->novedadModel->getUno((int) $id, $id_cuenta);
        if (!$novedad) return redirect()->to('/novedades')->with('error', 'Novedad no encontrada.');

        [$datos, $error] = $this->_datosDelPost($id_cuenta, (int) $id);
        if ($error) {
            return redirect()->back()->withInput()->with('error', $error);
        }
        unset($datos['id_cuenta'], $datos['id_usuario_carga']);

        $this->novedadModel->update($id, $datos);

        $this->_avisarSiCruzaGuia((int) $datos['id_personal'], $datos['fecha_desde'], $datos['fecha_hasta']);

        return redirect()->to('/novedades/ver/' . $id)->with('success', 'Novedad actualizada correctamente.');
    }

    public function eliminar($id)
    {
        if (!$this->_esAdmin()) {
            return redirect()->to('/novedades')->with('error', 'Solo un administrador puede eliminar novedades.');
        }

        $novedad = $this->novedadModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$novedad) return redirect()->to('/novedades')->with('error', 'Novedad no encontrada.');

        foreach (db_connect()->table('novedad_archivos')->where('id_novedad', $id)->get()->getResultArray() as $a) {
            $ruta = self::UPLOAD_PATH . $a['nombre_archivo'];
            if (file_exists($ruta)) unlink($ruta);
        }

        $this->novedadModel->delete($id);
        return redirect()->to('/novedades')->with('success', 'Novedad eliminada.');
    }

    private function _datosDelPost(int $id_cuenta, ?int $idExcluir = null): array
    {
        $idPersonal = (int) $this->request->getPost('id_personal');
        $persona = $this->personalModel->find($idPersonal);
        if (!$persona || (int) $persona['id_cuenta'] !== $id_cuenta) {
            return [[], 'Elegí una persona válida.'];
        }

        // Regla 10: el tipo elegido tiene que estar entre los de carga manual
        // de esta cuenta — nunca uno de uso roster/guia, ni bypaseando el combo.
        $idTipo = (int) $this->request->getPost('id_tipo_novedad');
        $tiposValidos = array_map('intval', array_column($this->tipoModel->getParaCargaManual($id_cuenta), 'id_tipo_novedad'));
        if (!in_array($idTipo, $tiposValidos, true)) {
            return [[], 'Elegí un tipo de novedad válido.'];
        }

        $desde = (string) $this->request->getPost('fecha_desde');
        $hasta = (string) $this->request->getPost('fecha_hasta');
        if (!$desde || !$hasta || $hasta < $desde) {
            return [[], 'La fecha hasta tiene que ser igual o posterior a la fecha desde.'];
        }

        // Regla 9: dos novedades del mismo tipo y persona no se superponen.
        if ($this->novedadModel->haySuperposicion($idPersonal, $idTipo, $desde, $hasta, $idExcluir)) {
            return [[], 'Ya existe una novedad del mismo tipo para esta persona en fechas superpuestas.'];
        }

        return [[
            'id_cuenta'         => $id_cuenta,
            'id_personal'       => $idPersonal,
            'id_tipo_novedad'   => $idTipo,
            'fecha_desde'       => $desde,
            'fecha_hasta'       => $hasta,
            'observaciones'     => $this->request->getPost('observaciones'),
            'id_usuario_carga'  => session('id_usuario'),
        ], null];
    }

    // -------------------------------------------------------
    // Archivos adjuntos (mismo patrón que OrdenesServicio::subirArchivo())
    // -------------------------------------------------------

    public function subirArchivo($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $novedad = $this->novedadModel->getUno((int) $id, $id_cuenta);
        if (!$novedad) return redirect()->to('/novedades')->with('error', 'Novedad no encontrada.');

        $archivo = $this->request->getFile('archivo');
        if (!$archivo || !$archivo->isValid()) {
            return redirect()->to('/novedades/ver/' . $id)->with('error', 'Archivo inválido.');
        }

        $mime = $archivo->getClientMimeType();
        $ext  = strtolower($archivo->getClientExtension());
        if (!in_array($mime, self::MIMES_ALLOWED, true) || !in_array($ext, self::EXT_ALLOWED, true)) {
            return redirect()->to('/novedades/ver/' . $id)->with('error', 'Solo se permiten archivos JPG, PNG o PDF.');
        }
        if ($archivo->getSize() > self::MAX_ARCHIVO_MB * 1024 * 1024) {
            return redirect()->to('/novedades/ver/' . $id)->with('error', 'El archivo supera el límite de ' . self::MAX_ARCHIVO_MB . ' MB.');
        }

        if (!is_dir(self::UPLOAD_PATH) && !mkdir(self::UPLOAD_PATH, 0755, true) && !is_dir(self::UPLOAD_PATH)) {
            log_message('error', '[Novedades] No se pudo crear la carpeta de uploads: ' . self::UPLOAD_PATH);
            return redirect()->to('/novedades/ver/' . $id)->with('error', 'No se pudo guardar el archivo. Avisale al soporte técnico.');
        }

        $nombreArchivo = 'nov_' . $id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destino       = rtrim(self::UPLOAD_PATH, '/') . '/' . $nombreArchivo;
        $movido        = false;

        try {
            $archivo->move(self::UPLOAD_PATH, $nombreArchivo);
            $movido = true;
        } catch (\Throwable $e) {
            log_message('error', '[Novedades] move() falló: ' . $e->getMessage());
        }

        if (!$movido) {
            $origen = $archivo->getTempName();
            if (is_uploaded_file($origen) && @copy($origen, $destino)) {
                @unlink($origen);
                $movido = true;
            }
        }

        if (!$movido) {
            return redirect()->to('/novedades/ver/' . $id)->with('error', 'No se pudo guardar el archivo. Avisale al soporte técnico.');
        }

        db_connect()->table('novedad_archivos')->insert([
            'id_novedad'       => $id,
            'nombre_original'  => $archivo->getClientName(),
            'nombre_archivo'   => $nombreArchivo,
            'tipo_mime'        => $mime,
            'tamanio'          => $archivo->getSize(),
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/novedades/ver/' . $id)->with('success', 'Archivo subido correctamente.');
    }

    public function eliminarArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/novedades')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (file_exists($ruta)) unlink($ruta);

        db_connect()->table('novedad_archivos')->where('idarchivo', $idarchivo)->delete();
        return redirect()->to('/novedades/ver/' . $archivo['id_novedad'])->with('success', 'Archivo eliminado.');
    }

    public function verArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/novedades')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (!file_exists($ruta)) {
            return redirect()->to('/novedades/ver/' . $archivo['id_novedad'])->with('error', 'Archivo no encontrado en el servidor.');
        }

        return $this->response
            ->setHeader('Content-Type', $archivo['tipo_mime'])
            ->setHeader('Content-Disposition', 'inline; filename="' . $archivo['nombre_original'] . '"')
            ->setBody(file_get_contents($ruta));
    }

    private function _getArchivo(int $idarchivo): ?array
    {
        $archivo = db_connect()->table('novedad_archivos a')
            ->select('a.*, n.id_cuenta')
            ->join('novedades n', 'n.id_novedad = a.id_novedad')
            ->where('a.idarchivo', $idarchivo)
            ->get()->getRowArray();
        if (!$archivo || (int) $archivo['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $archivo;
    }
}
