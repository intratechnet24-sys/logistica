<?php

namespace App\Models;

use CodeIgniter\Model;

class ContratoDocumentoModel extends Model
{
    protected $table         = 'contrato_documentos';
    protected $primaryKey    = 'id_contrato_documento';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_contrato', 'idtipodocumentacion', 'obligatorio', 'id_perfil', 'origen'];
    protected $useTimestamps = false;

    public function getPorContrato(int $id_contrato): array
    {
        return $this->db->table('contrato_documentos cd')
            ->select('cd.*, t.descripcion AS tipo_descripcion, t.codigo AS tipo_codigo, t.titular_tipo,
                      p.descripcion AS perfil_descripcion')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = cd.idtipodocumentacion')
            ->join('perfiles p', 'p.id_perfil = cd.id_perfil', 'left')
            ->where('cd.id_contrato', $id_contrato)
            ->orderBy('t.titular_tipo', 'ASC')
            ->orderBy('t.descripcion', 'ASC')
            ->get()->getResultArray();
    }

    public function getUno(int $id, int $id_contrato): ?array
    {
        $fila = $this->find($id);
        if (!$fila || (int) $fila['id_contrato'] !== $id_contrato) return null;
        return $fila;
    }

    /**
     * Agrega un ítem si no existe ya la combinación tipo+perfil para este
     * contrato (regla: no duplicar tipo+perfil ya presente). $origen queda
     * registrado para distinguir en la UI los ítems "agregados a mano" de
     * los que vinieron de una plantilla.
     */
    public function agregar(int $id_contrato, int $idTipo, bool $obligatorio, ?int $idPerfil, string $origen = 'manual'): bool
    {
        $q = $this->where('id_contrato', $id_contrato)->where('idtipodocumentacion', $idTipo);
        $idPerfil === null ? $q->where('id_perfil', null) : $q->where('id_perfil', $idPerfil);
        if ($q->countAllResults() > 0) return false;

        $this->insert([
            'id_contrato'         => $id_contrato,
            'idtipodocumentacion' => $idTipo,
            'obligatorio'         => $obligatorio ? 1 : 0,
            'id_perfil'           => $idPerfil,
            'origen'              => $origen === 'plantilla' ? 'plantilla' : 'manual',
        ]);
        return true;
    }

    /**
     * Copia los ítems de una plantilla al contrato — no duplica tipo+perfil
     * ya presente (regla 4 del documento funcional). Devuelve cuántos
     * ítems nuevos se agregaron.
     */
    public function aplicarPlantilla(int $id_contrato, array $itemsPlantilla): int
    {
        $agregados = 0;
        foreach ($itemsPlantilla as $it) {
            $ok = $this->agregar(
                $id_contrato,
                (int) $it['idtipodocumentacion'],
                (bool) $it['obligatorio'],
                !empty($it['id_perfil']) ? (int) $it['id_perfil'] : null,
                'plantilla'
            );
            if ($ok) $agregados++;
        }
        return $agregados;
    }
}
