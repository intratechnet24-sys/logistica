<?php

namespace App\Models;

use CodeIgniter\Model;

class CertificadoModel extends Model
{
    protected $table            = 'certificados';
    protected $primaryKey       = 'id_certificado';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'id_componente',
        'numero_certificado',
        'entidad_certificadora',
        'fecha_emision',
        'fecha_vencimiento',
        'observaciones',
        'email_alerta_enviado',
        'email_vencido_enviado',
    ];

    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = '';

    protected $beforeUpdate = ['resetearFlagsSiCambioVencimiento'];

    protected function resetearFlagsSiCambioVencimiento(array $data): array
    {
        if (empty($data['data']['fecha_vencimiento'])) {
            return $data;
        }

        $id     = is_array($data['id'] ?? null) ? reset($data['id']) : ($data['id'] ?? null);
        $actual = $id ? $this->select('fecha_vencimiento')->find($id) : null;

        if ($actual && $actual['fecha_vencimiento'] !== $data['data']['fecha_vencimiento']) {
            $data['data']['email_alerta_enviado']  = null;
            $data['data']['email_vencido_enviado'] = null;
        }

        return $data;
    }

    public function getCertificadosPorComponente($id_componente)
    {
        return $this->where('id_componente', $id_componente)
                    ->orderBy('fecha_vencimiento', 'ASC')
                    ->findAll();
    }

    public function getCertificadosConDetalle($id_cuenta = null)
    {
        $q = $this->db->table('certificados cert')
            ->select('cert.*, c.tipo, c.seccion, c.descripcion AS componente_descripcion, c.codigo_trazabilidad, ta.nombre AS tipo_nombre, se.nombre AS seccion_nombre, c.fecha_vencimiento AS venc_componente, e.id_equipo, e.codigo, e.descripcion, mk.marca, e.modelo')
            ->join('componentes c', 'c.id_componente = cert.id_componente')
            ->join('equipos e', 'e.id_equipo = c.id_equipo')
            ->join('marcas mk', 'mk.id_marca = e.id_marca', 'left')
            ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = c.tipo', 'left')
            ->join('secciones se', 'se.id_seccion = c.seccion', 'left');
        if ($id_cuenta) {
            $q->where('c.id_cuenta', $id_cuenta);
        }
        return $q->orderBy('cert.fecha_vencimiento', 'ASC')->get()->getResultArray();
    }

    public function getCertificadoConDetalle($id_certificado)
    {
        return $this->db->table('certificados cert')
            ->select('cert.*, c.id_cuenta, c.tipo, c.seccion, ta.nombre AS tipo_nombre, se.nombre AS seccion_nombre, e.codigo, e.descripcion, mk.marca, e.modelo, e.id_equipo')
            ->join('componentes c', 'c.id_componente = cert.id_componente')
            ->join('equipos e', 'e.id_equipo = c.id_equipo')
            ->join('marcas mk', 'mk.id_marca = e.id_marca', 'left')
            ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = c.tipo', 'left')
            ->join('secciones se', 'se.id_seccion = c.seccion', 'left')
            ->where('cert.id_certificado', $id_certificado)
            ->get()
            ->getRowArray();
    }

    public function getCertificadosVencimientosProximos($dias = 30, $id_cuenta = null)
    {
        $q = $this->db->table('certificados cert')
            ->select('cert.*, c.tipo, c.seccion, ta.nombre AS tipo_nombre, se.nombre AS seccion_nombre, e.codigo, e.descripcion, mk.marca, e.modelo')
            ->join('componentes c', 'c.id_componente = cert.id_componente')
            ->join('equipos e', 'e.id_equipo = c.id_equipo')
            ->join('marcas mk', 'mk.id_marca = e.id_marca', 'left')
            ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = c.tipo', 'left')
            ->join('secciones se', 'se.id_seccion = c.seccion', 'left')
            ->where('cert.fecha_vencimiento <=', date('Y-m-d', strtotime("+{$dias} days")))
            ->where('cert.fecha_vencimiento >=', date('Y-m-d'));
        if ($id_cuenta) {
            $q->where('c.id_cuenta', $id_cuenta);
        }
        return $q->orderBy('cert.fecha_vencimiento', 'ASC')->get()->getResultArray();
    }
}
