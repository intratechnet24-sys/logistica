<?php

namespace App\Models;

use CodeIgniter\Model;

class TipoOtModel extends Model
{
    protected $table            = 'tipos_ot';
    protected $primaryKey       = 'id_tipo_ot';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_cuenta', 'nombre', 'resuelve_servicios', 'fotos_minimas_cierre', 'es_base', 'activo'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    public function getListado(int $id_cuenta, bool $soloActivos = false): array
    {
        $q = $this->where('id_cuenta', $id_cuenta);
        if ($soloActivos) {
            $q->where('activo', 1);
        }
        return $q->orderBy('nombre', 'ASC')->findAll();
    }

    public function getListadoConConteo(int $id_cuenta): array
    {
        return $this->db->table('tipos_ot t')
            ->select('t.*, (SELECT COUNT(*) FROM ordenes_trabajo o WHERE o.id_tipo_ot = t.id_tipo_ot) AS total_ot')
            ->where('t.id_cuenta', $id_cuenta)
            ->orderBy('t.nombre', 'ASC')
            ->get()->getResultArray();
    }

    public function getUno(int $id, int $id_cuenta): ?array
    {
        $row = $this->find($id);
        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }
}
