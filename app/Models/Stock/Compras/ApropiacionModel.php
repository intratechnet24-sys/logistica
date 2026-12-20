<?php

namespace App\Models\Stock\Compras;

use CodeIgniter\Model;

class ApropiacionModel extends Model
{
    protected $table         = 'oc_item_apropiaciones';
    protected $primaryKey    = 'id_oc_item'; // compuesta con id_centro_costo; no se usa find() sobre este modelo
    protected $returnType    = 'array';
    protected $allowedFields = ['id_oc_item', 'id_centro_costo', 'porcentaje', 'origen'];
    protected $useTimestamps = false;

    public function getDeItem(int $idOcItem): array
    {
        return $this->db->table('oc_item_apropiaciones a')
            ->select('a.*, cc.nombre AS centro_costo_nombre, cc.codigo')
            ->join('centros_costo cc', 'cc.id_centro_costo = a.id_centro_costo')
            ->where('a.id_oc_item', $idOcItem)
            ->get()->getResultArray();
    }

    /**
     * Reemplaza todas las filas de apropiación de un ítem de OC (borra e
     * inserta, mismo patrón que AlmacenEncargadoModel::sincronizarEncargados()).
     * $filas: array de ['id_centro_costo', 'porcentaje', 'origen'].
     */
    public function sincronizar(int $idOcItem, array $filas): void
    {
        $this->db->table('oc_item_apropiaciones')->where('id_oc_item', $idOcItem)->delete();
        foreach ($filas as $f) {
            $idCentro = (int) ($f['id_centro_costo'] ?? 0);
            $pct      = (float) ($f['porcentaje'] ?? 0);
            if ($idCentro > 0 && $pct > 0) {
                $this->db->table('oc_item_apropiaciones')->insert([
                    'id_oc_item'      => $idOcItem,
                    'id_centro_costo' => $idCentro,
                    'porcentaje'      => $pct,
                    'origen'          => $f['origen'] ?? 'manual',
                ]);
            }
        }
    }

    public function sumaDeItem(int $idOcItem): float
    {
        $filas = $this->getDeItem($idOcItem);
        return array_sum(array_column($filas, 'porcentaje'));
    }
}
