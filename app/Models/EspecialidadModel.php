<?php

namespace App\Models;

use CodeIgniter\Model;

class EspecialidadModel extends Model
{
    protected $table         = 'especialidades';
    protected $primaryKey    = 'id_especialidad';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_cuenta', 'nombre', 'letra', 'costo_hora', 'activo'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getListado(int $id_cuenta, bool $soloActivas = false): array
    {
        $q = $this->where('id_cuenta', $id_cuenta);
        if ($soloActivas) {
            $q->where('activo', 1);
        }
        return $q->orderBy('nombre', 'ASC')->findAll();
    }

    public function getListadoConConteo(int $id_cuenta): array
    {
        return $this->db->table('especialidades e')
            ->select('e.*, (SELECT COUNT(*) FROM ot_horas h WHERE h.id_especialidad = e.id_especialidad) AS total_horas_cargadas')
            ->where('e.id_cuenta', $id_cuenta)
            ->orderBy('e.nombre', 'ASC')
            ->get()->getResultArray();
    }

    public function getUna(int $id, int $id_cuenta): ?array
    {
        $row = $this->find($id);
        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }
}
