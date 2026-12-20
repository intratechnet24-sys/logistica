<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class CategoriaModel extends Model
{
    protected $table            = 'stock_categorias';
    protected $primaryKey       = 'id_categoria';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = ['id_cuenta', 'nombre', 'descripcion', 'estado'];
    protected $useTimestamps    = false;

    public function getListado(?int $id_cuenta = null, bool $soloActivas = false): array
    {
        $q = $this->orderBy('nombre', 'ASC');
        if ($id_cuenta !== null) {
            $q->where('id_cuenta', $id_cuenta);
        }
        if ($soloActivas) {
            $q->where('estado', 1);
        }
        return $q->findAll();
    }

    public function getUna(int $id_categoria, int $id_cuenta): ?array
    {
        $row = $this->find($id_categoria);
        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }
}
