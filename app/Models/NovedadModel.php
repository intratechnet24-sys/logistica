<?php

namespace App\Models;

use CodeIgniter\Model;

class NovedadModel extends Model
{
    protected $table            = 'novedades';
    protected $primaryKey       = 'id_novedad';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_cuenta', 'id_personal', 'id_tipo_novedad', 'fecha_desde', 'fecha_hasta',
        'observaciones', 'id_usuario_carga',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getListado(int $id_cuenta, array $filtros = []): array
    {
        $q = $this->db->table('novedades n')
            ->select('n.*, p.apellido, p.nombre, tn.codigo AS tipo_codigo, tn.descripcion AS tipo_descripcion, tn.letra, tn.color')
            ->join('personal p',       'p.id_personal = n.id_personal')
            ->join('tipos_novedad tn', 'tn.id_tipo_novedad = n.id_tipo_novedad')
            ->where('n.id_cuenta', $id_cuenta);

        if (!empty($filtros['id_personal'])) {
            $q->where('n.id_personal', (int) $filtros['id_personal']);
        }
        if (!empty($filtros['desde'])) {
            $q->where('n.fecha_hasta >=', $filtros['desde']);
        }
        if (!empty($filtros['hasta'])) {
            $q->where('n.fecha_desde <=', $filtros['hasta']);
        }

        return $q->orderBy('n.fecha_desde', 'DESC')->get()->getResultArray();
    }

    public function getUno(int $id, int $id_cuenta): ?array
    {
        $row = $this->find($id);
        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }

    public function getConDetalle(int $id, int $id_cuenta): ?array
    {
        $row = $this->db->table('novedades n')
            ->select('n.*, p.apellido, p.nombre, tn.codigo AS tipo_codigo, tn.descripcion AS tipo_descripcion')
            ->join('personal p',       'p.id_personal = n.id_personal')
            ->join('tipos_novedad tn', 'tn.id_tipo_novedad = n.id_tipo_novedad')
            ->where('n.id_novedad', $id)
            ->get()->getRowArray();

        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }

    /**
     * Novedades manuales que se cruzan con un rango de fechas para una
     * persona dada (regla 3: avisar si pisa una guía; también sirve para
     * el motor de cálculo de la grilla en la fase siguiente).
     */
    public function getCruzadasConRango(int $id_personal, string $desde, string $hasta): array
    {
        return $this->where('id_personal', $id_personal)
            ->where('fecha_desde <=', $hasta)
            ->where('fecha_hasta >=', $desde)
            ->findAll();
    }

    /**
     * Todas las novedades de la cuenta que se cruzan con el rango, con los
     * datos del tipo ya resueltos — una sola query para toda la grilla
     * (capa 1 del cálculo), agrupada por persona en PHP por el consumidor.
     */
    public function getCruzadasEnCuenta(int $id_cuenta, string $desde, string $hasta): array
    {
        return $this->db->table('novedades n')
            ->select('n.*, tn.codigo AS tipo_codigo, tn.descripcion AS tipo_descripcion, tn.letra, tn.color, tn.informa_liquidacion')
            ->join('tipos_novedad tn', 'tn.id_tipo_novedad = n.id_tipo_novedad')
            ->where('n.id_cuenta', $id_cuenta)
            ->where('n.fecha_desde <=', $hasta)
            ->where('n.fecha_hasta >=', $desde)
            ->orderBy('n.fecha_desde', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Regla 9: dos novedades del mismo tipo y persona no pueden superponerse.
     */
    public function haySuperposicion(int $id_personal, int $id_tipo_novedad, string $desde, string $hasta, ?int $idNovedadExcluir = null): bool
    {
        $q = $this->where('id_personal', $id_personal)
            ->where('id_tipo_novedad', $id_tipo_novedad)
            ->where('fecha_desde <=', $hasta)
            ->where('fecha_hasta >=', $desde);
        if ($idNovedadExcluir) {
            $q->where('id_novedad !=', $idNovedadExcluir);
        }
        return $q->countAllResults() > 0;
    }
}
