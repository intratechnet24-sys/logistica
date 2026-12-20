<?php

namespace App\Models;

use CodeIgniter\Model;

class ContratoModel extends Model
{
    protected $table         = 'contratos';
    protected $primaryKey    = 'id_contrato';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_cliente', 'id_empresa', 'denominacion', 'fecha_desde', 'fecha_hasta', 'dias_aviso',
        'descripcion', 'email_alerta_enviado', 'email_vencido_enviado',
    ];
    protected $useTimestamps = true;

    protected $beforeUpdate = ['resetearFlagsSiCambioVigencia'];

    /**
     * Si cambia fecha_hasta o dias_aviso, resetea los flags de mail para que
     * el digest vuelva a avisar con los nuevos parámetros de vigencia.
     */
    protected function resetearFlagsSiCambioVigencia(array $data): array
    {
        if (!isset($data['data']['fecha_hasta']) && !isset($data['data']['dias_aviso'])) {
            return $data;
        }

        $id     = is_array($data['id'] ?? null) ? reset($data['id']) : ($data['id'] ?? null);
        $actual = $id ? $this->select('fecha_hasta, dias_aviso')->find($id) : null;

        if ($actual) {
            $cambioFecha  = isset($data['data']['fecha_hasta']) && $actual['fecha_hasta'] !== $data['data']['fecha_hasta'];
            $cambioAviso  = isset($data['data']['dias_aviso']) && (int)$actual['dias_aviso'] !== (int)$data['data']['dias_aviso'];
            if ($cambioFecha || $cambioAviso) {
                $data['data']['email_alerta_enviado']  = null;
                $data['data']['email_vencido_enviado'] = null;
            }
        }

        return $data;
    }

    /**
     * Todos los contratos de la cuenta (vía clientes.cuenta_id), con datos del
     * cliente y cantidad de órdenes de servicio.
     */
    public function getConDetalle(int $id_cuenta): array
    {
        return $this->db->table('contratos co')
            ->select('co.*, cl.razon_social, cl.cod_cliente,
                      (SELECT COUNT(*) FROM ordenes_servicio os WHERE os.id_contrato = co.id_contrato) AS total_ordenes')
            ->join('clientes cl', 'cl.id = co.id_cliente')
            ->where('cl.cuenta_id', $id_cuenta)
            ->orderBy('co.fecha_hasta', 'ASC')
            ->get()->getResultArray();
    }

    public function getUnoConDetalle(int $id): ?array
    {
        return $this->db->table('contratos co')
            ->select('co.*, cl.razon_social, cl.cod_cliente, cl.cuenta_id,
                      emp.razon_social AS empresa_razon_social')
            ->join('clientes cl', 'cl.id = co.id_cliente')
            ->join('empresas emp', 'emp.id_empresa = co.id_empresa', 'left')
            ->where('co.id_contrato', $id)
            ->get()->getRowArray();
    }
}
