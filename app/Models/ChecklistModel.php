<?php

namespace App\Models;

use CodeIgniter\Model;

class ChecklistModel extends Model
{
    protected $table         = 'checklists';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['cuenta_id', 'codigo', 'nombre', 'descripcion'];
    protected $useTimestamps = true;

    public function getListado(int $cuenta_id): array
    {
        return $this->select('checklists.*, (SELECT COUNT(*) FROM checklist_parametros WHERE checklist_id = checklists.id) AS total_parametros')
                    ->where('cuenta_id', $cuenta_id)
                    ->orderBy('codigo', 'ASC')
                    ->findAll();
    }

    public function getParametros(int $checklist_id): array
    {
        return db_connect()
            ->table('checklist_parametros')
            ->where('checklist_id', $checklist_id)
            ->orderBy('orden', 'ASC')
            ->get()->getResultArray();
    }

    public function sincronizarParametros(int $checklist_id, array $parametros): void
    {
        $db = db_connect();
        $db->table('checklist_parametros')->where('checklist_id', $checklist_id)->delete();
        foreach ($parametros as $orden => $p) {
            $opciones = null;
            if (!empty($p['opciones']) && is_array($p['opciones'])) {
                $filtradas = array_values(array_filter($p['opciones'], fn($o) => trim($o) !== ''));
                if ($filtradas) $opciones = json_encode($filtradas);
            }
            $db->table('checklist_parametros')->insert([
                'checklist_id'        => $checklist_id,
                'orden'               => (int)$orden,
                'nombre'              => $p['nombre'],
                'tipo'                => $p['tipo'],
                'opciones'            => $opciones,
                'escala_min'          => (int)($p['escala_min'] ?? 1),
                'escala_max'          => (int)($p['escala_max'] ?? 5),
                'requerido'           => (int)($p['requerido'] ?? 0),
                'permite_foto'        => (int)($p['permite_foto'] ?? 0),
                'permite_observacion' => (int)($p['permite_observacion'] ?? 0),
            ]);
        }
    }

    public function getChecklistsDeEquipo(int $id_equipo): array
    {
        return db_connect()
            ->table('equipo_checklists ec')
            ->select('ec.id AS eq_id, ec.obligatorio, c.id, c.codigo, c.nombre')
            ->join('checklists c', 'c.id = ec.checklist_id')
            ->where('ec.id_equipo', $id_equipo)
            ->orderBy('c.codigo', 'ASC')
            ->get()->getResultArray();
    }

    public function getAsignacionesDeChecklist(int $checklist_id): array
    {
        return db_connect()
            ->table('equipo_checklists')
            ->where('checklist_id', $checklist_id)
            ->get()->getResultArray();
    }

    public function sincronizarEquipoChecklists(int $id_equipo, array $data): void
    {
        $db = db_connect();
        $db->table('equipo_checklists')->where('id_equipo', $id_equipo)->delete();
        foreach ($data as $row) {
            $db->table('equipo_checklists')->insert([
                'id_equipo'    => $id_equipo,
                'checklist_id' => (int)$row['checklist_id'],
                'obligatorio'  => (int)($row['obligatorio'] ?? 0),
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function guardarRespuesta(array $data): int
    {
        $db = db_connect();
        $db->table('checklist_respuestas')->insert([
            'checklist_id'        => $data['checklist_id'],
            'id_equipo'           => $data['id_equipo'],
            'id_usuario'          => $data['id_usuario'],
            'cuenta_id'           => $data['cuenta_id'],
            'fecha_hora'          => $data['fecha_hora'],
            'observacion_general' => $data['observacion_general'] ?? null,
            'created_at'          => date('Y-m-d H:i:s'),
        ]);
        return (int)$db->insertID();
    }

    public function guardarItem(int $respuesta_id, int $parametro_id, ?string $valor, ?string $foto, ?string $observacion): void
    {
        db_connect()->table('checklist_respuesta_items')->insert([
            'respuesta_id' => $respuesta_id,
            'parametro_id' => $parametro_id,
            'valor'        => $valor,
            'foto'         => $foto,
            'observacion'  => $observacion,
        ]);
    }

    public function getRespuestasDeChecklist(int $checklist_id, int $cuenta_id): array
    {
        return db_connect()
            ->table('checklist_respuestas cr')
            ->select('cr.*, e.codigo AS equipo_codigo, e.dominio, u.nombre AS conductor_nombre, u.apellido AS conductor_apellido')
            ->join('equipos e', 'e.id_equipo = cr.id_equipo', 'left')
            ->join('usuarios u', 'u.id_usuario = cr.id_usuario', 'left')
            ->where('cr.checklist_id', $checklist_id)
            ->where('cr.cuenta_id', $cuenta_id)
            ->orderBy('cr.fecha_hora', 'DESC')
            ->get()->getResultArray();
    }

    public function getRespuestaCompleta(int $id): array
    {
        $respuesta = db_connect()
            ->table('checklist_respuestas cr')
            ->select('cr.*, ch.codigo AS checklist_codigo, ch.nombre AS checklist_nombre, e.codigo AS equipo_codigo, e.dominio, u.nombre AS conductor_nombre, u.apellido AS conductor_apellido')
            ->join('checklists ch', 'ch.id = cr.checklist_id', 'left')
            ->join('equipos e', 'e.id_equipo = cr.id_equipo', 'left')
            ->join('usuarios u', 'u.id_usuario = cr.id_usuario', 'left')
            ->where('cr.id', $id)
            ->get()->getRowArray();

        if (!$respuesta) return [];

        $respuesta['items'] = db_connect()
            ->table('checklist_respuesta_items ri')
            ->select('ri.*, cp.nombre AS parametro_nombre, cp.tipo, cp.opciones, cp.orden, cp.escala_min, cp.escala_max')
            ->join('checklist_parametros cp', 'cp.id = ri.parametro_id', 'left')
            ->where('ri.respuesta_id', $id)
            ->orderBy('cp.orden', 'ASC')
            ->get()->getResultArray();

        return $respuesta;
    }
}
