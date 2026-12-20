<?php

namespace App\Models;

use CodeIgniter\Model;

class TipoOrdenServicioModel extends Model
{
    protected $table         = 'tipo_orden_servicio';
    protected $primaryKey    = 'id_tipo_orden_servicio';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_cuenta', 'codigo', 'denominacion', 'descripcion', 'activo', 'genera_guia'];
    protected $useTimestamps = true;

    public function getListado(int $id_cuenta, bool $soloActivos = false): array
    {
        $q = $this->where('id_cuenta', $id_cuenta);
        if ($soloActivos) {
            $q->where('activo', 1);
        }
        return $q->orderBy('denominacion', 'ASC')->findAll();
    }

    /**
     * Listado con la cantidad de órdenes de servicio que usan cada tipo (para
     * decidir si se puede eliminar o solo desactivar).
     */
    public function getListadoConConteo(int $id_cuenta): array
    {
        return $this->select('tipo_orden_servicio.*, (SELECT COUNT(*) FROM ordenes_servicio os WHERE os.id_tipo_orden_servicio = tipo_orden_servicio.id_tipo_orden_servicio) AS total_ordenes')
            ->where('id_cuenta', $id_cuenta)
            ->orderBy('denominacion', 'ASC')
            ->findAll();
    }
}
