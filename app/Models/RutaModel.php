<?php

namespace App\Models;

use CodeIgniter\Model;

class RutaModel extends Model
{
    protected $table      = 'rutas';
    protected $primaryKey = 'id_ruta';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_circuito', 'id_usuario', 'fecha_inicio',
        'lat_inicio', 'lng_inicio', 'fecha_fin', 'estado',
    ];
    protected $useTimestamps = false;

    public function getRutaActiva(int $id_circuito, int $id_usuario): ?array
    {
        return $this->where('id_circuito', $id_circuito)
                    ->where('id_usuario', $id_usuario)
                    ->where('estado', 'activa')
                    ->orderBy('fecha_inicio', 'DESC')
                    ->first();
    }

    public function getDetalles(int $id_ruta): array
    {
        return db_connect()
            ->table('detalle_rutas')
            ->where('id_ruta', $id_ruta)
            ->orderBy('fecha_hora', 'ASC')
            ->get()->getResultArray();
    }

    public function getVisitasMap(int $id_ruta): array
    {
        $rows = $this->getDetalles($id_ruta);
        $map  = [];
        foreach ($rows as $r) {
            if ($r['cliente_id']) {
                $map[(int)$r['cliente_id']] = $r;
            }
        }
        return $map;
    }

    public function getListadoCuenta(int $cuenta_id): array
    {
        return db_connect()
            ->table('rutas r')
            ->select('r.id_ruta, r.fecha_inicio, r.fecha_fin, r.estado,
                      r.lat_inicio, r.lng_inicio,
                      c.nro_circuito, c.descripcion AS desc_circuito,
                      u.nombre, u.apellido,
                      (SELECT COUNT(*) FROM detalle_rutas dr WHERE dr.id_ruta = r.id_ruta) AS total_visitas,
                      (SELECT COUNT(*) FROM detalle_rutas dr WHERE dr.id_ruta = r.id_ruta AND dr.estado = "visitado") AS visitados')
            ->join('circuitos c', 'c.id = r.id_circuito', 'left')
            ->join('usuarios u', 'u.id_usuario = r.id_usuario', 'left')
            ->where('c.cuenta_id', $cuenta_id)
            ->orderBy('r.fecha_inicio', 'DESC')
            ->get()->getResultArray();
    }

    public function getRutaConInfo(int $id_ruta): ?array
    {
        $row = db_connect()
            ->table('rutas r')
            ->select('r.*, c.nro_circuito, c.descripcion AS desc_circuito, c.cuenta_id,
                      u.nombre, u.apellido')
            ->join('circuitos c', 'c.id = r.id_circuito', 'left')
            ->join('usuarios u', 'u.id_usuario = r.id_usuario', 'left')
            ->where('r.id_ruta', $id_ruta)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function getDetallesConCliente(int $id_ruta): array
    {
        return db_connect()
            ->table('detalle_rutas dr')
            ->select('dr.*, cl.razon_social, cl.direccion')
            ->join('clientes cl', 'cl.id = dr.cliente_id', 'left')
            ->where('dr.id_ruta', $id_ruta)
            ->orderBy('dr.fecha_hora', 'ASC')
            ->get()->getResultArray();
    }

    public function getVisitasListado(int $cuenta_id): array
    {
        return db_connect()
            ->table('detalle_rutas dr')
            ->select('dr.id_detalle, dr.estado, dr.fecha_hora,
                      cl.razon_social, cl.direccion,
                      c.nro_circuito, c.descripcion AS desc_circuito,
                      z.descripcion AS zona,
                      u.nombre, u.apellido,
                      r.id_ruta')
            ->join('rutas r',    'r.id_ruta    = dr.id_ruta',     'inner')
            ->join('circuitos c','c.id          = r.id_circuito',  'inner')
            ->join('zonas z',    'z.id          = c.zona_id',      'left')
            ->join('clientes cl','cl.id         = dr.cliente_id',  'left')
            ->join('usuarios u', 'u.id_usuario  = r.id_usuario',   'left')
            ->where('c.cuenta_id', $cuenta_id)
            ->orderBy('dr.fecha_hora', 'DESC')
            ->get()->getResultArray();
    }
}
