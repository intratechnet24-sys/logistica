<?php

namespace App\Models;

use CodeIgniter\Model;

class OtHoraModel extends Model
{
    protected $table            = 'ot_horas';
    protected $primaryKey       = 'id_ot_hora';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_ot', 'id_personal', 'id_especialidad', 'fecha', 'horas', 'costo_hora', 'id_usuario_carga', 'created_at'];
    protected $useTimestamps    = false; // created_at se setea a mano; la tabla no tiene updated_at

    public function getDeOt(int $idOt): array
    {
        return $this->db->table('ot_horas h')
            ->select('h.*, p.nombre AS personal_nombre, p.apellido AS personal_apellido, e.nombre AS especialidad_nombre, e.letra')
            ->join('personal p',       'p.id_personal = h.id_personal')
            ->join('especialidades e', 'e.id_especialidad = h.id_especialidad')
            ->where('h.id_ot', $idOt)
            ->orderBy('h.fecha', 'DESC')
            ->orderBy('h.id_ot_hora', 'DESC')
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

    public function totalImporte(int $idOt): float
    {
        $row = $this->db->table('ot_horas')->selectSum('importe')->where('id_ot', $idOt)->get()->getRowArray();
        return (float) ($row['importe'] ?? 0);
    }
}
