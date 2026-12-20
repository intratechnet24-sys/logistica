<?php

namespace App\Models;

use CodeIgniter\Model;

class ComponenteModel extends Model
{
    protected $table            = 'componentes';
    protected $primaryKey       = 'id_componente';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'id_cuenta', 'id_equipo', 'tipo', 'seccion', 'fecha_vencimiento',
        'fecha_proximo_control', 'codigo_trazabilidad', 'lugar', 'id_marca', 'id_proveedor',
        'descripcion', 'fecha_alta', 'estado', 'token_consulta',
        'email_control_enviado', 'email_venc_alerta_enviado', 'email_venc_vencido_enviado',
    ];

    protected $useTimestamps = false;

    // Callbacks de CI4 — evita sobreescribir métodos del padre
    protected $beforeInsert = ['prepararInsert'];
    protected $beforeUpdate = ['prepararUpdate'];

    protected function prepararInsert(array $data): array
    {
        if (!empty($data['data']['fecha_vencimiento'])) {
            $data['data']['estado'] = $this->calcularEstado($data['data']['fecha_vencimiento']);
        }
        if (empty($data['data']['token_consulta'])) {
            $data['data']['token_consulta'] = bin2hex(random_bytes(32));
        }
        return $data;
    }

    protected function prepararUpdate(array $data): array
    {
        if (empty($data['data']['fecha_vencimiento']) && empty($data['data']['fecha_proximo_control'])) {
            return $data;
        }

        $id     = is_array($data['id'] ?? null) ? reset($data['id']) : ($data['id'] ?? null);
        $actual = $id ? $this->select('fecha_vencimiento, fecha_proximo_control')->find($id) : null;

        if (!empty($data['data']['fecha_vencimiento'])) {
            $data['data']['estado'] = $this->calcularEstado($data['data']['fecha_vencimiento']);

            // Si cambió la fecha de vencimiento, permitir que se vuelvan a avisar.
            if ($actual && $actual['fecha_vencimiento'] !== $data['data']['fecha_vencimiento']) {
                $data['data']['email_venc_alerta_enviado']  = null;
                $data['data']['email_venc_vencido_enviado'] = null;
            }
        }

        if (!empty($data['data']['fecha_proximo_control'])
            && $actual
            && $actual['fecha_proximo_control'] !== $data['data']['fecha_proximo_control']
        ) {
            $data['data']['email_control_enviado'] = null;
        }

        return $data;
    }

    protected function calcularEstado(string $fechaVencimiento): string
    {
        $hoy  = new \DateTime(date('Y-m-d'));
        $venc = new \DateTime($fechaVencimiento);
        if ($venc <= $hoy) return 'vencido';
        if ((int)$hoy->diff($venc)->days <= 30) return 'por_vencer';
        return 'vigente';
    }

    /**
     * SQL expression que calcula el estado en tiempo real según la fecha actual.
     * Usar en ->select() para sobrescribir el campo estado almacenado.
     */
    public static function sqlEstado(string $campo = 'c.fecha_vencimiento'): string
    {
        return "CASE
            WHEN {$campo} IS NULL THEN 'vigente'
            WHEN DATE({$campo}) <= CURDATE() THEN 'vencido'
            WHEN DATE({$campo}) <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'por_vencer'
            ELSE 'vigente'
        END as estado";
    }

    public function getByToken(string $token): ?array
    {
        return $this->db->table('componentes c')
            ->select('c.*, e.codigo as eq_codigo, e.descripcion as eq_descripcion, mk.marca as eq_marca, e.modelo as eq_modelo, ta.nombre AS tipo_nombre, se.nombre AS seccion_nombre')
            ->join('equipos e', 'e.id_equipo = c.id_equipo')
            ->join('marcas mk', 'mk.id_marca = e.id_marca', 'left')
            ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = c.tipo', 'left')
            ->join('secciones se', 'se.id_seccion = c.seccion', 'left')
            ->where('c.token_consulta', $token)
            ->get()->getRowArray();
    }

    public function getUnaConNombres(int $id): ?array
    {
        return $this->db->table('componentes c')
            ->select('c.*, ta.nombre AS tipo_nombre, se.nombre AS seccion_nombre')
            ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = c.tipo', 'left')
            ->join('secciones se', 'se.id_seccion = c.seccion', 'left')
            ->where('c.id_componente', $id)
            ->get()->getRowArray();
    }

    public function getComponentesPorEquipo($id_equipo)
    {
        return $this->db->table('componentes c')
            ->select('c.*, ta.nombre AS tipo_nombre, se.nombre AS seccion_nombre')
            ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = c.tipo', 'left')
            ->join('secciones se', 'se.id_seccion = c.seccion', 'left')
            ->where('c.id_equipo', $id_equipo)
            ->get()->getResultArray();
    }

    public function getComponentesConEquipo($id_cuenta = null)
    {
        $q = $this->db->table('componentes c')
            ->select('c.*, e.codigo, e.descripcion as eq_descripcion, mk.marca, e.modelo, ta.nombre AS tipo_nombre, se.nombre AS seccion_nombre, ' . self::sqlEstado())
            ->join('equipos e', 'e.id_equipo = c.id_equipo')
            ->join('marcas mk', 'mk.id_marca = e.id_marca', 'left')
            ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = c.tipo', 'left')
            ->join('secciones se', 'se.id_seccion = c.seccion', 'left');
        if ($id_cuenta) {
            $q->where('c.id_cuenta', $id_cuenta);
        }
        return $q->orderBy('c.fecha_vencimiento', 'ASC')->get()->getResultArray();
    }

    public function getVencimientosProximos($dias = 30, $id_cuenta = null)
    {
        $q = $this->db->table('componentes c')
            ->select('c.*, e.codigo, e.descripcion, mk.marca, e.modelo, ta.nombre AS tipo_nombre, se.nombre AS seccion_nombre')
            ->join('equipos e', 'e.id_equipo = c.id_equipo')
            ->join('marcas mk', 'mk.id_marca = e.id_marca', 'left')
            ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = c.tipo', 'left')
            ->join('secciones se', 'se.id_seccion = c.seccion', 'left')
            ->where('c.fecha_vencimiento <=', date('Y-m-d', strtotime("+{$dias} days")))
            ->where('c.fecha_vencimiento >=', date('Y-m-d'));
        if ($id_cuenta) {
            $q->where('c.id_cuenta', $id_cuenta);
        }
        return $q->orderBy('c.fecha_vencimiento', 'ASC')->get()->getResultArray();
    }

}
