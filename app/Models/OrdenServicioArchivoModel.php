<?php

namespace App\Models;

use CodeIgniter\Model;

class OrdenServicioArchivoModel extends Model
{
    protected $table         = 'ordenes_servicio_archivos';
    protected $primaryKey    = 'idarchivo';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_orden_servicio', 'nombre_original', 'nombre_archivo', 'tipo_mime', 'tamanio', 'etapa'];
    protected $useTimestamps = true;
    protected $updatedField  = '';

    public function getPorOrden(int $id_orden_servicio): array
    {
        return $this->where('id_orden_servicio', $id_orden_servicio)->findAll();
    }

    public function getConteosPorOrdenes(): array
    {
        $rows = $this->select('id_orden_servicio, COUNT(*) AS total')
            ->groupBy('id_orden_servicio')
            ->findAll();
        $conteos = [];
        foreach ($rows as $r) {
            $conteos[(int) $r['id_orden_servicio']] = (int) $r['total'];
        }
        return $conteos;
    }

    public function getConDetalle(int $idarchivo): ?array
    {
        return $this->db->table('ordenes_servicio_archivos a')
            ->select('a.*, cl.cuenta_id')
            ->join('ordenes_servicio os', 'os.id_orden_servicio = a.id_orden_servicio')
            ->join('contratos co', 'co.id_contrato = os.id_contrato')
            ->join('clientes cl', 'cl.id = co.id_cliente')
            ->where('a.idarchivo', $idarchivo)
            ->get()->getRowArray();
    }
}
