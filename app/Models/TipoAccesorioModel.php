<?php

namespace App\Models;

use CodeIgniter\Model;

class TipoAccesorioModel extends Model
{
    protected $table         = 'tipo_accesorios';
    protected $primaryKey    = 'id_tipo_accesorio';
    protected $returnType    = 'array';
    protected $allowedFields = ['nombre', 'id_cuenta'];
    protected $useTimestamps = false;

    /**
     * Catálogo base (id_cuenta NULL, global, solo lectura para cuentas
     * normales) + los propios de la cuenta, si se pasa una.
     */
    public function getListado(?int $id_cuenta = null)
    {
        $q = $id_cuenta
            ? $this->groupStart()->where('id_cuenta', $id_cuenta)->orWhere('id_cuenta', null)->groupEnd()
            : $this->where('id_cuenta', null);
        return $q->orderBy('nombre', 'ASC')->findAll();
    }

    /**
     * Busca un tipo por id y valida que sea propio de la cuenta (no el
     * global ni el de otra cuenta).
     */
    public function getUno(int $id, int $id_cuenta): ?array
    {
        $tipo = $this->find($id);
        if (!$tipo || (int) ($tipo['id_cuenta'] ?? 0) !== $id_cuenta) return null;
        return $tipo;
    }

    public function enUso(int $id): bool
    {
        return db_connect()->table('componentes')->where('tipo', $id)->countAllResults() > 0;
    }

    public function getListadoConMarcas(?int $id_cuenta = null): array
    {
        $tipos = $this->getListado($id_cuenta);
        $db    = db_connect();
        foreach ($tipos as &$t) {
            $t['marcas'] = $db->table('marca_tipo_accesorio mta')
                ->select('m.id_marca, m.marca')
                ->join('marcas m', 'm.id_marca = mta.id_marca')
                ->where('mta.id_tipo_accesorio', $t['id_tipo_accesorio'])
                ->orderBy('m.marca', 'ASC')
                ->get()->getResultArray();
        }
        return $tipos;
    }
}
