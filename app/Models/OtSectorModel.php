<?php

namespace App\Models;

use CodeIgniter\Model;

class OtSectorModel extends Model
{
    protected $table         = 'ot_sectores';
    protected $primaryKey    = 'id_ot_sector';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_cuenta', 'nombre', 'usa_panos', 'orden', 'activo'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getListado(int $id_cuenta, bool $soloActivos = false): array
    {
        $q = $this->where('id_cuenta', $id_cuenta);
        if ($soloActivos) {
            $q->where('activo', 1);
        }
        return $q->orderBy('orden', 'ASC')->orderBy('nombre', 'ASC')->findAll();
    }

    public function getListadoConConteo(int $id_cuenta): array
    {
        return $this->db->table('ot_sectores s')
            ->select('s.*, (SELECT COUNT(*) FROM ot_tareas t WHERE t.id_ot_sector = s.id_ot_sector) AS total_tareas')
            ->where('s.id_cuenta', $id_cuenta)
            ->orderBy('s.orden', 'ASC')
            ->orderBy('s.nombre', 'ASC')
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
