<?php

namespace App\Models;

use CodeIgniter\Model;

class Gva12Model extends Model
{
    protected $table         = 'GVA12';
    protected $primaryKey    = 'Id_gva12';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'cuenta_id', 'Cod_client', 'Fecha', 'N_comp', 'T_comp', 'Filler',
    ];

    public function existeComprobante(int $cuenta_id, string $nComp, string $tComp): bool
    {
        return $this->where('cuenta_id', $cuenta_id)
                    ->where('N_comp', $nComp)
                    ->where('T_comp', $tComp)
                    ->countAllResults() > 0;
    }

    public function getPorCliente(int $cuenta_id, string $codClient, string $desde = '', string $hasta = '', int $limit = 50): array
    {
        $builder = $this->where('cuenta_id', $cuenta_id)
                         ->where('Cod_client', $codClient)
                         ->orderBy('Fecha', 'DESC');

        if ($desde !== '') {
            $builder->where('Fecha >=', $desde);
        }
        if ($hasta !== '') {
            $builder->where('Fecha <=', $hasta);
        }

        return $builder->limit($limit)->findAll();
    }
}
