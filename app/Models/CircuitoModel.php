<?php

namespace App\Models;

use CodeIgniter\Model;

class CircuitoModel extends Model
{
    protected $table         = 'circuitos';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['cuenta_id', 'nro_circuito', 'descripcion', 'zona_id', 'vehiculo_id', 'chofer_id', 'created_at', 'updated_at'];
    protected $useTimestamps = true;

    public function getListadoConZona(int $cuenta_id): array
    {
        return $this->select('circuitos.*, zonas.descripcion AS zona, e.codigo AS vehiculo_codigo, e.dominio AS vehiculo_dominio, u.nombre AS chofer_nombre, u.apellido AS chofer_apellido')
                    ->join('zonas',    'zonas.id = circuitos.zona_id',       'left')
                    ->join('equipos e','e.id_equipo = circuitos.vehiculo_id', 'left')
                    ->join('usuarios u','u.id_usuario = circuitos.chofer_id', 'left')
                    ->where('circuitos.cuenta_id', $cuenta_id)
                    ->orderBy('circuitos.nro_circuito', 'ASC')
                    ->findAll();
    }

    public function getListadoPorChofer(int $cuenta_id, int $id_usuario): array
    {
        return $this->select('circuitos.*, zonas.descripcion AS zona, e.codigo AS vehiculo_codigo, e.dominio AS vehiculo_dominio, u.nombre AS chofer_nombre, u.apellido AS chofer_apellido')
                    ->join('zonas',    'zonas.id = circuitos.zona_id',       'left')
                    ->join('equipos e','e.id_equipo = circuitos.vehiculo_id', 'left')
                    ->join('usuarios u','u.id_usuario = circuitos.chofer_id', 'left')
                    ->where('circuitos.cuenta_id', $cuenta_id)
                    ->where('circuitos.chofer_id', $id_usuario)
                    ->orderBy('circuitos.nro_circuito', 'ASC')
                    ->findAll();
    }

    public function getClientesDelCircuito(int $id_circuito): array
    {
        return db_connect()
            ->table('circuito_clientes cc')
            ->select('cc.id, cc.cliente_id, cc.orden, c.cod_cliente, c.razon_social, c.cuit, c.direccion, c.lat, c.lng')
            ->join('clientes c', 'c.id = cc.cliente_id')
            ->where('cc.circuito_id', $id_circuito)
            ->orderBy('cc.orden', 'ASC')
            ->get()->getResultArray();
    }

    public function sincronizarClientes(int $id_circuito, array $cliente_ids): void
    {
        $db = db_connect();
        $db->table('circuito_clientes')->where('circuito_id', $id_circuito)->delete();
        foreach ($cliente_ids as $orden => $id_cliente) {
            $db->table('circuito_clientes')->insert([
                'circuito_id' => $id_circuito,
                'cliente_id'  => (int)$id_cliente,
                'orden'       => (int)$orden,
            ]);
        }
    }
}
