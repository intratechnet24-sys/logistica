<?php

namespace App\Models;

use CodeIgniter\Model;

class OrdenTrabajoModel extends Model
{
    protected $table            = 'ordenes_trabajo';
    protected $primaryKey       = 'id_ot';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_cuenta', 'numero', 'id_tipo_ot', 'id_equipo', 'id_almacen', 'id_contrato',
        'id_centro_costo', 'id_personal_chofer', 'id_checklist_respuesta',
        'fecha_ingreso', 'km_ingreso', 'hs_ingreso', 'combustible', 'inspeccion_visual',
        'observaciones', 'fecha_entrega', 'km_salida', 'hs_salida', 'estado',
        'facturable_cliente', 'estado_cobro', 'nro_factura', 'hash_cierre',
        'id_usuario_alta', 'id_usuario_cierre', 'fecha_cierre', 'motivo_anulacion',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function generarNumero(int $id_cuenta): string
    {
        $periodo = date('Ym');
        $like    = 'OT-' . $periodo . '%';

        $ultimo = $this->where('id_cuenta', $id_cuenta)
            ->like('numero', $like, 'none')
            ->orderBy('id_ot', 'DESC')
            ->first();

        $siguiente = 1;
        if ($ultimo && preg_match('/(\d+)$/', $ultimo['numero'], $m)) {
            $siguiente = (int) $m[1] + 1;
        }

        return sprintf('OT-%s-%04d', $periodo, $siguiente);
    }

    private const SELECT_DETALLE = 'o.*,
        t.nombre AS tipo_nombre, t.resuelve_servicios, t.fotos_minimas_cierre,
        e.codigo AS equipo_codigo, e.dominio AS equipo_dominio,
        a.nombre AS almacen_nombre,
        cc.nombre AS centro_costo_nombre, cc.codigo AS centro_costo_codigo,
        co.denominacion AS contrato_denominacion,
        p.nombre AS chofer_nombre, p.apellido AS chofer_apellido';

    private function _joins()
    {
        return $this->db->table('ordenes_trabajo o')
            ->select(self::SELECT_DETALLE)
            ->join('tipos_ot t',        't.id_tipo_ot = o.id_tipo_ot')
            ->join('equipos e',         'e.id_equipo = o.id_equipo')
            ->join('stock_almacenes a', 'a.id_almacen = o.id_almacen')
            ->join('centros_costo cc',  'cc.id_centro_costo = o.id_centro_costo')
            ->join('contratos co',      'co.id_contrato = o.id_contrato', 'left')
            ->join('personal p',        'p.id_personal = o.id_personal_chofer', 'left');
    }

    public function getListado(int $id_cuenta, array $filtros = []): array
    {
        $q = $this->_joins()->where('o.id_cuenta', $id_cuenta);

        if (!empty($filtros['estado']))     $q->where('o.estado', $filtros['estado']);
        if (!empty($filtros['id_tipo_ot'])) $q->where('o.id_tipo_ot', (int) $filtros['id_tipo_ot']);
        if (!empty($filtros['id_equipo']))  $q->where('o.id_equipo', (int) $filtros['id_equipo']);

        return $q->orderBy('o.id_ot', 'DESC')->get()->getResultArray();
    }

    public function getUnoConDetalle(int $id, int $id_cuenta): ?array
    {
        $row = $this->_joins()->where('o.id_ot', $id)->get()->getRowArray();
        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }

    /**
     * true si el servicio ya está vinculado a otra OT abierta/en_ejecucion
     * (regla 3: un servicio no puede estar en dos OT abiertas a la vez).
     * $idOtExcluir permite re-chequear sobre la propia OT sin falsos positivos.
     */
    public function servicioEnOtraOtAbierta(int $idServicio, ?int $idOtExcluir = null): bool
    {
        $q = $this->db->table('ot_servicios os')
            ->join('ordenes_trabajo o', 'o.id_ot = os.id_ot')
            ->where('os.id_servicio', $idServicio)
            ->whereIn('o.estado', ['abierta', 'en_ejecucion']);
        if ($idOtExcluir) {
            $q->where('os.id_ot !=', $idOtExcluir);
        }
        return $q->countAllResults() > 0;
    }

    /**
     * Vehículos con una OT abierta/en_ejecucion — insumo de Disponibilidad
     * ("En taller", Fase OT-6). Se agrega ahora porque es trivial a partir
     * de esta misma tabla, aunque todavía no se use en ningún lado.
     */
    public function getIdsEquiposEnTaller(int $id_cuenta): array
    {
        return array_column(
            $this->where('id_cuenta', $id_cuenta)->whereIn('estado', ['abierta', 'en_ejecucion'])->findAll(),
            'id_equipo'
        );
    }
}
