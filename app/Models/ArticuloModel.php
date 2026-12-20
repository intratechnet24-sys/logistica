<?php

namespace App\Models;

use CodeIgniter\Model;

class ArticuloModel extends Model
{
    protected $table         = 'articulos';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['cuenta_id', 'cod_articulo', 'descripcion', 'created_at', 'updated_at'];
    protected $useTimestamps = true;

    public function findByCodigo(int $cuenta_id, string $cod_articulo): ?array
    {
        return $this->where('cuenta_id', $cuenta_id)
                    ->where('cod_articulo', $cod_articulo)
                    ->first();
    }
}
