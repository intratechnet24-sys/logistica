<?php

namespace App\Controllers\Configuracion;

use App\Controllers\BaseController;
use App\Models\RosterModel;

class Rosters extends BaseController
{
    protected RosterModel $rosterModel;

    public function __construct()
    {
        $this->rosterModel = new RosterModel();
    }

    public function index()
    {
        return view('configuracion/rosters/index', [
            'titulo'  => 'Rosters',
            'rosters' => $this->rosterModel->getListado((int) session('id_cuenta')),
        ]);
    }

    public function nuevo()
    {
        return view('configuracion/rosters/form', [
            'titulo' => 'Nuevo Roster',
            'roster' => null,
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');
        [$datos, $error] = $this->_datosDelPost($id_cuenta);
        if ($error) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $this->rosterModel->insert($datos);
        return redirect()->to('/configuracion/rosters')->with('success', 'Roster creado correctamente.');
    }

    public function editar($id)
    {
        $roster = $this->rosterModel->getUno((int) $id, (int) session('id_cuenta'));
        if (!$roster) return redirect()->to('/configuracion/rosters')->with('error', 'Roster no encontrado.');

        return view('configuracion/rosters/form', [
            'titulo' => 'Editar Roster',
            'roster' => $roster,
        ]);
    }

    public function actualizar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $roster    = $this->rosterModel->getUno((int) $id, $id_cuenta);
        if (!$roster) return redirect()->to('/configuracion/rosters')->with('error', 'Roster no encontrado.');

        [$datos, $error] = $this->_datosDelPost($id_cuenta);
        if ($error) {
            return redirect()->back()->withInput()->with('error', $error);
        }
        unset($datos['id_cuenta'], $datos['codigo']); // el código no se edita, forma la clave uq_roster

        $this->rosterModel->update($id, $datos);
        return redirect()->to('/configuracion/rosters')->with('success', 'Roster actualizado correctamente.');
    }

    public function eliminar($id)
    {
        $roster = $this->rosterModel->getUno((int) $id, (int) session('id_cuenta'));
        if ($roster) {
            $this->rosterModel->update($id, ['activo' => 0]);
        }
        return redirect()->to('/configuracion/rosters')->with('success', 'Roster desactivado.');
    }

    /**
     * Arma y valida el array a guardar según el modo elegido — mismas
     * reglas que el CHECK chk_roster_modo de la base, para dar un mensaje
     * claro en vez de un 500.
     */
    private function _datosDelPost(int $id_cuenta): array
    {
        $modo = (string) $this->request->getPost('modo');
        $codigo = trim((string) $this->request->getPost('codigo'));
        $descripcion = $this->request->getPost('descripcion');

        if ($codigo === '') {
            return [[], 'El código es obligatorio.'];
        }

        if ($modo === 'ciclo') {
            $diasTrabajo  = (int) $this->request->getPost('dias_trabajo');
            $diasDescanso = (int) $this->request->getPost('dias_descanso');
            $inicioCiclo  = $this->request->getPost('inicio_ciclo');
            if ($diasTrabajo <= 0 || $diasDescanso < 0 || !$inicioCiclo) {
                return [[], 'Para modo ciclo completá días de trabajo (>0), días de descanso y fecha de inicio de ciclo.'];
            }
            return [[
                'id_cuenta' => $id_cuenta, 'codigo' => $codigo, 'descripcion' => $descripcion,
                'modo' => 'ciclo', 'dias_trabajo' => $diasTrabajo, 'dias_descanso' => $diasDescanso,
                'inicio_ciclo' => $inicioCiclo, 'dias_semana' => null, 'activo' => 1,
            ], null];
        }

        if ($modo === 'semanal') {
            $diasSemana = (string) $this->request->getPost('dias_semana');
            if (!preg_match('/^[01]{7}$/', $diasSemana)) {
                return [[], 'Para modo semanal elegí al menos los 7 días (trabajo/descanso).'];
            }
            return [[
                'id_cuenta' => $id_cuenta, 'codigo' => $codigo, 'descripcion' => $descripcion,
                'modo' => 'semanal', 'dias_trabajo' => null, 'dias_descanso' => null,
                'inicio_ciclo' => null, 'dias_semana' => $diasSemana, 'activo' => 1,
            ], null];
        }

        return [[], 'Elegí un modo válido (ciclo o semanal).'];
    }
}
