<?php

namespace App\Models;

use CodeIgniter\Model;

class RosterModel extends Model
{
    protected $table            = 'rosters';
    protected $primaryKey       = 'id_roster';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_cuenta', 'codigo', 'descripcion', 'modo', 'dias_trabajo', 'dias_descanso',
        'inicio_ciclo', 'dias_semana', 'activo',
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
        return $q->orderBy('codigo', 'ASC')->findAll();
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
        return db_connect()->table('personal')->where('id_roster', $id)->countAllResults();
    }
}
