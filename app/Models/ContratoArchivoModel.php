<?php

namespace App\Models;

use CodeIgniter\Model;

class ContratoArchivoModel extends Model
{
    protected $table         = 'contrato_archivos';
    protected $primaryKey    = 'idarchivo';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_contrato', 'nombre_original', 'nombre_archivo', 'tipo_mime', 'tamanio'];
    protected $useTimestamps = true;
    protected $updatedField  = '';

    public function getPorContrato(int $id_contrato): array
    {
        return $this->where('id_contrato', $id_contrato)->findAll();
    }

    public function getConDetalle(int $idarchivo): ?array
    {
        return $this->db->table('contrato_archivos a')
            ->select('a.*, cl.cuenta_id')
            ->join('contratos co', 'co.id_contrato = a.id_contrato')
            ->join('clientes cl', 'cl.id = co.id_cliente')
            ->where('a.idarchivo', $idarchivo)
            ->get()->getRowArray();
    }
}
