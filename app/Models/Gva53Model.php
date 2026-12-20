<?php

namespace App\Models;

use CodeIgniter\Model;

class Gva53Model extends Model
{
    protected $table         = 'GVA53';
    protected $primaryKey    = 'ID_gva53';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'cuenta_id', 'N_comp', 'T_comp', 'cod_articu', 'cantidad', 'Precio', 'Filler',
    ];

    public function getLineas(int $cuenta_id, string $nComp, string $tComp): array
    {
        return $this->where('cuenta_id', $cuenta_id)
                    ->where('N_comp', $nComp)
                    ->where('T_comp', $tComp)
                    ->findAll();
    }

    /**
     * Compras de un cliente agrupadas por artículo desde una fecha, sin importar
     * el comprobante en el que se originaron. Usado en el reporte de compras del chofer.
     */
    public function getResumenPorArticulo(int $cuenta_id, string $codClient, string $desde): array
    {
        return $this->select('GVA53.cod_articu, SUM(GVA53.cantidad) AS cantidad_total, articulos.descripcion')
                    ->join('GVA12', 'GVA12.cuenta_id = GVA53.cuenta_id AND GVA12.N_comp = GVA53.N_comp AND GVA12.T_comp = GVA53.T_comp')
                    ->join('articulos', 'articulos.cuenta_id = GVA53.cuenta_id AND articulos.cod_articulo = GVA53.cod_articu', 'left')
                    ->where('GVA53.cuenta_id', $cuenta_id)
                    ->where('GVA12.Cod_client', $codClient)
                    ->where('GVA12.Fecha >=', $desde)
                    ->groupBy('GVA53.cod_articu')
                    ->orderBy('cantidad_total', 'DESC')
                    ->findAll();
    }
}
