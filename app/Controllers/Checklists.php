<?php

namespace App\Controllers;

use App\Models\ChecklistModel;
use App\Models\EquipoModel;
use App\Models\ServicioModel;

class Checklists extends BaseController
{
    protected $checklistModel;
    protected $equipoModel;
    protected $servicioModel;

    public function __construct()
    {
        $this->checklistModel = new ChecklistModel();
        $this->equipoModel    = new EquipoModel();
        $this->servicioModel  = new ServicioModel();
    }

    public function index()
    {
        $id_cuenta = (int)session('id_cuenta');
        return view('checklists/index', [
            'titulo'     => 'Alta Checklist',
            'checklists' => $id_cuenta ? $this->checklistModel->getListado($id_cuenta) : [],
        ]);
    }

    public function nuevo()
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/checklists')->with('error', 'Sin permisos.');
        }
        return view('checklists/form', [
            'titulo'     => 'Nuevo Checklist',
            'checklist'  => null,
            'parametros' => [],
        ]);
    }

    public function guardar()
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/checklists')->with('error', 'Sin permisos.');
        }
        $id_cuenta = (int)session('id_cuenta');

        if (!$this->validate([
            'codigo' => 'required|max_length[30]',
            'nombre' => 'required|max_length[150]',
        ])) {
            return view('checklists/form', [
                'titulo'     => 'Nuevo Checklist',
                'checklist'  => null,
                'parametros' => [],
                'validation' => $this->validator,
            ]);
        }

        $id = $this->checklistModel->insert([
            'cuenta_id'   => $id_cuenta,
            'codigo'      => $this->request->getPost('codigo'),
            'nombre'      => $this->request->getPost('nombre'),
            'descripcion' => $this->request->getPost('descripcion'),
        ]);

        $parametros = json_decode($this->request->getPost('parametros_json') ?? '[]', true) ?? [];
        if ($parametros) {
            $this->checklistModel->sincronizarParametros((int)$id, $parametros);
        }

        return redirect()->to('/checklists')->with('success', 'Checklist creado correctamente.');
    }

    public function editar($id)
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/checklists')->with('error', 'Sin permisos.');
        }
        $checklist = $this->_getChecklist((int) $id);
        if (!$checklist) {
            return redirect()->to('/checklists')->with('error', 'Checklist no encontrado.');
        }

        $parametros = $this->checklistModel->getParametros((int)$id);
        foreach ($parametros as &$p) {
            $p['opciones'] = $p['opciones'] ? json_decode($p['opciones'], true) : [];
        }

        return view('checklists/form', [
            'titulo'     => 'Editar Checklist',
            'checklist'  => $checklist,
            'parametros' => $parametros,
        ]);
    }

    public function actualizar($id)
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/checklists')->with('error', 'Sin permisos.');
        }
        $checklist = $this->_getChecklist((int) $id);
        if (!$checklist) {
            return redirect()->to('/checklists')->with('error', 'Checklist no encontrado.');
        }

        if (!$this->validate([
            'codigo' => 'required|max_length[30]',
            'nombre' => 'required|max_length[150]',
        ])) {
            $parametros = $this->checklistModel->getParametros((int)$id);
            foreach ($parametros as &$p) {
                $p['opciones'] = $p['opciones'] ? json_decode($p['opciones'], true) : [];
            }
            return view('checklists/form', [
                'titulo'     => 'Editar Checklist',
                'checklist'  => $checklist,
                'parametros' => $parametros,
                'validation' => $this->validator,
            ]);
        }

        $this->checklistModel->update($id, [
            'codigo'      => $this->request->getPost('codigo'),
            'nombre'      => $this->request->getPost('nombre'),
            'descripcion' => $this->request->getPost('descripcion'),
        ]);

        $parametros = json_decode($this->request->getPost('parametros_json') ?? '[]', true) ?? [];
        $this->checklistModel->sincronizarParametros((int)$id, $parametros);

        return redirect()->to('/checklists')->with('success', 'Checklist actualizado correctamente.');
    }

    public function eliminar($id)
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/checklists')->with('error', 'Sin permisos.');
        }
        if (!$this->_getChecklist((int) $id)) {
            return redirect()->to('/checklists')->with('error', 'Checklist no encontrado.');
        }

        $db = db_connect();
        $parametros = $db->table('checklist_parametros')->where('checklist_id', $id)->get()->getResultArray();
        $param_ids  = array_column($parametros, 'id');
        if ($param_ids) {
            $db->table('checklist_respuesta_items')->whereIn('parametro_id', $param_ids)->delete();
        }
        $db->table('checklist_respuestas')->where('checklist_id', $id)->delete();
        $db->table('checklist_parametros')->where('checklist_id', $id)->delete();
        $db->table('equipo_checklists')->where('checklist_id', $id)->delete();
        $this->checklistModel->delete($id);

        return redirect()->to('/checklists')->with('success', 'Checklist eliminado.');
    }

    public function vehiculos($id)
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/circuitos')->with('error', 'Sin permisos.');
        }
        $id_cuenta = (int)session('id_cuenta');
        $checklist = $this->_getChecklist((int) $id);
        if (!$checklist) {
            return redirect()->to('/checklists')->with('error', 'Checklist no encontrado.');
        }

        $equipos     = $this->equipoModel->getEquiposActivos($id_cuenta);
        $asignaciones = $this->checklistModel->getAsignacionesDeChecklist((int)$id);
        $asig_map    = [];
        foreach ($asignaciones as $a) {
            $asig_map[$a['id_equipo']] = $a;
        }

        return view('checklists/vehiculos', [
            'titulo'    => 'Asignar Vehículos — ' . esc($checklist['nombre']),
            'checklist' => $checklist,
            'equipos'   => $equipos,
            'asig_map'  => $asig_map,
        ]);
    }

    public function guardarVehiculos($id)
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/circuitos')->with('error', 'Sin permisos.');
        }
        $id_cuenta = (int)session('id_cuenta');
        $checklist = $this->_getChecklist((int) $id);
        if (!$checklist) {
            return redirect()->to('/checklists')->with('error', 'Checklist no encontrado.');
        }

        $equipos  = $this->equipoModel->getEquiposActivos($id_cuenta);
        $eq_ids   = array_column($equipos, 'id_equipo');
        $selected = $this->request->getPost('equipo_ids') ?? [];

        $db = db_connect();
        $db->table('equipo_checklists')
           ->where('checklist_id', $id)
           ->whereIn('id_equipo', $eq_ids ?: [0])
           ->delete();

        foreach ($selected as $eq_id) {
            $obligatorio = in_array($eq_id, $this->request->getPost('obligatorio') ?? []) ? 1 : 0;
            $db->table('equipo_checklists')->insert([
                'id_equipo'    => (int)$eq_id,
                'checklist_id' => (int)$id,
                'obligatorio'  => $obligatorio,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->to('/checklists')->with('success', 'Asignación de vehículos guardada.');
    }

    public function responder($checklist_id, $id_equipo)
    {
        $id_cuenta = (int)session('id_cuenta');
        $checklist = $this->checklistModel->find($checklist_id);
        $equipo    = $this->equipoModel->find($id_equipo);

        if (!$checklist || !$equipo) {
            return redirect()->to('/equipos')->with('error', 'Checklist o vehículo no encontrado.');
        }

        // El vehículo tiene que ser de la misma cuenta del usuario (no hace falta
        // tener un circuito asignado — cualquier chofer de la cuenta puede completar
        // el checklist de cualquiera de sus vehículos).
        if ((int)$equipo['id_cuenta'] !== $id_cuenta) {
            return redirect()->to('/equipos')->with('error', 'No tenés acceso a ese vehículo.');
        }

        $parametros = $this->checklistModel->getParametros((int)$checklist_id);
        foreach ($parametros as &$p) {
            $p['opciones'] = $p['opciones'] ? json_decode($p['opciones'], true) : [];
        }

        return view('checklists/responder', [
            'titulo'      => 'Completar Checklist',
            'checklist'   => $checklist,
            'equipo'      => $equipo,
            'parametros'  => $parametros,
        ]);
    }

    public function guardarRespuesta()
    {
        $id_cuenta  = (int)session('id_cuenta');
        $id_usuario = (int)session('id_usuario');

        $checklist_id = (int)$this->request->getPost('checklist_id');
        $id_equipo    = (int)$this->request->getPost('id_equipo');

        $checklist = $this->checklistModel->find($checklist_id);
        $equipo    = $this->equipoModel->find($id_equipo);

        if (!$checklist || !$equipo) {
            return redirect()->to('/equipos')->with('error', 'Datos inválidos.');
        }

        if ((int)$equipo['id_cuenta'] !== $id_cuenta) {
            return redirect()->to('/equipos')->with('error', 'No tenés acceso a ese vehículo.');
        }

        $respuesta_id = $this->checklistModel->guardarRespuesta([
            'checklist_id'        => $checklist_id,
            'id_equipo'           => $id_equipo,
            'id_usuario'          => $id_usuario,
            'cuenta_id'           => $id_cuenta,
            'fecha_hora'          => $this->request->getPost('fecha_hora') ?: date('Y-m-d H:i:s'),
            'observacion_general' => $this->request->getPost('observacion_general'),
        ]);

        $parametros = $this->checklistModel->getParametros($checklist_id);
        $items      = $this->request->getPost('item') ?? [];

        foreach ($parametros as $p) {
            $pid   = $p['id'];
            $valor = $items[$pid] ?? null;
            if (is_array($valor)) {
                $valor = implode(', ', array_filter($valor));
            }

            $foto = null;
            if ($p['permite_foto']) {
                $file = $this->request->getFile('foto_' . $pid);
                if ($file && !$file->hasMoved() && $file->getError() === UPLOAD_ERR_OK) {
                    $mime = $file->getMimeType();
                    $size = $file->getSize();
                    if (str_starts_with($mime, 'image/') && $size > 0 && $size <= 10 * 1024 * 1024) {
                        $dir = FCPATH . 'uploads/checklists/';
                        if (!is_dir($dir)) {
                            mkdir($dir, 0755, true);
                        }
                        $ext     = $file->getClientExtension() ?: 'jpg';
                        $newName = 'cl_' . $respuesta_id . '_' . $pid . '_' . time() . '.' . $ext;
                        $file->move($dir, $newName);
                        $foto = $newName;
                    }
                }
            }

            $obs = $p['permite_observacion'] ? ($this->request->getPost('obs_' . $pid) ?? null) : null;

            $this->checklistModel->guardarItem($respuesta_id, (int)$pid, $valor ?: null, $foto, $obs ?: null);

            // Kilometraje reportado: actualiza los servicios por km de este vehículo.
            if ($p['tipo'] === 'kilometraje' && is_numeric($valor) && (float)$valor > 0) {
                $actualizados = $this->servicioModel->actualizarLecturaPorEquipo($id_equipo, $id_cuenta, (float)$valor);
            }
        }

        $msg = 'Checklist completado correctamente.';
        if (!empty($actualizados)) {
            $msg .= " Kilometraje actualizado en {$actualizados} servicio(s).";
        }

        return redirect()->to('/checklists/respuestas/' . $checklist_id)->with('success', $msg);
    }

    public function respuestas($checklist_id)
    {
        $id_cuenta = (int)session('id_cuenta');
        $checklist = $this->_getChecklist((int) $checklist_id);
        if (!$checklist) {
            return redirect()->to('/checklists')->with('error', 'Checklist no encontrado.');
        }

        return view('checklists/respuestas', [
            'titulo'    => 'Respuestas — ' . esc($checklist['nombre']),
            'checklist' => $checklist,
            'respuestas' => $this->checklistModel->getRespuestasDeChecklist((int)$checklist_id, $id_cuenta),
        ]);
    }

    public function verRespuesta($id)
    {
        $respuesta = $this->checklistModel->getRespuestaCompleta((int)$id);
        if (!$respuesta || (int) ($respuesta['cuenta_id'] ?? 0) !== (int) session('id_cuenta')) {
            return redirect()->to('/checklists')->with('error', 'Respuesta no encontrada.');
        }
        return view('checklists/ver_respuesta', [
            'titulo'    => 'Detalle de Respuesta',
            'respuesta' => $respuesta,
        ]);
    }

    /**
     * Busca un checklist por id y valida que pertenezca a la cuenta activa.
     * Devuelve null si no existe o es de otra cuenta (evita IDOR).
     */
    private function _getChecklist(int $id): ?array
    {
        $checklist = $this->checklistModel->find($id);
        if (!$checklist || (int) $checklist['cuenta_id'] !== (int) session('id_cuenta')) return null;
        return $checklist;
    }
}
