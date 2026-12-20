<?php

namespace App\Models;

use CodeIgniter\Model;

class MarcaModel extends Model
{
    protected $table            = 'marcas';
    protected $primaryKey       = 'id_marca';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['marca', 'id_cuenta'];
    protected $useTimestamps    = false;

    /**
     * Catálogo base (id_cuenta NULL, global, solo lectura para cuentas
     * normales) + las propias de la cuenta, si se pasa una.
     */
    public function getListado(?int $id_cuenta = null)
    {
        $q = $id_cuenta
            ? $this->groupStart()->where('id_cuenta', $id_cuenta)->orWhere('id_cuenta', null)->groupEnd()
            : $this->where('id_cuenta', null);
        return $q->orderBy('marca', 'ASC')->findAll();
    }

    /**
     * Busca una marca por id y valida que sea propia de la cuenta (no la
     * global ni la de otra cuenta) — evita editar/eliminar lo que no es tuyo.
     */
    public function getUna(int $id, int $id_cuenta): ?array
    {
        $marca = $this->find($id);
        if (!$marca || (int) ($marca['id_cuenta'] ?? 0) !== $id_cuenta) return null;
        return $marca;
    }

    public function enUso(int $idMarca): bool
    {
        $db = db_connect();
        $enEquipos     = $db->table('equipos')->where('id_marca', $idMarca)->countAllResults();
        $enComponentes = $db->table('componentes')->where('id_marca', $idMarca)->countAllResults();
        return ($enEquipos + $enComponentes) > 0;
    }

    public function getListadoConTipos(?int $id_cuenta = null): array
    {
        $marcas = $this->getListado($id_cuenta);
        $db = db_connect();
        foreach ($marcas as &$m) {
            $m['tipos'] = $db->table('marca_tipo_accesorio mta')
                ->select('ta.id_tipo_accesorio, ta.nombre')
                ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = mta.id_tipo_accesorio')
                ->where('mta.id_marca', $m['id_marca'])
                ->orderBy('ta.nombre', 'ASC')
                ->get()->getResultArray();
        }
        return $marcas;
    }

    public function getTiposIdsDeMarca(int $idMarca): array
    {
        return array_column(
            db_connect()->table('marca_tipo_accesorio')
                ->select('id_tipo_accesorio')
                ->where('id_marca', $idMarca)
                ->get()->getResultArray(),
            'id_tipo_accesorio'
        );
    }

    public function sincronizarTipos(int $idMarca, array $idTipos): void
    {
        $db = db_connect();
        $db->table('marca_tipo_accesorio')->where('id_marca', $idMarca)->delete();
        foreach ($idTipos as $idTipo) {
            $db->table('marca_tipo_accesorio')->insert([
                'id_marca'          => $idMarca,
                'id_tipo_accesorio' => (int)$idTipo,
            ]);
        }
    }

    public function sincronizarMarcasDeTipo(int $idTipo, array $idMarcas): void
    {
        $db = db_connect();
        $db->table('marca_tipo_accesorio')->where('id_tipo_accesorio', $idTipo)->delete();
        foreach ($idMarcas as $idMarca) {
            $db->table('marca_tipo_accesorio')->insert([
                'id_marca'          => (int)$idMarca,
                'id_tipo_accesorio' => $idTipo,
            ]);
        }
    }

    public function getMarcasPorTipo(int $idTipo, ?int $id_cuenta = null): array
    {
        $q = db_connect()
            ->table('marcas m')
            ->select('m.id_marca, m.marca')
            ->join('marca_tipo_accesorio mta', 'mta.id_marca = m.id_marca')
            ->where('mta.id_tipo_accesorio', $idTipo);
        if ($id_cuenta) {
            $q->groupStart()->where('m.id_cuenta', $id_cuenta)->orWhere('m.id_cuenta', null)->groupEnd();
        } else {
            $q->where('m.id_cuenta', null);
        }
        return $q->orderBy('m.marca', 'ASC')->get()->getResultArray();
    }
}
