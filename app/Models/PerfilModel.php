<?php

namespace App\Models;

use CodeIgniter\Model;

class PerfilModel extends Model
{
    protected $table         = 'perfiles';
    protected $primaryKey    = 'id_perfil';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_cuenta', 'codigo', 'descripcion', 'activo'];
    protected $useTimestamps = false;

    public function getListado(int $id_cuenta, bool $soloActivos = false): array
    {
        $q = $this->where('id_cuenta', $id_cuenta);
        if ($soloActivos) {
            $q->where('activo', 1);
        }
        return $q->orderBy('descripcion', 'ASC')->findAll();
    }

    /**
     * Ids de perfiles asignados a una persona (tabla personal_perfiles).
     */
    public function getDePersonal(int $id_personal): array
    {
        $filas = db_connect()->table('personal_perfiles')
            ->select('id_perfil')
            ->where('id_personal', $id_personal)
            ->get()->getResultArray();
        return array_map('intval', array_column($filas, 'id_perfil'));
    }

    /**
     * Listado con la cantidad de usos (personal vinculado + ítems de
     * contrato/plantilla que lo exigen), para decidir si se puede eliminar.
     */
    public function getListadoConConteo(int $id_cuenta): array
    {
        return $this->select("perfiles.*,
                (SELECT COUNT(*) FROM personal_perfiles pp WHERE pp.id_perfil = perfiles.id_perfil) AS total_personal,
                (SELECT COUNT(*) FROM contrato_documentos cd WHERE cd.id_perfil = perfiles.id_perfil) AS total_contrato_docs,
                (SELECT COUNT(*) FROM plantilla_doc_items pdi WHERE pdi.id_perfil = perfiles.id_perfil) AS total_plantilla_items")
            ->where('id_cuenta', $id_cuenta)
            ->orderBy('descripcion', 'ASC')
            ->findAll();
    }
}
