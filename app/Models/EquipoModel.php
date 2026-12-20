<?php

namespace App\Models;

use CodeIgniter\Model;

class EquipoModel extends Model
{
    protected $table            = 'equipos';
    protected $primaryKey       = 'id_equipo';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'id_cuenta', 'codigo', 'descripcion', 'marca', 'id_marca', 'modelo', 'estado',
        'dominio', 'numero_serie', 'fecha_garantia', 'descripcion_tecnica',
        'fecha_ingreso', 'token_consulta', 'codigo_interno', 'color',
        'odometro_actual', 'horometro_actual', 'fecha_ultima_lectura', 'id_centro_costo',
    ];

    protected $useTimestamps = false;

    protected $beforeInsert = ['generarToken'];

    protected function generarToken(array $data): array
    {
        if (empty($data['data']['token_consulta'])) {
            $data['data']['token_consulta'] = bin2hex(random_bytes(32));
        }
        return $data;
    }

    public function getByToken(string $token): ?array
    {
        return db_connect()->table('equipos e')
            ->select('e.*, mk.marca')
            ->join('marcas mk', 'mk.id_marca = e.id_marca', 'left')
            ->where('e.token_consulta', $token)
            ->get()->getRowArray();
    }

    public function getEquiposActivos($id_cuenta = null)
    {
        $q = $this->where('estado', 1);
        if ($id_cuenta) {
            $q->where('id_cuenta', $id_cuenta);
        }
        return $q->findAll();
    }

    public function getEquiposDeCuenta($id_cuenta = null)
    {
        $q = $this->where('estado', 1);
        if ($id_cuenta) {
            $q->where('id_cuenta', $id_cuenta);
        }
        return $q->findAll();
    }

    public function getEquiposConCuenta($id_cuenta = null)
    {
        $db = db_connect();
        $q  = $db->table('equipos e')
                  ->select('e.*, ct.nombre_cuenta, mk.marca AS marca_nombre')
                  ->join('cuentas ct', 'ct.id_cuenta = e.id_cuenta', 'left')
                  ->join('marcas mk',  'mk.id_marca = e.id_marca',   'left')
                  ->where('e.estado', 1);
        if ($id_cuenta) {
            $q->where('e.id_cuenta', $id_cuenta);
        }
        return $q->orderBy('e.id_equipo', 'DESC')->get()->getResultArray();
    }

    public function getUltimosConMarca(int $limite = 5, $id_cuenta = null): array
    {
        $q = db_connect()->table('equipos e')
            ->select('e.*, mk.marca')
            ->join('marcas mk', 'mk.id_marca = e.id_marca', 'left')
            ->where('e.estado', 1);
        if ($id_cuenta) {
            $q->where('e.id_cuenta', $id_cuenta);
        }
        return $q->orderBy('e.id_equipo', 'DESC')->limit($limite)->get()->getResultArray();
    }

    public function getUnoConMarca(int $id_equipo): ?array
    {
        return db_connect()->table('equipos e')
            ->select('e.*, mk.marca AS marca_nombre')
            ->join('marcas mk', 'mk.id_marca = e.id_marca', 'left')
            ->where('e.id_equipo', $id_equipo)
            ->get()->getRowArray();
    }
}
