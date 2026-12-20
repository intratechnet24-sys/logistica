<?php

namespace App\Models;

use CodeIgniter\Model;

class OrdenServicioModel extends Model
{
    protected $table         = 'ordenes_servicio';
    protected $primaryKey    = 'id_orden_servicio';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_contrato', 'id_tipo_orden_servicio', 'observaciones',
        'fecha_inicio_prevista', 'fecha_fin_prevista', 'fecha_fin_real',
        'id_chofer', 'id_equipo', 'nro_plan_viaje', 'estado',
        'motivo_anulacion', 'nro_factura', 'nro_plan_viaje_subida', 'nro_plan_viaje_bajada',
    ];
    protected $useTimestamps = true;

    private const SELECT_DETALLE = 'os.*,
        tos.denominacion AS tipo_denominacion,
        co.id_contrato, co.denominacion AS contrato_denominacion, co.fecha_desde, co.fecha_hasta,
        cl.id AS id_cliente, cl.cuenta_id, cl.razon_social,
        p.nombre AS chofer_nombre, p.apellido AS chofer_apellido,
        e.codigo AS equipo_codigo, e.dominio AS equipo_dominio';

    private function _joinsDetalle()
    {
        return $this->db->table('ordenes_servicio os')
            ->select(self::SELECT_DETALLE)
            ->join('tipo_orden_servicio tos', 'tos.id_tipo_orden_servicio = os.id_tipo_orden_servicio')
            ->join('contratos co', 'co.id_contrato = os.id_contrato')
            ->join('clientes cl', 'cl.id = co.id_cliente')
            ->join('personal p', 'p.id_personal = os.id_chofer')
            ->join('equipos e', 'e.id_equipo = os.id_equipo');
    }

    public function getDeCuenta(int $id_cuenta, array $filtros = []): array
    {
        $q = $this->_joinsDetalle()->where('cl.cuenta_id', $id_cuenta);

        if (!empty($filtros['id_cliente']))   $q->where('cl.id', (int) $filtros['id_cliente']);
        if (!empty($filtros['id_contrato']))  $q->where('co.id_contrato', (int) $filtros['id_contrato']);
        if (!empty($filtros['id_tipo']))      $q->where('os.id_tipo_orden_servicio', (int) $filtros['id_tipo']);
        if (!empty($filtros['id_chofer']))    $q->where('os.id_chofer', (int) $filtros['id_chofer']);
        if (!empty($filtros['estado']))       $q->where('os.estado', $filtros['estado']);

        return $q->orderBy('os.fecha_inicio_prevista', 'DESC')->get()->getResultArray();
    }

    public function getDeContrato(int $id_contrato): array
    {
        return $this->_joinsDetalle()
            ->where('os.id_contrato', $id_contrato)
            ->orderBy('os.fecha_inicio_prevista', 'DESC')
            ->get()->getResultArray();
    }

    public function getUnoConDetalle(int $id): ?array
    {
        return $this->_joinsDetalle()->where('os.id_orden_servicio', $id)->get()->getRowArray();
    }

    /**
     * OS que "generan guía" (tipo con genera_guia=1), no anuladas, que se
     * cruzan con el rango — insumo del motor de cálculo de la grilla
     * (capa 2, sección 5.2/5.4) y de Disponibilidad de vehículos. Cruce de
     * fechas: fecha_inicio_prevista <= hasta AND
     * COALESCE(fecha_fin_real, fecha_fin_prevista, fecha_inicio_prevista) >= desde.
     */
    public function getGuiasCruzandoRango(int $id_cuenta, string $desde, string $hasta): array
    {
        return $this->db->table('ordenes_servicio os')
            ->select('os.*, cl.cuenta_id, cl.razon_social AS cliente_nombre, p.apellido AS chofer_apellido, p.nombre AS chofer_nombre')
            ->join('tipo_orden_servicio tos', 'tos.id_tipo_orden_servicio = os.id_tipo_orden_servicio')
            ->join('contratos co', 'co.id_contrato = os.id_contrato')
            ->join('clientes cl', 'cl.id = co.id_cliente')
            ->join('personal p', 'p.id_personal = os.id_chofer', 'left')
            ->where('cl.cuenta_id', $id_cuenta)
            ->where('tos.genera_guia', 1)
            ->where('os.estado !=', 'anulada')
            ->where('os.fecha_inicio_prevista <=', $hasta)
            ->where('COALESCE(os.fecha_fin_real, os.fecha_fin_prevista, os.fecha_inicio_prevista) >=', $desde)
            ->orderBy('os.fecha_inicio_prevista', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Regla 3: si el chofer ya tiene una guía superpuesta con el rango de
     * una novedad manual que se le acaba de cargar (aviso no bloqueante).
     */
    public function hayGuiaChoferCruzando(int $id_chofer, string $desde, string $hasta): bool
    {
        return $this->db->table('ordenes_servicio os')
            ->join('tipo_orden_servicio tos', 'tos.id_tipo_orden_servicio = os.id_tipo_orden_servicio')
            ->where('os.id_chofer', $id_chofer)
            ->where('tos.genera_guia', 1)
            ->where('os.estado !=', 'anulada')
            ->where('os.fecha_inicio_prevista <=', $hasta)
            ->where('COALESCE(os.fecha_fin_real, os.fecha_fin_prevista, os.fecha_inicio_prevista) >=', $desde)
            ->countAllResults() > 0;
    }

    /**
     * Regla 5: si el vehículo ya tiene otra guía superpuesta con el rango
     * elegido (aviso no bloqueante en el form de OS).
     */
    public function hayGuiaCruzando(int $id_equipo, string $desde, string $hasta, ?int $idOrdenExcluir = null): bool
    {
        $q = $this->db->table('ordenes_servicio os')
            ->join('tipo_orden_servicio tos', 'tos.id_tipo_orden_servicio = os.id_tipo_orden_servicio')
            ->where('os.id_equipo', $id_equipo)
            ->where('tos.genera_guia', 1)
            ->where('os.estado !=', 'anulada')
            ->where('os.fecha_inicio_prevista <=', $hasta)
            ->where('COALESCE(os.fecha_fin_real, os.fecha_fin_prevista, os.fecha_inicio_prevista) >=', $desde);
        if ($idOrdenExcluir) {
            $q->where('os.id_orden_servicio !=', $idOrdenExcluir);
        }
        return $q->countAllResults() > 0;
    }

    /**
     * Cantidad de órdenes por estado, para las tarjetas de totales del listado.
     */
    public function getConteosPorEstado(int $id_cuenta): array
    {
        $rows = $this->db->table('ordenes_servicio os')
            ->select('os.estado, COUNT(*) AS total')
            ->join('contratos co', 'co.id_contrato = os.id_contrato')
            ->join('clientes cl', 'cl.id = co.id_cliente')
            ->where('cl.cuenta_id', $id_cuenta)
            ->groupBy('os.estado')
            ->get()->getResultArray();

        $conteos = ['pendiente' => 0, 'en_ejecucion' => 0, 'finalizada' => 0, 'anulada' => 0];
        foreach ($rows as $r) {
            $conteos[$r['estado']] = (int) $r['total'];
        }
        return $conteos;
    }

    /**
     * La OS en_ejecucion más reciente de un vehículo — usada al abrir una OT
     * (§5.1: "Contrato = contrato de la OS en curso del vehículo"). Si hay
     * más de una (no debería, pero no está garantizado por un UNIQUE), toma
     * la de fecha de inicio más reciente.
     */
    public function getEnEjecucionPorEquipo(int $id_equipo): ?array
    {
        return $this->_joinsDetalle()
            ->where('os.id_equipo', $id_equipo)
            ->where('os.estado', 'en_ejecucion')
            ->orderBy('os.fecha_inicio_prevista', 'DESC')
            ->get()->getRowArray();
    }
}
