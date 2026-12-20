<?php

namespace App\Models;

use CodeIgniter\Model;

class TipoServicioModel extends Model
{
    protected $table         = 'tipo_servicios';
    protected $primaryKey    = 'id_tipo_servicio';
    protected $returnType    = 'array';
    protected $allowedFields = ['nombre'];
    protected $useTimestamps = false;

    public function getListado(): array
    {
        return $this->orderBy('nombre', 'ASC')->findAll();
    }
}
