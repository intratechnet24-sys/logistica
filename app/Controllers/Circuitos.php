<?php

namespace App\Controllers;

use App\Models\CircuitoModel;
use App\Models\ZonaModel;
use App\Models\ClienteModel;
use App\Models\EquipoModel;
use App\Models\ChecklistModel;
use App\Models\RutaModel;
use App\Models\Gva53Model;

class Circuitos extends BaseController
{
    protected $circuitoModel;
    protected $zonaModel;
    protected $clienteModel;
    protected $equipoModel;
    protected $checklistModel;
    protected $rutaModel;
    protected $gva53Model;

    public function __construct()
    {
        $this->circuitoModel  = new CircuitoModel();
        $this->zonaModel      = new ZonaModel();
        $this->clienteModel   = new ClienteModel();
        $this->equipoModel    = new EquipoModel();
        $this->checklistModel = new ChecklistModel();
        $this->rutaModel      = new RutaModel();
        $this->gva53Model     = new Gva53Model();
    }

    public function index()
    {
        $id_cuenta  = (int)session('id_cuenta');
        $id_usuario = (int)session('id_usuario');
        $conductor  = session('rol_activo') === 'conductor';

        $circuitos = [];
        if ($id_cuenta) {
            $circuitos = $conductor
                ? $this->circuitoModel->getListadoPorChofer($id_cuenta, $id_usuario)
                : $this->circuitoModel->getListadoConZona($id_cuenta);
        }

        return view('circuitos/index', [
            'titulo'     => $conductor ? 'Mis Circuitos' : 'Circuitos',
            'circuitos'  => $circuitos,
            'sin_cuenta' => !$id_cuenta,
            'solo_ver'   => $conductor,
        ]);
    }

    public function nuevo()
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/circuitos')->with('error', 'Los conductores no pueden crear circuitos.');
        }
        $id_cuenta = (int)session('id_cuenta');
        if (!$id_cuenta) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa antes de continuar.');
        }
        return view('circuitos/form', [
            'titulo'        => 'Nuevo Circuito',
            'circuito'      => null,
            'zonas'         => $this->zonaModel->getListado($id_cuenta),
            'vehiculos'     => $this->equipoModel->getEquiposActivos($id_cuenta),
            'choferes'      => $this->getChoferes($id_cuenta),
            'clientes'      => $this->clienteModel->getParaCircuito($id_cuenta),
            'ids_asignados' => [],
        ]);
    }

    public function guardar()
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/circuitos')->with('error', 'Los conductores no pueden crear circuitos.');
        }
        $id_cuenta = (int)session('id_cuenta');
        if (!$id_cuenta) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa antes de continuar.');
        }

        if (!$this->validate([
            'nro_circuito' => 'required|max_length[30]',
            'zona_id'      => 'required|integer',
        ])) {
            return view('circuitos/form', [
                'titulo'        => 'Nuevo Circuito',
                'circuito'      => null,
                'zonas'         => $this->zonaModel->getListado($id_cuenta),
                'vehiculos'     => $this->equipoModel->getEquiposActivos($id_cuenta),
                'choferes'      => $this->getChoferes($id_cuenta),
                'clientes'      => $this->clienteModel->getParaCircuito($id_cuenta),
                'ids_asignados' => $this->request->getPost('cliente_ids') ?? [],
                'validation'    => $this->validator,
            ]);
        }

        $id = $this->circuitoModel->insert([
            'cuenta_id'    => $id_cuenta,
            'nro_circuito' => $this->request->getPost('nro_circuito'),
            'descripcion'  => $this->request->getPost('descripcion'),
            'zona_id'      => $this->request->getPost('zona_id'),
            'vehiculo_id'  => $this->request->getPost('vehiculo_id') ?: null,
            'chofer_id'    => $this->request->getPost('chofer_id') ?: null,
        ]);

        $cliente_ids = $this->request->getPost('cliente_ids') ?? [];
        if ($cliente_ids) {
            $this->circuitoModel->sincronizarClientes((int)$id, $cliente_ids);
        }

        return redirect()->to('/circuitos')->with('success', 'Circuito registrado correctamente.');
    }

    public function editar($id)
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/circuitos')->with('error', 'Los conductores no pueden editar circuitos.');
        }
        $id_cuenta = (int)session('id_cuenta');
        if (!$id_cuenta) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa antes de continuar.');
        }

        $circuito = $this->_getCircuito((int) $id);
        if (!$circuito) {
            return redirect()->to('/circuitos')->with('error', 'Circuito no encontrado.');
        }

        $ids_asignados = array_column(
            $this->circuitoModel->getClientesDelCircuito((int)$id),
            'cliente_id'
        );

        return view('circuitos/form', [
            'titulo'        => 'Editar Circuito',
            'circuito'      => $circuito,
            'zonas'         => $this->zonaModel->getListado($id_cuenta),
            'vehiculos'     => $this->equipoModel->getEquiposActivos($id_cuenta),
            'choferes'      => $this->getChoferes($id_cuenta),
            'clientes'      => $this->clienteModel->getParaCircuito($id_cuenta),
            'ids_asignados' => $ids_asignados,
        ]);
    }

    public function actualizar($id)
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/circuitos')->with('error', 'Los conductores no pueden editar circuitos.');
        }
        $id_cuenta = (int)session('id_cuenta');
        if (!$id_cuenta) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa antes de continuar.');
        }

        $circuito = $this->_getCircuito((int) $id);
        if (!$circuito) {
            return redirect()->to('/circuitos')->with('error', 'Circuito no encontrado.');
        }

        if (!$this->validate([
            'nro_circuito' => 'required|max_length[30]',
            'zona_id'      => 'required|integer',
        ])) {
            return view('circuitos/form', [
                'titulo'        => 'Editar Circuito',
                'circuito'      => $circuito,
                'zonas'         => $this->zonaModel->getListado($id_cuenta),
                'vehiculos'     => $this->equipoModel->getEquiposActivos($id_cuenta),
                'choferes'      => $this->getChoferes($id_cuenta),
                'clientes'      => $this->clienteModel->getParaCircuito($id_cuenta),
                'ids_asignados' => $this->request->getPost('cliente_ids') ?? [],
                'validation'    => $this->validator,
            ]);
        }

        $this->circuitoModel->update($id, [
            'nro_circuito' => $this->request->getPost('nro_circuito'),
            'descripcion'  => $this->request->getPost('descripcion'),
            'zona_id'      => $this->request->getPost('zona_id'),
            'vehiculo_id'  => $this->request->getPost('vehiculo_id') ?: null,
            'chofer_id'    => $this->request->getPost('chofer_id') ?: null,
        ]);

        $this->circuitoModel->sincronizarClientes((int)$id, $this->request->getPost('cliente_ids') ?? []);

        return redirect()->to('/circuitos')->with('success', 'Circuito actualizado correctamente.');
    }

    public function eliminar($id)
    {
        if (session('rol_activo') === 'conductor') {
            return redirect()->to('/circuitos')->with('error', 'Los conductores no pueden eliminar circuitos.');
        }
        if (!$this->_getCircuito((int) $id)) {
            return redirect()->to('/circuitos')->with('error', 'Circuito no encontrado.');
        }
        db_connect()->table('circuito_clientes')->where('circuito_id', $id)->delete();
        $this->circuitoModel->delete($id);
        return redirect()->to('/circuitos')->with('success', 'Circuito eliminado.');
    }

    public function ver($id)
    {
        $circuito = $this->_getCircuito((int) $id);
        if (!$circuito) {
            return redirect()->to('/circuitos')->with('error', 'Circuito no encontrado.');
        }

        if (session('rol_activo') === 'conductor' && (int)$circuito['chofer_id'] !== (int)session('id_usuario')) {
            return redirect()->to('/circuitos')->with('error', 'No tenés acceso a ese circuito.');
        }

        $id_usuario        = (int)session('id_usuario');
        $clientes          = $this->circuitoModel->getClientesDelCircuito((int)$id);
        $comprasHabilitadas = !in_array('clientes_compras', session('modulos_deshabilitados') ?? []);
        $desdeCompras       = date('Y-m-d', strtotime('-30 days'));
        foreach ($clientes as &$c) {
            $c['ultimas_compras'] = [];
            if ($comprasHabilitadas && !empty($c['cod_cliente'])) {
                $c['ultimas_compras'] = $this->gva53Model->getResumenPorArticulo((int)$circuito['cuenta_id'], $c['cod_cliente'], $desdeCompras);
            }
        }
        unset($c);
        $zona              = $this->zonaModel->find($circuito['zona_id']);
        $equipo            = !empty($circuito['vehiculo_id']) ? $this->equipoModel->find($circuito['vehiculo_id']) : null;
        $checklists_equipo = !empty($circuito['vehiculo_id'])
            ? $this->checklistModel->getChecklistsDeEquipo((int)$circuito['vehiculo_id'])
            : [];
        $ruta_activa       = $this->rutaModel->getRutaActiva((int)$id, $id_usuario);
        $visitas_map       = $ruta_activa
            ? $this->rutaModel->getVisitasMap((int)$ruta_activa['id_ruta'])
            : [];

        return view('circuitos/ver', [
            'titulo'           => 'Circuito ' . esc($circuito['nro_circuito']),
            'circuito'         => $circuito,
            'zona'             => $zona,
            'clientes'         => $clientes,
            'equipo'           => $equipo,
            'checklists_equipo'=> $checklists_equipo,
            'ruta_activa'      => $ruta_activa,
            'visitas_map'      => $visitas_map,
            'clientes_json'    => json_encode(array_values(array_filter($clientes, fn($c) => $c['lat'] && $c['lng']))),
        ]);
    }

    /**
     * Busca un circuito por id y valida que pertenezca a la cuenta activa.
     * Devuelve null si no existe o es de otra cuenta (evita IDOR).
     */
    private function _getCircuito(int $id): ?array
    {
        $circuito = $this->circuitoModel->find($id);
        if (!$circuito || (int) $circuito['cuenta_id'] !== (int) session('id_cuenta')) return null;
        return $circuito;
    }

    private function getChoferes(int $id_cuenta): array
    {
        return db_connect()
            ->table('cuenta_usuarios cu')
            ->select('u.id_usuario, u.nombre, u.apellido')
            ->join('usuarios u', 'u.id_usuario = cu.id_usuario')
            ->where('cu.id_cuenta', $id_cuenta)
            ->where('cu.rol', 'conductor')
            ->orderBy('u.nombre', 'ASC')
            ->get()->getResultArray();
    }
}
