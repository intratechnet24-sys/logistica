<?php

namespace App\Controllers;

use App\Models\ServicioModel;
use App\Models\EquipoModel;

class Servicios extends BaseController
{
    private ServicioModel $servicioModel;
    private EquipoModel   $equipoModel;

    public function __construct()
    {
        $this->servicioModel = new ServicioModel();
        $this->equipoModel   = new EquipoModel();
    }

    // ── Listado ───────────────────────────────────────────────────────────────
    public function index()
    {
        $id_cuenta = session('id_cuenta');
        return view('servicios/index', [
            'titulo'   => 'Servicios de Vehículos',
            'servicios'=> $this->servicioModel->getServiciosDeCuenta($id_cuenta),
        ]);
    }

    // ── Nuevo ─────────────────────────────────────────────────────────────────
    public function nuevo($id_equipo = null)
    {
        $id_cuenta = session('id_cuenta');
        return view('servicios/form', [
            'titulo'    => 'Nuevo Servicio',
            'servicio'  => null,
            'equipos'   => $this->equipoModel->getEquiposActivos($id_cuenta),
            'id_equipo' => (int)($id_equipo ?? 0),
        ]);
    }

    // ── Guardar ───────────────────────────────────────────────────────────────
    public function guardar()
    {
        $id_cuenta = session('id_cuenta');
        $p         = $this->request->getPost();
        $tipo      = $p['tipo'];

        $equipo = $this->equipoModel->find((int) $p['id_equipo']);
        if (!$equipo || (int) $equipo['id_cuenta'] !== (int) $id_cuenta) {
            return redirect()->to('servicios')->with('error', 'Equipo no encontrado.');
        }

        $data = [
            'id_equipo'    => (int)$p['id_equipo'],
            'id_cuenta'    => $id_cuenta,
            'id_proveedor' => !empty($p['id_proveedor']) ? (int)$p['id_proveedor'] : null,
            'descripcion'  => trim($p['descripcion']),
            'tipo'         => $tipo,
            'intervalo'    => (float)str_replace(',', '.', $p['intervalo']),
            'lectura_base_num'   => null,
            'lectura_base_fecha' => null,
        ];

        if ($tipo === 'fecha') {
            $data['lectura_base_fecha']   = $p['lectura_base_fecha'];
            $data['lectura_actual_fecha'] = $p['lectura_base_fecha'];
        } else {
            $data['lectura_base_num']   = (float)str_replace(',', '.', $p['lectura_base_num']);
            $data['lectura_actual_num'] = $data['lectura_base_num'];
        }

        $data['estado'] = $this->servicioModel->calcularEstado($data);
        $this->servicioModel->save($data);

        return redirect()->to('servicios')->with('success', 'Servicio registrado correctamente.');
    }

    // ── Editar ────────────────────────────────────────────────────────────────
    public function editar($id)
    {
        $servicio = $this->_getServicio((int)$id);
        if (!$servicio) {
            return redirect()->to('servicios')->with('error', 'Servicio no encontrado.');
        }

        $id_cuenta = session('id_cuenta');
        return view('servicios/form', [
            'titulo'    => 'Editar Servicio',
            'servicio'  => $servicio,
            'equipos'   => $this->equipoModel->getEquiposActivos($id_cuenta),
            'id_equipo' => (int)$servicio['id_equipo'],
        ]);
    }

    // ── Actualizar ────────────────────────────────────────────────────────────
    public function actualizar($id)
    {
        $servicio = $this->_getServicio((int)$id);
        if (!$servicio) {
            return redirect()->to('servicios')->with('error', 'Servicio no encontrado.');
        }

        $p    = $this->request->getPost();
        $tipo = $p['tipo'];

        $equipo = $this->equipoModel->find((int) $p['id_equipo']);
        if (!$equipo || (int) $equipo['id_cuenta'] !== (int) session('id_cuenta')) {
            return redirect()->to('servicios')->with('error', 'Equipo no encontrado.');
        }

        $data = [
            'id_equipo'          => (int)$p['id_equipo'],
            'id_proveedor'       => !empty($p['id_proveedor']) ? (int)$p['id_proveedor'] : null,
            'descripcion'        => trim($p['descripcion']),
            'tipo'               => $tipo,
            'intervalo'          => (float)str_replace(',', '.', $p['intervalo']),
            'lectura_base_num'   => null,
            'lectura_base_fecha' => null,
            // Preserve existing readings
            'lectura_actual_num'   => $servicio['lectura_actual_num'],
            'lectura_actual_fecha' => $servicio['lectura_actual_fecha'],
        ];

        if ($tipo === 'fecha') {
            $data['lectura_base_fecha'] = $p['lectura_base_fecha'];
        } else {
            $data['lectura_base_num'] = (float)str_replace(',', '.', $p['lectura_base_num']);
        }

        // Validar que lectura inicial no sea menor a lectura actual registrada
        if ($tipo === 'fecha') {
            $actual = $servicio['lectura_actual_fecha'];
            if ($actual && !empty($data['lectura_base_fecha']) && $data['lectura_base_fecha'] < $actual) {
                return redirect()->back()->withInput()
                    ->with('error', 'La fecha inicial no puede ser anterior a la lectura actual registrada (' . date('d/m/Y', strtotime($actual)) . ').');
            }
        } else {
            $actual = (float)($servicio['lectura_actual_num'] ?? 0);
            if ($actual > 0 && $data['lectura_base_num'] < $actual) {
                $unidad = $tipo === 'kilometros' ? 'km' : 'hs';
                return redirect()->back()->withInput()
                    ->with('error', 'La lectura inicial no puede ser menor a la lectura actual registrada (' . number_format($actual, 0, ',', '.') . ' ' . $unidad . ').');
            }
        }

        $data['estado'] = $this->servicioModel->calcularEstado(array_merge($servicio, $data));
        $this->servicioModel->update($id, $data);

        return redirect()->to('servicios')->with('success', 'Servicio actualizado correctamente.');
    }

    // ── Eliminar ──────────────────────────────────────────────────────────────
    public function eliminar($id)
    {
        $servicio = $this->_getServicio((int)$id);
        if ($servicio) {
            $this->servicioModel->delete($id);
        }
        return redirect()->to('servicios')->with('success', 'Servicio eliminado.');
    }

    // ── AJAX: servicios por tipo ───────────────────────────────────────────────
    /**
     * GET servicios/por-tipo?tipo=kilometros
     * Retorna JSON con los servicios del tipo solicitado para la cuenta activa.
     */
    public function porTipo()
    {
        $tipo      = $this->request->getGet('tipo');
        $id_cuenta = session('id_cuenta');

        if (!in_array($tipo, ['fecha', 'horas', 'kilometros'])) {
            return $this->response->setJSON([]);
        }

        $servicios = $this->servicioModel->getServiciosPorTipo($id_cuenta, $tipo);
        foreach ($servicios as &$s) {
            $s['proximo_calculado'] = $this->servicioModel->calcularProximo($s);
            $s['estado_calculado']  = $this->servicioModel->calcularEstado($s);
        }

        return $this->response->setJSON($servicios);
    }

    // ── Guardar lectura (POST) ─────────────────────────────────────────────────
    /**
     * POST servicios/guardar-lectura
     * Actualiza lectura_actual en los servicios seleccionados y recalcula estado.
     */
    public function guardarLectura()
    {
        $id_cuenta = (int)session('id_cuenta');
        $tipo      = $this->request->getPost('tipo');
        $valor     = trim($this->request->getPost('lectura_valor') ?? '');
        $ids       = $this->request->getPost('ids') ?? [];

        if (!in_array($tipo, ['fecha', 'horas', 'kilometros'])) {
            return redirect()->to('servicios')->with('error', 'Tipo de lectura inválido.');
        }
        if (empty($ids)) {
            return redirect()->to('servicios')->with('error', 'Seleccioná al menos un servicio para actualizar.');
        }
        if ($valor === '') {
            return redirect()->to('servicios')->with('error', 'Ingresá el valor de la lectura.');
        }

        $errores      = [];
        $actualizados = 0;

        foreach ((array)$ids as $id) {
            $s = $this->servicioModel->find((int)$id);
            if (!$s || (int)$s['id_cuenta'] !== $id_cuenta) continue;

            // Validar coincidencia de unidad
            if ($s['tipo'] !== $tipo) {
                $unidades = ['fecha' => 'fecha', 'kilometros' => 'km', 'horas' => 'hs'];
                $errores[] = "«{$s['descripcion']}» usa {$unidades[$s['tipo']]}, no {$unidades[$tipo]}.";
                continue;
            }

            $update = [
                'lectura_actual_num'   => null,
                'lectura_actual_fecha' => null,
            ];

            if ($tipo === 'fecha') {
                $update['lectura_actual_fecha'] = $valor;
            } else {
                $update['lectura_actual_num'] = (float)str_replace(',', '.', $valor);
            }

            $nuevoEstado        = $this->servicioModel->calcularEstado(array_merge($s, $update));
            $update['estado']   = $nuevoEstado;

            // Si vuelve de vencido a otro estado, resetear el flag para que la
            // corrida diaria de alertas (EnviarAlertas) pueda volver a avisar si
            // el servicio vence de nuevo más adelante.
            if ($s['estado'] === 'vencido' && $nuevoEstado !== 'vencido') {
                $update['email_vencido_enviado'] = null;
            }

            $this->servicioModel->update((int)$id, $update);
            $actualizados++;
        }

        $msg = "Lectura cargada en {$actualizados} servicio(s).";
        if ($errores) {
            $msg .= ' ⚠ ' . implode(' | ', $errores);
        }

        return redirect()->to('servicios')->with($errores ? 'error' : 'success', $msg);
    }

    // ── Helpers privados ──────────────────────────────────────────────────────

    private function _getServicio(int $id): ?array
    {
        $row = db_connect()->table('servicios s')
            ->select('s.*, p.razon_social AS proveedor_nombre')
            ->join('proveedores p', 'p.id_proveedor = s.id_proveedor', 'left')
            ->where('s.id_servicio', $id)
            ->get()->getRowArray();

        if (!$row || (int)$row['id_cuenta'] !== (int)session('id_cuenta')) return null;
        return $row;
    }
}
