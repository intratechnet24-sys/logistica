<?php

namespace App\Models;

use CodeIgniter\Model;

class OtTareaModel extends Model
{
    protected $table            = 'ot_tareas';
    protected $primaryKey       = 'id_ot_tarea';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_ot', 'id_ot_sector', 'descripcion', 'id_personal', 'panos', 'realizada', 'orden'];
    protected $useTimestamps    = false;

    public function getDeOt(int $idOt): array
    {
        return $this->db->table('ot_tareas t')
            ->select('t.*, s.nombre AS sector_nombre, s.usa_panos, p.nombre AS personal_nombre, p.apellido AS personal_apellido')
            ->join('ot_sectores s', 's.id_ot_sector = t.id_ot_sector')
            ->join('personal p',    'p.id_personal = t.id_personal', 'left')
            ->where('t.id_ot', $idOt)
            ->orderBy('s.orden', 'ASC')
            ->orderBy('t.orden', 'ASC')
            ->get()->getResultArray();
    }

    public function getUna(int $id, int $idOt): ?array
    {
        $row = $this->find($id);
        if (!$row || (int) $row['id_ot'] !== $idOt) {
            return null;
        }
        return $row;
    }
}
