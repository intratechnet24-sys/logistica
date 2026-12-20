<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class CentroCostoModel extends Model
{
    protected $table            = 'centros_costo';
    protected $primaryKey       = 'id_centro_costo';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_cuenta', 'tipo_auxiliar', 'codigo', 'nombre', 'id_centro_padre', 'id_contrato', 'activo'];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    public function getListado(int $id_cuenta): array
    {
        return $this->db->table('centros_costo cc')
            ->select('cc.*, p.nombre AS padre_nombre')
            ->join('centros_costo p', 'p.id_centro_costo = cc.id_centro_padre', 'left')
            ->where('cc.id_cuenta', $id_cuenta)
            ->orderBy('cc.tipo_auxiliar', 'ASC')
            ->orderBy('cc.codigo', 'ASC')
            ->get()->getResultArray();
    }

    public function getUno(int $id, int $id_cuenta): ?array
    {
        $row = $this->find($id);
        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }

    /**
     * Solo auxiliares (sin padre) de la cuenta, para poblar el combo de
     * "centro padre" — un subauxiliar no puede a su vez ser padre (regla 20).
     */
    public function getAuxiliares(int $id_cuenta): array
    {
        return $this->where('id_cuenta', $id_cuenta)
            ->where('id_centro_padre', null)
            ->orderBy('codigo', 'ASC')
            ->findAll();
    }

    /**
     * Subauxiliares de un auxiliar — si no está vacío, ese centro no se
     * puede apropiar directamente (regla 24: hay que elegir un subauxiliar).
     */
    public function getHijos(int $idCentroPadre): array
    {
        return $this->where('id_centro_padre', $idCentroPadre)
            ->orderBy('codigo', 'ASC')
            ->findAll();
    }
}
