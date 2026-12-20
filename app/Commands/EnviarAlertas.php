<?php

namespace App\Commands;

use App\Models\AlertaResponsableModel;
use App\Models\PushSubscriptionModel;
use App\Models\ServicioModel;
use App\Services\EmailService;
use App\Services\WebPushService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class EnviarAlertas extends BaseCommand
{
    protected $group       = 'Acces';
    protected $name        = 'alertas:vencimientos';
    protected $description = 'Manda UN mail por administrador con todas las alertas de vencimientos pendientes (accesorios, certificados, documentaciones y servicios)';

    private const CATEGORIAS = [
        // Vencidos primero (rojo), después por vencer (amarillo) — igual que el dashboard.
        'servicios_vencidos'         => ['label' => 'Servicios Vencidos',          'color' => '#dc2626'],
        'accesorios_vencidos'        => ['label' => 'Accesorios Vencidos',         'color' => '#dc2626'],
        'certificados_vencidos'      => ['label' => 'Certificados Vencidos',       'color' => '#dc2626'],
        'documentaciones_vencidas'   => ['label' => 'Documentaciones Vencidas',    'color' => '#dc2626'],
        'accesorios_control'         => ['label' => 'Próximos Controles',         'color' => '#f59e0b'],
        'contratos_vencidos'         => ['label' => 'Contratos Vencidos',         'color' => '#dc2626'],
        'accesorios_por_vencer'      => ['label' => 'Accesorios por Vencer',       'color' => '#f59e0b'],
        'certificados_por_vencer'    => ['label' => 'Certificados por Vencer',     'color' => '#f59e0b'],
        'documentaciones_por_vencer' => ['label' => 'Documentaciones por Vencer',  'color' => '#f59e0b'],
        'servicios_alerta'           => ['label' => 'Servicios por Vencer',        'color' => '#f59e0b'],
        'contratos_por_vencer'       => ['label' => 'Contratos por Vencer',       'color' => '#f59e0b'],
    ];

    /** @var array<string, array{nombre:string, items:array<string, array<int, array<string,string>>>, flags:array<int, array<string,mixed>>}> */
    private array $porAdmin = [];

    /**
     * Cache de destinatarios de documentaciones por "id_cuenta|titular_tipo",
     * para no repetir la consulta por cada fila de documentación.
     *
     * @var array<string, array<int, array<string,mixed>>>
     */
    private array $destinatariosDocCache = [];

    /**
     * Log de la última corrida, expuesto vía static porque capturar la salida
     * de CLI::write() con ob_start()/command() no es confiable en todos los
     * hostings (según el SAPI, php://output no siempre respeta el buffer de
     * salida activo). Superadmin::probarAlertas() lee esto directamente.
     *
     * @var string[]
     */
    public static array $ultimoLog = [];

    private function log(string $mensaje, ?string $color = null): void
    {
        self::$ultimoLog[] = $mensaje;
        CLI::write($mensaje, $color);
    }

    public function run(array $params) // phpcs:ignore
    {
        self::$ultimoLog = [];
        $this->porAdmin  = [];
        $this->destinatariosDocCache = [];

        $db    = db_connect();
        $en15  = date('Y-m-d', strtotime('+15 days'));
        $hoy   = date('Y-m-d');

        // Filtro opcional --cuenta=ID para probar contra una sola cuenta sin
        // impactar al resto (0 = todas, comportamiento normal de producción).
        $idCuenta = (int) (CLI::getOption('cuenta') ?? 0);

        $this->log("Armando alertas. Ventana: hoy a $en15" . ($idCuenta ? " | Filtrado a cuenta #$idCuenta" : ''), 'yellow');

        $this->recolectarAccesoriosControl($db, $hoy, $en15, $idCuenta);
        $this->recolectarAccesoriosVencimiento($db, $hoy, $en15, $idCuenta);
        $this->recolectarCertificados($db, $hoy, $en15, $idCuenta);
        $this->recolectarDocumentaciones($db, $hoy, $en15, $idCuenta);
        $this->recolectarServicios($db, $hoy, $idCuenta);
        $this->recolectarContratos($db, $hoy, $idCuenta);

        $this->enviarDigests($db);

        $this->log("Proceso finalizado.", 'yellow');
    }

    // ── Recolección por categoría ────────────────────────────────────────────

    private function recolectarAccesoriosControl($db, string $hoy, string $en15, int $idCuenta): void
    {
        $q = $db->table('componentes c')
            ->select('c.id_componente, c.descripcion, c.fecha_proximo_control,
                      e.codigo as eq_codigo, e.dominio,
                      u.id_usuario, u.email, u.nombre, u.apellido,
                      ct.nombre_cuenta')
            ->join('equipos e',           'e.id_equipo  = c.id_equipo',   'left')
            ->join('cuentas ct',          'ct.id_cuenta = c.id_cuenta',   'left')
            ->join('cuenta_usuarios cu',  'cu.id_cuenta = c.id_cuenta')
            ->join('usuarios u',          'u.id_usuario = cu.id_usuario')
            ->where('c.id_proveedor IS NOT NULL')
            ->where('cu.rol', 'administrador')
            ->where('DATE(c.fecha_proximo_control) >=', $hoy)
            ->where('DATE(c.fecha_proximo_control) <=', $en15)
            ->where('u.email IS NOT NULL');
        $this->noAvisadoHoy($q, 'c.email_control_enviado', $hoy);
        if ($idCuenta) {
            $q->where('c.id_cuenta', $idCuenta);
        }
        $rows = $q->get()->getResultArray();
        $this->log("Próximos controles encontrados: " . \count($rows));

        foreach ($rows as $r) {
            $this->agregar(
                'accesorios_control',
                $r,
                $this->vehiculo($r),
                $r['descripcion'] ?? 'Accesorio',
                $r['nombre_cuenta'] ?? '—',
                $this->fechaLabel($r['fecha_proximo_control'], false),
                ['tabla' => 'componentes', 'pk' => 'id_componente', 'id' => $r['id_componente'], 'campo' => 'email_control_enviado', 'valor' => $hoy]
            );
        }
    }

    private function recolectarAccesoriosVencimiento($db, string $hoy, string $en15, int $idCuenta): void
    {
        $base = static function () use ($db, $idCuenta) {
            $q = $db->table('componentes c')
                ->select('c.id_componente, c.descripcion, c.fecha_vencimiento,
                          e.codigo as eq_codigo, e.dominio,
                          u.id_usuario, u.email, u.nombre, u.apellido,
                          ct.nombre_cuenta')
                ->join('equipos e',           'e.id_equipo  = c.id_equipo',   'left')
                ->join('cuentas ct',          'ct.id_cuenta = c.id_cuenta',   'left')
                ->join('cuenta_usuarios cu',  'cu.id_cuenta = c.id_cuenta')
                ->join('usuarios u',          'u.id_usuario = cu.id_usuario')
                ->where('c.id_proveedor IS NOT NULL')
                ->where('cu.rol', 'administrador')
                ->where('u.email IS NOT NULL');
            if ($idCuenta) {
                $q->where('c.id_cuenta', $idCuenta);
            }
            return $q;
        };

        $porVencer = $this->noAvisadoHoy($base(), 'c.email_venc_alerta_enviado', $hoy)
            ->where('DATE(c.fecha_vencimiento) >=', $hoy)
            ->where('DATE(c.fecha_vencimiento) <=', $en15)
            ->get()->getResultArray();
        $this->log("Accesorios por vencer encontrados: " . \count($porVencer));

        foreach ($porVencer as $r) {
            $this->agregar(
                'accesorios_por_vencer',
                $r,
                $this->vehiculo($r),
                $r['descripcion'] ?? 'Accesorio',
                $r['nombre_cuenta'] ?? '—',
                $this->fechaLabel($r['fecha_vencimiento'], false),
                ['tabla' => 'componentes', 'pk' => 'id_componente', 'id' => $r['id_componente'], 'campo' => 'email_venc_alerta_enviado', 'valor' => $hoy]
            );
        }

        $vencidos = $this->noAvisadoHoy($base(), 'c.email_venc_vencido_enviado', $hoy)
            ->where('DATE(c.fecha_vencimiento) <', $hoy)
            ->get()->getResultArray();
        $this->log("Accesorios vencidos encontrados: " . \count($vencidos));

        foreach ($vencidos as $r) {
            $this->agregar(
                'accesorios_vencidos',
                $r,
                $this->vehiculo($r),
                $r['descripcion'] ?? 'Accesorio',
                $r['nombre_cuenta'] ?? '—',
                $this->fechaLabel($r['fecha_vencimiento'], true),
                ['tabla' => 'componentes', 'pk' => 'id_componente', 'id' => $r['id_componente'], 'campo' => 'email_venc_vencido_enviado', 'valor' => $hoy]
            );
        }
    }

    private function recolectarCertificados($db, string $hoy, string $en15, int $idCuenta): void
    {
        $base = static function () use ($db, $idCuenta) {
            $q = $db->table('certificados cert')
                ->select('cert.id_certificado, cert.numero_certificado, cert.entidad_certificadora, cert.fecha_vencimiento,
                          e.codigo as eq_codigo, e.dominio,
                          u.id_usuario, u.email, u.nombre, u.apellido,
                          ct.nombre_cuenta')
                ->join('componentes c',      'c.id_componente = cert.id_componente')
                ->join('equipos e',          'e.id_equipo     = c.id_equipo',  'left')
                ->join('cuentas ct',         'ct.id_cuenta    = c.id_cuenta',  'left')
                ->join('cuenta_usuarios cu', 'cu.id_cuenta    = c.id_cuenta')
                ->join('usuarios u',         'u.id_usuario    = cu.id_usuario')
                ->where('cu.rol', 'administrador')
                ->where('u.email IS NOT NULL');
            if ($idCuenta) {
                $q->where('c.id_cuenta', $idCuenta);
            }
            return $q;
        };

        $porVencer = $this->noAvisadoHoy($base(), 'cert.email_alerta_enviado', $hoy)
            ->where('DATE(cert.fecha_vencimiento) >=', $hoy)
            ->where('DATE(cert.fecha_vencimiento) <=', $en15)
            ->get()->getResultArray();
        $this->log("Certificados por vencer encontrados: " . \count($porVencer));

        foreach ($porVencer as $r) {
            $this->agregar(
                'certificados_por_vencer',
                $r,
                $this->vehiculo($r),
                $this->descCertificado($r),
                $r['nombre_cuenta'] ?? '—',
                $this->fechaLabel($r['fecha_vencimiento'], false),
                ['tabla' => 'certificados', 'pk' => 'id_certificado', 'id' => $r['id_certificado'], 'campo' => 'email_alerta_enviado', 'valor' => $hoy]
            );
        }

        $vencidos = $this->noAvisadoHoy($base(), 'cert.email_vencido_enviado', $hoy)
            ->where('DATE(cert.fecha_vencimiento) <', $hoy)
            ->get()->getResultArray();
        $this->log("Certificados vencidos encontrados: " . \count($vencidos));

        foreach ($vencidos as $r) {
            $this->agregar(
                'certificados_vencidos',
                $r,
                $this->vehiculo($r),
                $this->descCertificado($r),
                $r['nombre_cuenta'] ?? '—',
                $this->fechaLabel($r['fecha_vencimiento'], true),
                ['tabla' => 'certificados', 'pk' => 'id_certificado', 'id' => $r['id_certificado'], 'campo' => 'email_vencido_enviado', 'valor' => $hoy]
            );
        }
    }

    /**
     * Cubre los 3 titulares (vehículo, personal, empresa — regla 1 del
     * documento funcional de Gestión documental). El destinatario ya no es
     * fijo "administradores": se rutea por responsable según titular_tipo,
     * con fallback a administradores si no hay ninguno configurado (reglas
     * 13 y 14).
     */
    private function recolectarDocumentaciones($db, string $hoy, string $en15, int $idCuenta): void
    {
        $base = static function () use ($db, $idCuenta) {
            $q = $db->table('documentaciones d')
                ->select("d.iddocumentacion, d.descripcion, d.fecha_vencimiento, d.id_cuenta, d.titular_tipo,
                          t.descripcion as tipo_descripcion,
                          e.codigo as eq_codigo, e.dominio,
                          p.apellido as personal_apellido, p.nombre as personal_nombre,
                          emp.razon_social as empresa_razon_social,
                          ct.nombre_cuenta")
                ->join('tipo_documentaciones t', 't.idtipodocumentacion = d.idtipodocumentacion', 'left')
                ->join('equipos e',    'e.id_equipo = d.id_equipo', 'left')
                ->join('personal p',   'p.id_personal = d.id_personal', 'left')
                ->join('empresas emp', 'emp.id_empresa = d.id_empresa', 'left')
                ->join('cuentas ct',   'ct.id_cuenta = d.id_cuenta', 'left')
                ->where('d.estado !=', 'deshabilitado')
                ->where('d.es_actual', 1);
            if ($idCuenta) {
                $q->where('d.id_cuenta', $idCuenta);
            }
            return $q;
        };

        // A diferencia de las demás categorías, la ventana de "por vencer" no es
        // $en15 fija: cada tipo de documentación define su propio dias_preaviso
        // (tipo_documentaciones.dias_preaviso), igual que en DocumentacionModel::recalcularEstados().
        $porVencer = $this->noAvisadoHoy($base(), 'd.email_alerta_enviado', $hoy)
            ->where('DATE(d.fecha_vencimiento) >=', $hoy)
            ->where('DATE(d.fecha_vencimiento) <= DATE_ADD(CURDATE(), INTERVAL t.dias_preaviso DAY)', null, false)
            ->get()->getResultArray();
        $this->log("Documentaciones por vencer encontradas: " . \count($porVencer));

        foreach ($porVencer as $r) {
            $this->agregarDocumentacion($r, $hoy, 'documentaciones_por_vencer', 'email_alerta_enviado', false);
        }

        $vencidas = $this->noAvisadoHoy($base(), 'd.email_vencido_enviado', $hoy)
            ->where('DATE(d.fecha_vencimiento) <', $hoy)
            ->get()->getResultArray();
        $this->log("Documentaciones vencidas encontradas: " . \count($vencidas));

        foreach ($vencidas as $r) {
            $this->agregarDocumentacion($r, $hoy, 'documentaciones_vencidas', 'email_vencido_enviado', true);
        }
    }

    private function agregarDocumentacion(array $r, string $hoy, string $categoria, string $campoFlag, bool $vencido): void
    {
        $titularTipo = $r['titular_tipo'] ?? 'vehiculo';
        $titular = match ($titularTipo) {
            'personal' => trim(($r['personal_apellido'] ?? '') . ', ' . ($r['personal_nombre'] ?? '')) ?: '—',
            'empresa'  => $r['empresa_razon_social'] ?? '—',
            default    => $this->vehiculo($r),
        };

        foreach ($this->destinatariosDocumentacion((int) $r['id_cuenta'], $titularTipo) as $dest) {
            $this->agregar(
                $categoria,
                array_merge($r, $dest),
                $titular,
                $r['tipo_descripcion'] ?? $r['descripcion'] ?? 'Documentación',
                $r['nombre_cuenta'] ?? '—',
                $this->fechaLabel($r['fecha_vencimiento'], $vencido),
                ['tabla' => 'documentaciones', 'pk' => 'iddocumentacion', 'id' => $r['iddocumentacion'], 'campo' => $campoFlag, 'valor' => $hoy]
            );
        }
    }

    /**
     * Usuarios a notificar por documentaciones de un titular_tipo en una
     * cuenta: los responsables configurados en alerta_responsables, o —
     * si no hay ninguno— los administradores de la cuenta (regla 14).
     */
    private function destinatariosDocumentacion(int $idCuenta, string $titularTipo): array
    {
        $clave = $idCuenta . '|' . $titularTipo;
        if (isset($this->destinatariosDocCache[$clave])) {
            return $this->destinatariosDocCache[$clave];
        }

        $db  = db_connect();
        $ids = (new AlertaResponsableModel())->getUsuariosResponsables($idCuenta, $titularTipo);

        if (!empty($ids)) {
            $filas = $db->table('usuarios')
                ->select('id_usuario, email, nombre, apellido')
                ->whereIn('id_usuario', $ids)
                ->where('email IS NOT NULL')
                ->get()->getResultArray();
        } else {
            $filas = $db->table('cuenta_usuarios cu')
                ->select('u.id_usuario, u.email, u.nombre, u.apellido')
                ->join('usuarios u', 'u.id_usuario = cu.id_usuario')
                ->where('cu.id_cuenta', $idCuenta)
                ->where('cu.rol', 'administrador')
                ->where('u.email IS NOT NULL')
                ->get()->getResultArray();
        }

        return $this->destinatariosDocCache[$clave] = $filas;
    }

    /**
     * A diferencia de las demás categorías, la ventana de "por vencer" de un
     * contrato no es fija: cada contrato define sus propios dias_aviso
     * (regla 11 del documento funcional de Contratos y Servicios).
     */
    private function recolectarContratos($db, string $hoy, int $idCuenta): void
    {
        $base = static function () use ($db, $idCuenta) {
            $q = $db->table('contratos co')
                ->select('co.id_contrato, co.denominacion, co.fecha_hasta, co.dias_aviso,
                          cl.razon_social,
                          u.id_usuario, u.email, u.nombre, u.apellido,
                          ct.nombre_cuenta')
                ->join('clientes cl',         'cl.id = co.id_cliente')
                ->join('cuentas ct',          'ct.id_cuenta = cl.cuenta_id',  'left')
                ->join('cuenta_usuarios cu',  'cu.id_cuenta = cl.cuenta_id')
                ->join('usuarios u',          'u.id_usuario = cu.id_usuario')
                ->where('cu.rol', 'administrador')
                ->where('u.email IS NOT NULL');
            if ($idCuenta) {
                $q->where('cl.cuenta_id', $idCuenta);
            }
            return $q;
        };

        $porVencer = $this->noAvisadoHoy($base(), 'co.email_alerta_enviado', $hoy)
            ->where('DATE(co.fecha_hasta) >=', $hoy)
            ->where('DATE(co.fecha_hasta) <= DATE_ADD(CURDATE(), INTERVAL co.dias_aviso DAY)', null, false)
            ->get()->getResultArray();
        $this->log("Contratos por vencer encontrados: " . \count($porVencer));

        foreach ($porVencer as $r) {
            $this->agregar(
                'contratos_por_vencer',
                $r,
                $r['razon_social'] ?? '—',
                $r['denominacion'] ?? 'Contrato',
                $r['nombre_cuenta'] ?? '—',
                $this->fechaLabel($r['fecha_hasta'], false),
                ['tabla' => 'contratos', 'pk' => 'id_contrato', 'id' => $r['id_contrato'], 'campo' => 'email_alerta_enviado', 'valor' => $hoy]
            );
        }

        $vencidos = $this->noAvisadoHoy($base(), 'co.email_vencido_enviado', $hoy)
            ->where('DATE(co.fecha_hasta) <', $hoy)
            ->get()->getResultArray();
        $this->log("Contratos vencidos encontrados: " . \count($vencidos));

        foreach ($vencidos as $r) {
            $this->agregar(
                'contratos_vencidos',
                $r,
                $r['razon_social'] ?? '—',
                $r['denominacion'] ?? 'Contrato',
                $r['nombre_cuenta'] ?? '—',
                $this->fechaLabel($r['fecha_hasta'], true),
                ['tabla' => 'contratos', 'pk' => 'id_contrato', 'id' => $r['id_contrato'], 'campo' => 'email_vencido_enviado', 'valor' => $hoy]
            );
        }
    }

    private function recolectarServicios($db, string $hoy, int $idCuenta): void
    {
        $servicioModel = new ServicioModel();

        $servicios = $servicioModel->getServiciosParaAlertar($idCuenta);
        $this->log("Servicios a evaluar: " . count($servicios), 'yellow');

        foreach ($servicios as $s) {
            $estado = $servicioModel->calcularEstado($s);
            if ($estado === 'vigente' || empty($s['email'])) {
                continue;
            }

            if ($estado === 'vencido') {
                $ultimoEnvio = $s['email_vencido_enviado'];
                if ($ultimoEnvio && $ultimoEnvio >= $hoy) {
                    continue;
                }

                $proximo     = $servicioModel->calcularProximo($s);
                $proxDisplay = $this->formatearProximo($s, $proximo);

                $this->agregar(
                    'servicios_vencidos',
                    $s,
                    $this->vehiculo($s),
                    $s['descripcion'] ?? 'Servicio',
                    $s['nombre_cuenta'] ?? '—',
                    "Vencido · próximo: {$proxDisplay}",
                    ['tabla' => 'servicios', 'pk' => 'id_servicio', 'id' => $s['id_servicio'], 'campo' => 'email_vencido_enviado', 'valor' => $hoy]
                );
            } elseif ($estado === 'alerta') {
                $ultimoEnvio = $s['email_alerta_enviado'];
                if ($ultimoEnvio && $ultimoEnvio >= $hoy) {
                    continue;
                }

                $proximo     = $servicioModel->calcularProximo($s);
                $restante    = $servicioModel->calcularRestante($s);
                $proxDisplay = $this->formatearProximo($s, $proximo);
                $restDisplay = $this->formatearRestante($restante);

                $this->agregar(
                    'servicios_alerta',
                    $s,
                    $this->vehiculo($s),
                    $s['descripcion'] ?? 'Servicio',
                    $s['nombre_cuenta'] ?? '—',
                    "{$proxDisplay} ({$restDisplay})",
                    ['tabla' => 'servicios', 'pk' => 'id_servicio', 'id' => $s['id_servicio'], 'campo' => 'email_alerta_enviado', 'valor' => $hoy]
                );
            }
        }
    }

    /**
     * Agrega la condición "no avisado todavía hoy" a una query: columna NULL
     * (nunca se avisó) o con fecha anterior a hoy (se avisó otro día, ya toca
     * de nuevo). Esto hace que cada alerta pendiente se repita una vez por día
     * como máximo, en vez de una sola vez para siempre.
     */
    private function noAvisadoHoy($query, string $campo, string $hoy)
    {
        return $query->groupStart()
            ->where("{$campo} IS NULL")
            ->orWhere("{$campo} <", $hoy)
            ->groupEnd();
    }

    // ── Acumulación por administrador ────────────────────────────────────────

    private function agregar(string $categoria, array $row, string $vehiculo, string $descripcion, string $cuenta, string $fechaLabel, array $flag): void
    {
        $email = $row['email'];

        if (!isset($this->porAdmin[$email])) {
            $this->porAdmin[$email] = [
                'id_usuario' => (int) ($row['id_usuario'] ?? 0),
                'nombre'     => trim(($row['nombre'] ?? '') . ' ' . ($row['apellido'] ?? '')),
                'items'      => [],
                'flags'      => [],
            ];
        }

        $this->porAdmin[$email]['items'][$categoria][] = [
            'vehiculo'    => $vehiculo,
            'descripcion' => $descripcion,
            'cuenta'      => $cuenta,
            'fecha'       => $fechaLabel,
        ];
        $this->porAdmin[$email]['flags'][] = $flag;
    }

    private function vehiculo(array $r): string
    {
        return trim(($r['eq_codigo'] ?? '') . (!empty($r['dominio']) ? ' · ' . $r['dominio'] : '')) ?: '—';
    }

    private function descCertificado(array $r): string
    {
        $numero  = $r['numero_certificado'] ?? '—';
        $entidad = $r['entidad_certificadora'] ?? null;
        return $entidad ? "{$numero} · {$entidad}" : $numero;
    }

    private function fechaLabel(?string $fecha, bool $vencido): string
    {
        if (empty($fecha)) {
            return '—';
        }
        $fechaFmt = date('d/m/Y', strtotime($fecha));
        if ($vencido) {
            return "Venció el {$fechaFmt}";
        }
        $dias = (int) (new \DateTime('today'))->diff(new \DateTime($fecha))->days;
        $rel  = $dias === 0 ? 'hoy' : ($dias === 1 ? 'mañana' : "en {$dias} días");
        return "{$fechaFmt} ({$rel})";
    }

    private function formatearProximo(array $s, string $proximo): string
    {
        if ($proximo === '—') return '—';
        if ($s['tipo'] === 'fecha') {
            return date('d/m/Y', strtotime($proximo));
        }
        $unidad = $s['tipo'] === 'kilometros' ? ' km' : ' hs';
        return number_format((float)$proximo, 0, ',', '.') . $unidad;
    }

    private function formatearRestante(array $restante): string
    {
        if ($restante['valor'] === null) return '—';
        $val = $restante['valor'];
        $uni = $restante['unidad'];
        if ($val < 0) return abs($val) . ' ' . $uni . ' pasados';
        return $val . ' ' . $uni . ' restantes';
    }

    // ── Envío final: un mail por administrador ───────────────────────────────

    private function enviarDigests($db): void
    {
        if (empty($this->porAdmin)) {
            $this->log("No hay alertas pendientes para nadie.", 'green');
            return;
        }

        foreach ($this->porAdmin as $email => $datos) {
            $totalItems = array_sum(array_map('count', $datos['items']));

            $tieneVencidos = false;
            foreach (self::CATEGORIAS as $cat => $meta) {
                if (!empty($datos['items'][$cat]) && $meta['color'] === '#dc2626') {
                    $tieneVencidos = true;
                    break;
                }
            }

            $plural  = $totalItems === 1 ? 'alerta' : 'alertas';
            $asunto  = ($tieneVencidos ? '🔴 ' : '⚠️ ') . "Tenés {$totalItems} {$plural} pendiente" . ($totalItems === 1 ? '' : 's') . " en Acces";
            $html    = $this->templateDigest($datos, $tieneVencidos);

            $ok = EmailService::send($email, $asunto, $html);

            if ($ok) {
                foreach ($datos['flags'] as $f) {
                    $db->table($f['tabla'])->where($f['pk'], $f['id'])->update([$f['campo'] => $f['valor']]);
                }
            }

            $this->enviarPush($datos, $asunto);

            $this->log(($ok ? "  ✓ " : "  ✗ Error → ") . "Digest ({$totalItems} items) → {$email}", $ok ? 'green' : 'red');
        }
    }

    private function enviarPush(array $datos, string $asunto): void
    {
        $idUsuario = $datos['id_usuario'] ?? 0;
        if (!$idUsuario) {
            $this->log("    ↳ Push: no se pudo identificar el id_usuario del administrador.", 'yellow');
            return;
        }

        $subs = (new PushSubscriptionModel())->getPorUsuario($idUsuario);
        if (empty($subs)) {
            $this->log("    ↳ Push: usuario #{$idUsuario} no tiene dispositivos suscriptos.", 'yellow');
            return;
        }

        $resumen = [];
        foreach (self::CATEGORIAS as $cat => $meta) {
            if (!empty($datos['items'][$cat])) {
                $resumen[] = $meta['label'] . ' (' . count($datos['items'][$cat]) . ')';
            }
        }

        $payload = [
            'title' => $asunto,
            'body'  => implode(' · ', $resumen),
            'url'   => '/',
        ];

        $enviados = 0;
        foreach ($subs as $sub) {
            if (WebPushService::send($sub, $payload)) {
                $enviados++;
            }
        }
        $this->log("    ↳ Push enviado a {$enviados}/" . count($subs) . " dispositivo(s)", $enviados ? 'green' : 'yellow');
    }

    // ── Template del digest ──────────────────────────────────────────────────

    private function templateDigest(array $datos, bool $tieneVencidos): string
    {
        $nombre = $datos['nombre'] ?: 'administrador/a';
        $color  = $tieneVencidos ? '#dc2626' : '#f59e0b';
        $titulo = $tieneVencidos ? '🔴 Tenés alertas vencidas' : '⚠️ Tenés alertas próximas a vencer';

        $secciones = '';
        foreach (self::CATEGORIAS as $cat => $meta) {
            if (empty($datos['items'][$cat])) {
                continue;
            }

            $filas = '';
            foreach ($datos['items'][$cat] as $it) {
                $filas .= "
                <tr>
                    <td style='padding:10px 12px;border-bottom:1px solid #f1f5f9;font-size:13px;color:#1e293b'>
                        <div style='font-weight:600'>{$it['vehiculo']}</div>
                        <div style='color:#64748b;font-size:12px;margin-top:2px'>{$it['descripcion']} · {$it['cuenta']}</div>
                    </td>
                    <td style='padding:10px 12px;border-bottom:1px solid #f1f5f9;font-size:12px;text-align:right;white-space:nowrap;color:{$meta['color']};font-weight:600'>{$it['fecha']}</td>
                </tr>";
            }

            $cantidad = count($datos['items'][$cat]);
            $secciones .= "
            <div style='margin-bottom:22px'>
                <div style='font-size:12px;font-weight:700;color:{$meta['color']};text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid {$meta['color']};padding-bottom:6px;margin-bottom:2px'>
                    {$meta['label']} ({$cantidad})
                </div>
                <table width='100%' cellpadding='0' cellspacing='0' style='border-collapse:collapse'>{$filas}</table>
            </div>";
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f0f2f5;font-family:'Segoe UI',Arial,sans-serif">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f0f2f5;padding:30px 0">
  <tr><td align="center">
    <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08)">

      <!-- Header -->
      <tr>
        <td style="background:{$color};padding:24px 32px;text-align:center">
          <div style="font-size:22px;font-weight:700;color:#fff">{$titulo}</div>
          <div style="font-size:13px;color:rgba(255,255,255,0.85);margin-top:4px">Acces · Gestión de Vehículos</div>
        </td>
      </tr>

      <!-- Body -->
      <tr>
        <td style="padding:28px 32px">
          <p style="margin:0 0 20px 0;font-size:15px;color:#1e293b">Hola {$nombre},</p>
          {$secciones}
          <p style="margin:8px 0 0 0;font-size:13px;color:#64748b;line-height:1.5">Entrá a la app para ver el detalle completo y gestionar cada renovación.</p>
        </td>
      </tr>

      <!-- Footer -->
      <tr>
        <td style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:16px 32px;text-align:center">
          <div style="font-size:12px;color:#94a3b8">Este mensaje fue generado automáticamente por <strong>Acces · Gestión de Vehículos</strong></div>
          <div style="font-size:11px;color:#cbd5e1;margin-top:4px">www.acces.com.ar</div>
          <div style="font-size:11px;color:#e2e8f0;margin-top:8px;padding-top:8px;border-top:1px solid #e2e8f0">
            ⚠️ Por favor no responda este email. Esta casilla no es monitoreada.
          </div>
        </td>
      </tr>

    </table>
  </td></tr>
</table>
</body>
</html>
HTML;
    }
}
