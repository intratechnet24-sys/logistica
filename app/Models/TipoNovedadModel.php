<?php

namespace App\Models;

use CodeIgniter\Model;

class TipoNovedadModel extends Model
{
    protected $table            = 'tipos_novedad';
    protected $primaryKey       = 'id_tipo_novedad';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_cuenta', 'codigo', 'descripcion', 'letra', 'color', 'uso',
        'afecta_disponibilidad', 'informa_liquidacion', 'orden', 'activo',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getListado(int $id_cuenta, bool $soloActivos = false): array
    {
        $q = $this->where('id_cuenta', $id_cuenta);
        if ($soloActivos) {
            $q->where('activo', 1);
        }
        return $q->orderBy('orden', 'ASC')->orderBy('descripcion', 'ASC')->findAll();
    }

    /**
     * Para el combo de carga manual de novedad (regla 10): nunca ofrece
     * tipos de uso 'roster'/'guia', esos los pone el sistema solo.
     */
    public function getParaCargaManual(int $id_cuenta): array
    {
        return $this->where('id_cuenta', $id_cuenta)
            ->where('uso', 'manual')
            ->where('activo', 1)
            ->orderBy('orden', 'ASC')
            ->orderBy('descripcion', 'ASC')
            ->findAll();
    }

    /**
     * Para resolver códigos del sistema (TU/DE/G/GC/FG) a letra/color sin
     * hardcodear — usado por el motor de cálculo de la grilla.
     */
    public function getMapaPorCodigo(int $id_cuenta): array
    {
        $filas = $this->where('id_cuenta', $id_cuenta)->where('activo', 1)->findAll();
        $mapa = [];
        foreach ($filas as $f) {
            $mapa[$f['codigo']] = $f;
        }
        return $mapa;
    }

    public function getUno(int $id, int $id_cuenta): ?array
    {
        $row = $this->find($id);
        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }

    public function enUso(int $id): int
    {
        return db_connect()->table('novedades')->where('id_tipo_novedad', $id)->countAllResults();
    }
}
