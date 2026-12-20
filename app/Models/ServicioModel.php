<?php

namespace App\Models;

use CodeIgniter\Model;

class ServicioModel extends Model
{
    protected $table         = 'servicios';
    protected $primaryKey    = 'id_servicio';
    protected $allowedFields = [
        'id_equipo', 'id_cuenta', 'id_proveedor', 'id_tipo_servicio', 'descripcion', 'tipo',
        'lectura_base_num', 'lectura_base_fecha', 'intervalo',
        'lectura_actual_num', 'lectura_actual_fecha',
        'estado', 'email_vencido_enviado', 'email_alerta_enviado',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'fecha_creacion';
    protected $updatedField  = 'updated_at';

    // ── Umbrales de alerta ────────────────────────────────────────────────────
    const UMBRAL_DIAS = 15;   // días restantes para estado alerta (tipo fecha)
    const UMBRAL_KM   = 300;  // km restantes para alerta
    const UMBRAL_HS   = 300;  // horas restantes para alerta

    // ── Consultas ─────────────────────────────────────────────────────────────

    /**
     * Todos los servicios de una cuenta, con datos del equipo y campos calculados.
     */
    public function getServiciosDeCuenta(?int $id_cuenta): array
    {
        $q = db_connect()->table('servicios s')
            ->select("s.*, e.codigo, e.dominio, e.descripcion AS equipo_desc, p.razon_social AS proveedor_nombre,
                      ts.nombre AS categoria_servicio,
                      CASE s.tipo WHEN 'hs' THEN 'horas' WHEN 'km' THEN 'kilometros' ELSE s.tipo END AS tipo")
            ->join('equipos e',        'e.id_equipo = s.id_equipo',              'left')
            ->join('proveedores p',    'p.id_proveedor = s.id_proveedor',        'left')
            ->join('tipo_servicios ts','ts.id_tipo_servicio = s.id_tipo_servicio','left');
        if ($id_cuenta !== null) {
            $q->where('s.id_cuenta', $id_cuenta);
        }
        $rows = $q->orderBy('FIELD(s.estado, "vencido","alerta","vigente")', '', false)
            ->orderBy('s.descripcion', 'ASC')
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['proximo']   = $this->calcularProximo($row);
            $row['restante']  = $this->calcularRestante($row);
            $row['estado']    = $this->calcularEstado($row);
        }
        return $rows;
    }

    /**
     * Todos los servicios de un equipo puntual, con campos calculados.
     */
    public function getServiciosDeEquipo(int $id_equipo, ?int $id_cuenta): array
    {
        $q = db_connect()->table('servicios s')
            ->select("s.*, ts.nombre AS categoria_servicio,
                      CASE s.tipo WHEN 'hs' THEN 'horas' WHEN 'km' THEN 'kilometros' ELSE s.tipo END AS tipo")
            ->join('tipo_servicios ts', 'ts.id_tipo_servicio = s.id_tipo_servicio', 'left')
            ->where('s.id_equipo', $id_equipo);
        if ($id_cuenta !== null) {
            $q->where('s.id_cuenta', $id_cuenta);
        }
        $rows = $q->orderBy('FIELD(s.estado, "vencido","alerta","vigente")', '', false)
            ->orderBy('s.descripcion', 'ASC')
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['proximo']  = $this->calcularProximo($row);
            $row['restante'] = $this->calcularRestante($row);
            $row['estado']   = $this->calcularEstado($row);
        }
        return $rows;
    }

    /**
     * Todos los servicios cargados por un proveedor.
     */
    public function getServiciosDeProveedor(int $id_proveedor): array
    {
        try {
            $rows = db_connect()->table('servicios s')
                ->select("s.*, e.codigo, e.dominio, e.descripcion AS equipo_desc, c.nombre_cuenta,
                          ts.nombre AS categoria_servicio,
                          CASE s.tipo WHEN 'hs' THEN 'horas' WHEN 'km' THEN 'kilometros' ELSE s.tipo END AS tipo")
                ->join('equipos e',         'e.id_equipo = s.id_equipo',               'left')
                ->join('cuentas c',         'c.id_cuenta = s.id_cuenta',               'left')
                ->join('tipo_servicios ts', 'ts.id_tipo_servicio = s.id_tipo_servicio', 'left')
                ->where('s.id_proveedor', $id_proveedor)
                ->orderBy('FIELD(s.estado, "vencido","alerta","vigente")', '', false)
                ->orderBy('s.descripcion', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            return []; // columna id_proveedor no existe aún en producción
        }

        foreach ($rows as &$row) {
            $row['proximo']  = $this->calcularProximo($row);
            $row['restante'] = $this->calcularRestante($row);
            $row['estado']   = $this->calcularEstado($row);
        }
        return $rows;
    }

    /**
     * Servicios de una cuenta filtrados por tipo. Usado por AJAX Cargar Lectura.
     */
    public function getServiciosPorTipo(int $id_cuenta, string $tipo): array
    {
        // Aceptar tanto el valor canónico como alias legacy (hs/km)
        $alias = match($tipo) {
            'kilometros' => 'km',
            'horas'      => 'hs',
            default      => $tipo,
        };

        return db_connect()->table('servicios s')
            ->select('s.*, e.codigo, e.dominio')
            ->join('equipos e', 'e.id_equipo = s.id_equipo', 'left')
            ->where('s.id_cuenta', $id_cuenta)
            ->groupStart()
                ->where('s.tipo', $tipo)
                ->orWhere('s.tipo', $alias)
            ->groupEnd()
            ->orderBy('e.codigo', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Todos los servicios con datos de cuenta/administrador para enviar emails.
     * Devuelve una fila por cada (servicio × administrador de la cuenta), para
     * mandar un mail individual a cada administrador.
     */
    public function getServiciosParaAlertar(int $idCuenta = 0): array
    {
        $q = db_connect()->table('servicios s')
            ->select('s.*, e.codigo, e.dominio, u.id_usuario, u.email, u.nombre, u.apellido, c.nombre_cuenta')
            ->join('equipos e',           'e.id_equipo  = s.id_equipo',   'left')
            ->join('cuentas c',           'c.id_cuenta  = s.id_cuenta',   'left')
            ->join('cuenta_usuarios cu',  'cu.id_cuenta = s.id_cuenta')
            ->join('usuarios u',          'u.id_usuario = cu.id_usuario')
            ->where('cu.rol', 'administrador')
            ->where('u.email IS NOT NULL');
        if ($idCuenta) {
            $q->where('s.id_cuenta', $idCuenta);
        }
        return $q->get()->getResultArray();
    }

    /**
     * Actualiza el kilometraje actual en todos los servicios tipo=kilometros de un
     * equipo (usado por el reporte de km desde el checklist del chofer, y reutilizable
     * para cualquier otra fuente de lectura). No manda mail — lo cubre la corrida
     * diaria de alertas.
     */
    public function actualizarLecturaPorEquipo(int $idEquipo, int $idCuenta, float $valor): int
    {
        // Acepta tanto el valor canónico como el alias legacy (ver getServiciosPorTipo).
        $servicios = $this->where('id_equipo', $idEquipo)
            ->where('id_cuenta', $idCuenta)
            ->groupStart()
                ->where('tipo', 'kilometros')
                ->orWhere('tipo', 'km')
            ->groupEnd()
            ->findAll();

        $actualizados = 0;
        foreach ($servicios as $s) {
            $update = ['lectura_actual_num' => $valor];
            $update['estado'] = $this->calcularEstado(array_merge($s, $update));

            if ($s['estado'] === 'vencido' && $update['estado'] !== 'vencido') {
                $update['email_vencido_enviado'] = null;
            }

            $this->update($s['id_servicio'], $update);
            $actualizados++;
        }

        return $actualizados;
    }

    // ── Cálculos ──────────────────────────────────────────────────────────────

    /**
     * Calcula el valor del próximo servicio como string.
     * fecha → 'Y-m-d'  |  km/hs → número como string
     */
    public function calcularProximo(array $s): string
    {
        if ($s['tipo'] === 'fecha') {
            if (empty($s['lectura_base_fecha'])) return '—';
            $dt = new \DateTime($s['lectura_base_fecha']);
            $dt->modify('+' . (int)$s['intervalo'] . ' days');
            return $dt->format('Y-m-d');
        }

        if ($s['lectura_base_num'] === null || $s['lectura_base_num'] === '') return '—';
        return (string)round((float)$s['lectura_base_num'] + (float)$s['intervalo'], 2);
    }

    /**
     * Calcula el estado: 'vigente' | 'alerta' | 'vencido'
     * Para tipo 'fecha' usa la fecha actual como referencia si no hay lectura_actual_fecha.
     */
    public function calcularEstado(array $s): string
    {
        $proximo = $this->calcularProximo($s);
        if ($proximo === '—') return 'vigente';

        if ($s['tipo'] === 'fecha') {
            $referencia = !empty($s['lectura_actual_fecha'])
                ? new \DateTime($s['lectura_actual_fecha'])
                : new \DateTime('today');
            $proxDt = new \DateTime($proximo);

            if ($referencia >= $proxDt) return 'vencido';
            $diff = (int)$referencia->diff($proxDt)->days;
            return $diff <= self::UMBRAL_DIAS ? 'alerta' : 'vigente';
        }

        // km / hs
        $lectura = (float)($s['lectura_actual_num'] ?? 0);
        if ($lectura <= 0) return 'vigente';

        $proxNum  = (float)$proximo;
        $restante = $proxNum - $lectura;

        if ($restante <= 0) return 'vencido';
        $umbral = $s['tipo'] === 'kilometros' ? self::UMBRAL_KM : self::UMBRAL_HS;
        return $restante <= $umbral ? 'alerta' : 'vigente';
    }

    /**
     * Calcula cuánto resta (positivo) o cuánto se pasó (negativo) para mostrar en la tabla.
     * Retorna ['valor' => float|int, 'unidad' => string]
     */
    public function calcularRestante(array $s): array
    {
        $proximo = $this->calcularProximo($s);
        if ($proximo === '—') return ['valor' => null, 'unidad' => ''];

        if ($s['tipo'] === 'fecha') {
            $referencia = !empty($s['lectura_actual_fecha'])
                ? new \DateTime($s['lectura_actual_fecha'])
                : new \DateTime('today');
            $proxDt = new \DateTime($proximo);
            $diff   = (int)$referencia->diff($proxDt)->days;
            $signo  = $referencia < $proxDt ? 1 : -1;
            return ['valor' => $diff * $signo, 'unidad' => 'días'];
        }

        $lectura = (float)($s['lectura_actual_num'] ?? 0);
        if ($lectura <= 0) return ['valor' => null, 'unidad' => ''];

        $restante = round((float)$proximo - $lectura, 2);
        $unidad   = $s['tipo'] === 'kilometros' ? 'km' : 'hs';
        return ['valor' => $restante, 'unidad' => $unidad];
    }
}
