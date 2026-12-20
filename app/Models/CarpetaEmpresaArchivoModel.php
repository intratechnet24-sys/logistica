<?php

namespace App\Models;

use CodeIgniter\Model;

class CarpetaEmpresaArchivoModel extends Model
{
    protected $table            = 'carpeta_empresa_archivos';
    protected $primaryKey       = 'idarchivo';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_cuenta', 'id_empresa', 'id_carpeta', 'nombre_original', 'nombre_archivo', 'tipo_mime', 'tamanio',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    /**
     * Archivos de una carpeta, o archivos "sueltos" en la raíz de la empresa
     * si $idCarpeta es null (sin carpeta, igual que la raíz de Drive).
     */
    public function getPorCarpeta(?int $idCarpeta, int $idEmpresa): array
    {
        $q = $this->where('id_empresa', $idEmpresa);
        $q = $idCarpeta ? $q->where('id_carpeta', $idCarpeta) : $q->where('id_carpeta', null);
        return $q->orderBy('idarchivo', 'ASC')->findAll();
    }

    /**
     * id_cuenta/id_empresa/id_carpeta ya están en la propia fila, así que
     * alcanza con find() para el chequeo IDOR estándar en los endpoints que
     * reciben solo el idarchivo (no depende de un JOIN ni de que tenga carpeta).
     */
    public function getConDetalle(int $idarchivo): ?array
    {
        return $this->find($idarchivo);
    }
}
