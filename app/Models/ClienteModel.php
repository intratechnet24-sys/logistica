<?php

namespace App\Models;

use CodeIgniter\Model;

class ClienteModel extends Model
{
    protected $table         = 'clientes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['cuenta_id', 'cod_cliente', 'razon_social', 'cuit', 'direccion', 'id_provincia', 'id_localidad', 'lat', 'lng', 'created_at', 'updated_at'];
    protected $useTimestamps = true;

    public function getListado(int $cuenta_id): array
    {
        return $this->where('cuenta_id', $cuenta_id)
                    ->orderBy('razon_social', 'ASC')
                    ->findAll();
    }

    public function codigoExiste(int $cuenta_id, string $cod_cliente, ?int $excludeId = null): bool
    {
        $builder = $this->where('cuenta_id', $cuenta_id)
                         ->where('cod_cliente', $cod_cliente);
        if ($excludeId !== null) {
            $builder->where('id !=', $excludeId);
        }
        return $builder->countAllResults() > 0;
    }

    public function findByCodigo(int $cuenta_id, string $cod_cliente): ?array
    {
        return $this->where('cuenta_id', $cuenta_id)
                    ->where('cod_cliente', $cod_cliente)
                    ->first();
    }

    public function getParaCircuito(int $cuenta_id): array
    {
        return $this->select('id, razon_social, cuit, direccion, lat, lng')
                    ->where('cuenta_id', $cuenta_id)
                    ->orderBy('razon_social', 'ASC')
                    ->findAll();
    }
}
