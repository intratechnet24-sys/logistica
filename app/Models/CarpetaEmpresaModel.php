<?php

namespace App\Models;

use CodeIgniter\Model;

class CarpetaEmpresaModel extends Model
{
    protected $table            = 'carpetas_empresa';
    protected $primaryKey       = 'id_carpeta';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_cuenta', 'id_empresa', 'id_carpeta_padre', 'nombre', 'profundidad', 'id_usuario_creador',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    public function getUno(int $id, int $id_cuenta): ?array
    {
        $row = $this->find($id);
        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }

    /**
     * Subcarpetas directas de una carpeta (o de la raíz, si $idCarpetaPadre es null).
     */
    public function getHijas(?int $idCarpetaPadre, int $idEmpresa): array
    {
        $q = $this->where('id_empresa', $idEmpresa);
        $q = $idCarpetaPadre ? $q->where('id_carpeta_padre', $idCarpetaPadre) : $q->where('id_carpeta_padre', null);
        return $q->orderBy('nombre', 'ASC')->findAll();
    }

    /**
     * Breadcrumb: de la carpeta actual hasta la raíz (orden raíz -> actual).
     */
    public function getRuta(int $idCarpeta): array
    {
        $ruta = [];
        $actual = $this->find($idCarpeta);
        while ($actual) {
            array_unshift($ruta, $actual);
            $actual = $actual['id_carpeta_padre'] ? $this->find($actual['id_carpeta_padre']) : null;
        }
        return $ruta;
    }

    /**
     * Si tiene subcarpetas o archivos — para avisar antes de borrar.
     */
    public function tieneContenido(int $idCarpeta): bool
    {
        $tieneSubcarpetas = $this->where('id_carpeta_padre', $idCarpeta)->countAllResults() > 0;
        $tieneArchivos = db_connect()->table('carpeta_empresa_archivos')->where('id_carpeta', $idCarpeta)->countAllResults() > 0;
        return $tieneSubcarpetas || $tieneArchivos;
    }

    /**
     * Todas las carpetas del árbol debajo de $idCarpeta (sin incluirla), para
     * poder borrar los archivos físicos del disco antes del DELETE (la
     * cascada de FKs borra las filas, no los archivos en disco).
     */
    public function getDescendientes(int $idCarpeta): array
    {
        $descendientes = [];
        $pendientes = [$idCarpeta];
        while ($pendientes) {
            $idActual = array_shift($pendientes);
            $hijas = $this->where('id_carpeta_padre', $idActual)->findAll();
            foreach ($hijas as $h) {
                $descendientes[] = $h;
                $pendientes[] = (int) $h['id_carpeta'];
            }
        }
        return $descendientes;
    }
}
