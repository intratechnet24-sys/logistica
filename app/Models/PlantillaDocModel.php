<?php

namespace App\Models;

use CodeIgniter\Model;

class PlantillaDocModel extends Model
{
    protected $table         = 'plantillas_doc';
    protected $primaryKey    = 'id_plantilla';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_cuenta', 'nombre', 'descripcion', 'activo'];
    protected $useTimestamps = false;

    public function getListado(int $id_cuenta): array
    {
        return $this->select('plantillas_doc.*, (SELECT COUNT(*) FROM plantilla_doc_items pdi WHERE pdi.id_plantilla = plantillas_doc.id_plantilla) AS total_items')
            ->where('id_cuenta', $id_cuenta)
            ->orderBy('nombre', 'ASC')
            ->findAll();
    }

    public function getUna(int $id, int $id_cuenta): ?array
    {
        $fila = $this->find($id);
        if (!$fila || (int) $fila['id_cuenta'] !== $id_cuenta) return null;
        return $fila;
    }

    public function getItems(int $id_plantilla): array
    {
        return db_connect()->table('plantilla_doc_items pdi')
            ->select('pdi.*, t.descripcion AS tipo_descripcion, t.titular_tipo, t.codigo AS tipo_codigo, p.descripcion AS perfil_descripcion')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = pdi.idtipodocumentacion')
            ->join('perfiles p', 'p.id_perfil = pdi.id_perfil', 'left')
            ->where('pdi.id_plantilla', $id_plantilla)
            ->orderBy('t.titular_tipo', 'ASC')
            ->orderBy('t.descripcion', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Reemplaza los ítems de la plantilla por los enviados desde el form.
     * $items: array de ['idtipodocumentacion'=>int, 'obligatorio'=>0|1, 'id_perfil'=>?int]
     * No duplica tipo+perfil ya presente (regla 4 del documento funcional).
     */
    public function guardarItems(int $id_plantilla, array $items): void
    {
        $db = db_connect();
        $db->table('plantilla_doc_items')->where('id_plantilla', $id_plantilla)->delete();

        $vistos = [];
        foreach ($items as $it) {
            $idTipo   = (int) ($it['idtipodocumentacion'] ?? 0);
            $idPerfil = !empty($it['id_perfil']) ? (int) $it['id_perfil'] : null;
            if (!$idTipo) continue;

            $clave = $idTipo . '|' . ($idPerfil ?? '0');
            if (isset($vistos[$clave])) continue;
            $vistos[$clave] = true;

            $db->table('plantilla_doc_items')->insert([
                'id_plantilla'         => $id_plantilla,
                'idtipodocumentacion'  => $idTipo,
                'obligatorio'          => !empty($it['obligatorio']) ? 1 : 0,
                'id_perfil'            => $idPerfil,
            ]);
        }
    }
}
