<?php

namespace App\Models;

use CodeIgniter\Model;

class SeccionModel extends Model
{
    protected $table         = 'secciones';
    protected $primaryKey    = 'id_seccion';
    protected $returnType    = 'array';
    protected $allowedFields = ['nombre', 'id_cuenta'];
    protected $useTimestamps = false;

    /**
     * Catálogo base (id_cuenta NULL, global, solo lectura para cuentas
     * normales) + las propias de la cuenta, si se pasa una.
     */
    public function getListado(?int $id_cuenta = null)
    {
        $q = $id_cuenta
            ? $this->groupStart()->where('id_cuenta', $id_cuenta)->orWhere('id_cuenta', null)->groupEnd()
            : $this->where('id_cuenta', null);
        return $q->orderBy('nombre', 'ASC')->findAll();
    }

    /**
     * Busca una sección por id y valida que sea propia de la cuenta (no la
     * global ni la de otra cuenta).
     */
    public function getUna(int $id, int $id_cuenta): ?array
    {
        $seccion = $this->find($id);
        if (!$seccion || (int) ($seccion['id_cuenta'] ?? 0) !== $id_cuenta) return null;
        return $seccion;
    }

    public function enUso(int $id): bool
    {
        return db_connect()->table('componentes')->where('seccion', $id)->countAllResults() > 0;
    }
}
