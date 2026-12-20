<?php

namespace App\Models;

use CodeIgniter\Model;

class PersonalModel extends Model
{
    protected $table         = 'personal';
    protected $primaryKey    = 'id_personal';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_cuenta', 'apellido', 'nombre', 'dni', 'cuil', 'telefono', 'email', 'foto',
        'es_chofer', 'id_usuario', 'activo', 'id_roster', 'cct', 'cargo', 'nacionalidad',
        'es_operario_taller',
    ];
    protected $useTimestamps = true;

    public function getListado(int $id_cuenta, array $filtros = []): array
    {
        $q = $this->where('id_cuenta', $id_cuenta);
        if (!empty($filtros['solo_choferes'])) {
            $q->where('es_chofer', 1);
        }
        if (array_key_exists('con_usuario', $filtros)) {
            $filtros['con_usuario'] ? $q->where('id_usuario IS NOT NULL') : $q->where('id_usuario IS NULL');
        }
        return $q->orderBy('apellido', 'ASC')->orderBy('nombre', 'ASC')->findAll();
    }

    public function getChoferesActivos(int $id_cuenta): array
    {
        return $this->where('id_cuenta', $id_cuenta)
            ->where('es_chofer', 1)
            ->where('activo', 1)
            ->orderBy('apellido', 'ASC')
            ->findAll();
    }

    public function getOperariosTallerActivos(int $id_cuenta): array
    {
        return $this->where('id_cuenta', $id_cuenta)
            ->where('es_operario_taller', 1)
            ->where('activo', 1)
            ->orderBy('apellido', 'ASC')
            ->findAll();
    }

    /**
     * Personal con su roster (si tiene), para el motor de cálculo de la
     * grilla de novedades. Filtros opcionales: roster (id_roster), cct, cargo.
     */
    public function getParaGrilla(int $id_cuenta, array $filtros = []): array
    {
        $q = $this->db->table('personal p')
            ->select('p.*, r.id_roster AS roster_id, r.codigo AS roster_codigo, r.modo, r.dias_trabajo, r.dias_descanso, r.inicio_ciclo, r.dias_semana')
            ->join('rosters r', 'r.id_roster = p.id_roster', 'left')
            ->where('p.id_cuenta', $id_cuenta)
            ->where('p.activo', 1);

        if (!empty($filtros['roster'])) {
            $q->where('p.id_roster', (int) $filtros['roster']);
        }
        if (!empty($filtros['cct'])) {
            $q->where('p.cct', $filtros['cct']);
        }
        if (!empty($filtros['cargo'])) {
            $q->where('p.cargo', $filtros['cargo']);
        }

        return $q->orderBy('p.apellido', 'ASC')->orderBy('p.nombre', 'ASC')->get()->getResultArray();
    }

    public function getConUsuario(int $id_cuenta, array $filtros = []): array
    {
        $q = $this->db->table('personal p')
            ->select('p.*, u.nombre AS usuario_nombre, u.apellido AS usuario_apellido, u.email AS usuario_email')
            ->join('usuarios u', 'u.id_usuario = p.id_usuario', 'left')
            ->where('p.id_cuenta', $id_cuenta);
        if (!empty($filtros['solo_choferes'])) {
            $q->where('p.es_chofer', 1);
        }
        if (array_key_exists('con_usuario', $filtros)) {
            $filtros['con_usuario'] ? $q->where('p.id_usuario IS NOT NULL') : $q->where('p.id_usuario IS NULL');
        }
        return $q->orderBy('p.apellido', 'ASC')->get()->getResultArray();
    }
}
