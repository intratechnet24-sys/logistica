<?php

namespace App\Models;

use CodeIgniter\Model;

class DocumentacionArchivoModel extends Model
{
    protected $table         = 'documentacion_archivos';
    protected $primaryKey    = 'idarchivo';
    protected $returnType    = 'array';
    protected $allowedFields = ['iddocumentacion', 'nombre_original', 'nombre_archivo', 'tipo_mime', 'tamanio'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    public function getPorDocumentacion(int $iddocumentacion): array
    {
        return $this->where('iddocumentacion', $iddocumentacion)->findAll();
    }

    public function contarPorDocumentacion(int $iddocumentacion): int
    {
        return $this->where('iddocumentacion', $iddocumentacion)->countAllResults();
    }

    public function getConDetalle(int $idarchivo): ?array
    {
        return $this->db->table('documentacion_archivos a')
            ->select('a.*, d.id_cuenta')
            ->join('documentaciones d', 'd.iddocumentacion = a.iddocumentacion')
            ->where('a.idarchivo', $idarchivo)
            ->get()->getRowArray();
    }
}
