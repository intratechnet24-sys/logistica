<?php

namespace App\Models;

use CodeIgniter\Model;

class OtServicioModel extends Model
{
    protected $table         = 'ot_servicios';
    protected $primaryKey    = 'id_ot'; // clave compuesta con id_servicio; no se usa find()
    protected $returnType    = 'array';
    protected $allowedFields = ['id_ot', 'id_servicio', 'base_anterior_num', 'base_anterior_fecha'];
    protected $useTimestamps = false;

    public function getDeOt(int $idOt): array
    {
        return $this->db->table('ot_servicios os')
            ->select('os.*, s.descripcion, s.tipo, s.lectura_base_num, s.lectura_base_fecha, s.intervalo, s.estado AS servicio_estado')
            ->join('servicios s', 's.id_servicio = os.id_servicio')
            ->where('os.id_ot', $idOt)
            ->get()->getResultArray();
    }

    public function vincular(int $idOt, array $idsServicios): void
    {
        foreach ($idsServicios as $idServicio) {
            $this->insert(['id_ot' => $idOt, 'id_servicio' => (int) $idServicio]);
        }
    }
}
