<?php

namespace App\Models;

use CodeIgniter\Model;

class ZonaModel extends Model
{
    protected $table         = 'zonas';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['cuenta_id', 'descripcion', 'created_at', 'updated_at'];
    protected $useTimestamps = true;

    public function getListado(int $cuenta_id): array
    {
        return $this->where('cuenta_id', $cuenta_id)
                    ->orderBy('descripcion', 'ASC')
                    ->findAll();
    }
}
