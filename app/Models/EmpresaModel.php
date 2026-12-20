<?php

namespace App\Models;

use CodeIgniter\Model;

class EmpresaModel extends Model
{
    protected $table         = 'empresas';
    protected $primaryKey    = 'id_empresa';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_cuenta', 'razon_social', 'cuit', 'activo'];
    protected $useTimestamps = true;

    public function getListado(int $id_cuenta): array
    {
        return $this->where('id_cuenta', $id_cuenta)
            ->orderBy('razon_social', 'ASC')
            ->findAll();
    }

    public function getActivas(int $id_cuenta): array
    {
        return $this->where('id_cuenta', $id_cuenta)
            ->where('activo', 1)
            ->orderBy('razon_social', 'ASC')
            ->findAll();
    }
}
