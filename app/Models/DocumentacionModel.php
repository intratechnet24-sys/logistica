<?php

namespace App\Models;

use CodeIgniter\Model;

class DocumentacionModel extends Model
{
    protected $table         = 'documentaciones';
    protected $primaryKey    = 'iddocumentacion';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_equipo', 'id_personal', 'id_empresa', 'id_proveedor', 'id_cuenta', 'idtipodocumentacion',
        'fecha', 'fecha_vencimiento', 'descripcion', 'estado',
        'email_alerta_enviado', 'email_vencido_enviado',
        'es_actual', 'reemplaza_a', 'id_usuario_carga', 'updated_at',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    protected $beforeUpdate = ['resetearFlagsSiCambioVencimiento'];

    protected function resetearFlagsSiCambioVencimiento(array $data): array
    {
        if (empty($data['data']['fecha_vencimiento'])) {
            return $data;
        }

        $id     = is_array($data['id'] ?? null) ? reset($data['id']) : ($data['id'] ?? null);
        $actual = $id ? $this->select('fecha_vencimiento')->find($id) : null;

        if ($actual && $actual['fecha_vencimiento'] !== $data['data']['fecha_vencimiento']) {
            $data['data']['email_alerta_enviado']  = null;
            $data['data']['email_vencido_enviado'] = null;
        }

        return $data;
    }

    /**
     * Recalcula los estados (vigente/por_vencer/vencido) de todas las
     * documentaciones NO deshabilitadas según la fecha actual. La ventana de
     * "por vencer" es la de cada tipo (tipo_documentaciones.dias_preaviso),
     * no un número fijo de días para todas.
     */
    public function recalcularEstados(): void
    {
        $this->db->query("
            UPDATE documentaciones d
            JOIN tipo_documentaciones t ON t.idtipodocumentacion = d.idtipodocumentacion
            SET d.estado = CASE
                WHEN d.fecha_vencimiento IS NULL THEN 'vigente'
                WHEN d.fecha_vencimiento < CURDATE() THEN 'vencido'
                WHEN d.fecha_vencimiento <= DATE_ADD(CURDATE(), INTERVAL t.dias_preaviso DAY) THEN 'por_vencer'
                ELSE 'vigente'
            END
            WHERE d.estado != 'deshabilitado'
        ");
    }

    public function getConDetalle($id_cuenta = null)
    {
        $q = $this->db->table('documentaciones d')
            ->select('d.*, t.codigo as tipo_codigo, t.descripcion as tipo_descripcion,
                      e.codigo as equipo_codigo, e.descripcion as equipo_descripcion, e.dominio')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = d.idtipodocumentacion')
            ->join('equipos e', 'e.id_equipo = d.id_equipo');
        if ($id_cuenta) {
            $q->where('d.id_cuenta', $id_cuenta);
        }
        return $q->orderBy('d.fecha_vencimiento', 'ASC')->get()->getResultArray();
    }

    public function getPorEquipo(int $id_equipo, $id_cuenta = null): array
    {
        $q = $this->db->table('documentaciones d')
            ->select('d.*, t.codigo as tipo_codigo, t.descripcion as tipo_descripcion')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = d.idtipodocumentacion')
            ->where('d.id_equipo', $id_equipo);
        if ($id_cuenta) {
            $q->where('d.id_cuenta', $id_cuenta);
        }
        return $q->orderBy('d.fecha_vencimiento', 'ASC')->get()->getResultArray();
    }

    public function getUnaConDetalle(int $id)
    {
        return $this->db->table('documentaciones d')
            ->select('d.*, t.codigo as tipo_codigo, t.descripcion as tipo_descripcion,
                      e.codigo as equipo_codigo, e.descripcion as equipo_descripcion, e.dominio')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = d.idtipodocumentacion')
            ->join('equipos e', 'e.id_equipo = d.id_equipo')
            ->where('d.iddocumentacion', $id)
            ->get()->getRowArray();
    }

    // -------------------------------------------------------
    // Personal / Empresa (Gestión documental — Fase "carga de documentos")
    // -------------------------------------------------------

    /**
     * Documentos actuales (es_actual=1) de un titular (personal, empresa o
     * vehículo).
     */
    public function getPorTitular(string $titularTipo, int $idTitular, int $id_cuenta): array
    {
        $col = match ($titularTipo) {
            'personal'  => 'id_personal',
            'empresa'   => 'id_empresa',
            'proveedor' => 'id_proveedor',
            default     => 'id_equipo',
        };
        return $this->db->table('documentaciones d')
            ->select('d.*, t.codigo as tipo_codigo, t.descripcion as tipo_descripcion')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = d.idtipodocumentacion')
            ->where("d.$col", $idTitular)
            ->where('d.id_cuenta', $id_cuenta)
            ->where('d.es_actual', 1)
            ->orderBy('t.descripcion', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Historial completo (actuales + reemplazados) de un tipo puntual para
     * un titular — para mostrar "versiones anteriores" en el legajo.
     */
    public function getHistorialDeTipo(string $titularTipo, int $idTitular, int $idTipo, int $id_cuenta): array
    {
        $col = $titularTipo === 'personal' ? 'id_personal' : 'id_empresa';
        return $this->db->table('documentaciones d')
            ->select('d.*')
            ->where("d.$col", $idTitular)
            ->where('d.idtipodocumentacion', $idTipo)
            ->where('d.id_cuenta', $id_cuenta)
            ->orderBy('d.fecha', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Busca un documento (cualquier titular) por id y valida pertenencia a
     * la cuenta — IDOR-safe genérico, equivalente a _getDocumentacion() del
     * controlador de vehículos pero sin asumir titular.
     */
    public function getUnaGenerica(int $id, int $id_cuenta): ?array
    {
        $doc = $this->db->table('documentaciones d')
            ->select('d.*, t.codigo as tipo_codigo, t.descripcion as tipo_descripcion, t.titular_tipo as tipo_titular_tipo')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = d.idtipodocumentacion')
            ->where('d.iddocumentacion', $id)
            ->get()->getRowArray();
        if (!$doc || (int) $doc['id_cuenta'] !== $id_cuenta) return null;
        return $doc;
    }

    /**
     * Valores cargados de los "datos extra" de un documento puntual, con la
     * etiqueta y el tipo de dato de cada campo — para mostrarlos en el
     * legajo, en la página de archivos y como referencia al renovar.
     */
    public function getValoresCampos(int $iddocumentacion): array
    {
        return $this->db->table('documentacion_valores dv')
            ->select('dv.idcampo, dv.valor, c.etiqueta, c.tipo_dato')
            ->join('tipo_doc_campos c', 'c.idcampo = dv.idcampo')
            ->where('dv.iddocumentacion', $iddocumentacion)
            ->orderBy('c.orden', 'ASC')
            ->orderBy('c.idcampo', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Renueva un documento: crea una fila nueva (es_actual=1, reemplaza_a
     * apuntando a la anterior) y marca la anterior es_actual=0. Devuelve el
     * id del nuevo registro. Regla 12 del documento funcional.
     */
    public function renovar(array $anterior, array $datosNuevos): int
    {
        $datosNuevos['es_actual']   = 1;
        $datosNuevos['reemplaza_a'] = $anterior['iddocumentacion'];

        $idNuevo = $this->insert($datosNuevos);
        $this->update($anterior['iddocumentacion'], ['es_actual' => 0]);

        return (int) $idNuevo;
    }
}
