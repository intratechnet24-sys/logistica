<?php

namespace App\Controllers\Stock\Compras;

use App\Controllers\BaseController;
use App\Models\Stock\Compras\SolicitudModel;
use App\Models\Stock\CentroCostoModel;
use App\Models\Stock\ComprasRolModel;
use App\Models\OrdenTrabajoModel;

class Solicitudes extends BaseController
{
    protected SolicitudModel $solicitudModel;
    protected CentroCostoModel $centroModel;
    protected ComprasRolModel $rolModel;
    protected OrdenTrabajoModel $otModel;

    public function __construct()
    {
        $this->solicitudModel = new SolicitudModel();
        $this->centroModel    = new CentroCostoModel();
        $this->rolModel       = new ComprasRolModel();
        $this->otModel        = new OrdenTrabajoModel();
    }

    /**
     * OT propia, abierta/en_ejecucion, para el enganche "Pedir a Compras".
     */
    private function _getOtParaSolicitud(int $idOt): ?array
    {
        $ot = $this->otModel->getUnoConDetalle($idOt, (int) session('id_cuenta'));
        if (!$ot || !in_array($ot['estado'], ['abierta', 'en_ejecucion'], true)) {
            return null;
        }
        return $ot;
    }

    /**
     * [esAdmin, esSolicitante].
     */
    private function _acceso(): array
    {
        $esAdmin = session('rol_activo') === 'administrador';
        if ($esAdmin) {
            return [true, true];
        }
        $esSolicitante = $this->rolModel->tieneRol((int) session('id_usuario'), (int) session('id_cuenta'), 'solicitante');
        return [false, $esSolicitante];
    }

    private function _esDuenoOAdmin(array $solicitud): bool
    {
        [$esAdmin] = $this->_acceso();
        return $esAdmin || (int) $solicitud['id_usuario_solicitante'] === (int) session('id_usuario');
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('stock/compras/solicitudes/index', [
            'titulo'      => 'Solicitudes de Pedido',
            'solicitudes' => $this->solicitudModel->getListado($id_cuenta),
        ]);
    }

    public function nuevo()
    {
        [, $esSolicitante] = $this->_acceso();
        if (!$esSolicitante) {
            return redirect()->to('/stock/compras/solicitudes')->with('error', 'No tenés el rol de solicitante.');
        }

        $id_cuenta = (int) session('id_cuenta');

        $idOt = (int) ($this->request->getGet('id_orden_trabajo') ?: 0);
        $ot   = $idOt ? $this->_getOtParaSolicitud($idOt) : null;

        return view('stock/compras/solicitudes/form', [
            'titulo'    => $ot ? 'Pedir a Compras — OT ' . $ot['numero'] : 'Nueva Solicitud de Pedido',
            'solicitud' => null,
            'centros'   => $this->centroModel->getListado($id_cuenta),
            'numero'    => $this->solicitudModel->generarNumero($id_cuenta),
            'ot'        => $ot,
        ]);
    }

    public function guardar()
    {
        [, $esSolicitante] = $this->_acceso();
        if (!$esSolicitante) {
            return redirect()->to('/stock/compras/solicitudes')->with('error', 'No tenés el rol de solicitante.');
        }

        $id_cuenta  = (int) session('id_cuenta');
        $idCentro   = (int) $this->request->getPost('id_centro_costo');
        $items      = $this->request->getPost('items') ?? [];

        $centro = $this->centroModel->getUno($idCentro, $id_cuenta);
        if (!$centro) {
            return redirect()->back()->withInput()->with('error', 'Elegí un centro de costo válido.');
        }

        $motivo = trim((string) $this->request->getPost('motivo'));
        if ($motivo === '') {
            return redirect()->back()->withInput()->with('error', 'El motivo es obligatorio.');
        }

        $idOt = (int) ($this->request->getPost('id_orden_trabajo') ?: 0);
        $ot   = $idOt ? $this->_getOtParaSolicitud($idOt) : null;
        if ($idOt && !$ot) {
            return redirect()->back()->withInput()->with('error', 'La orden de trabajo no es válida o ya no admite pedidos.');
        }

        $idSolicitud = $this->solicitudModel->crearConItems([
            'id_cuenta'              => $id_cuenta,
            'numero'                 => $this->solicitudModel->generarNumero($id_cuenta),
            'fecha'                  => $this->request->getPost('fecha') ?: date('Y-m-d'),
            'id_usuario_solicitante' => session('id_usuario'),
            'id_centro_costo'        => $idCentro,
            'motivo'                 => $motivo,
            'estado'                 => 'borrador',
            'id_orden_trabajo'       => $ot['id_ot'] ?? null,
        ], $items);

        if (!$idSolicitud) {
            return redirect()->back()->withInput()->with('error', 'Agregá al menos un ítem con artículo o descripción, y cantidad válida.');
        }

        return redirect()->to('/stock/compras/solicitudes/ver/' . $idSolicitud)->with('success', 'Solicitud guardada como borrador.');
    }

    public function ver($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $solicitud = $this->solicitudModel->conItems((int) $id, $id_cuenta);
        if (!$solicitud) {
            return redirect()->to('/stock/compras/solicitudes')->with('error', 'Solicitud no encontrada.');
        }

        return view('stock/compras/solicitudes/ver', [
            'titulo'      => 'Solicitud ' . $solicitud['numero'],
            'solicitud'   => $solicitud,
            'esDuenoOAdmin' => $this->_esDuenoOAdmin($solicitud),
        ]);
    }

    public function editar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $solicitud = $this->solicitudModel->conItems((int) $id, $id_cuenta);
        if (!$solicitud) {
            return redirect()->to('/stock/compras/solicitudes')->with('error', 'Solicitud no encontrada.');
        }
        if ($solicitud['estado'] !== 'borrador' || !$this->_esDuenoOAdmin($solicitud)) {
            return redirect()->to('/stock/compras/solicitudes/ver/' . $id)->with('error', 'No se puede editar esta solicitud.');
        }

        return view('stock/compras/solicitudes/form', [
            'titulo'    => 'Editar Solicitud',
            'solicitud' => $solicitud,
            'centros'   => $this->centroModel->getListado($id_cuenta),
            'numero'    => $solicitud['numero'],
        ]);
    }

    public function actualizar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $solicitud = $this->solicitudModel->getUno((int) $id, $id_cuenta);
        if (!$solicitud) {
            return redirect()->to('/stock/compras/solicitudes')->with('error', 'Solicitud no encontrada.');
        }
        if ($solicitud['estado'] !== 'borrador' || !$this->_esDuenoOAdmin($solicitud)) {
            return redirect()->to('/stock/compras/solicitudes/ver/' . $id)->with('error', 'No se puede editar esta solicitud.');
        }

        $idCentro = (int) $this->request->getPost('id_centro_costo');
        $centro   = $this->centroModel->getUno($idCentro, $id_cuenta);
        if (!$centro) {
            return redirect()->back()->withInput()->with('error', 'Elegí un centro de costo válido.');
        }

        $motivo = trim((string) $this->request->getPost('motivo'));
        if ($motivo === '') {
            return redirect()->back()->withInput()->with('error', 'El motivo es obligatorio.');
        }

        $items = $this->request->getPost('items') ?? [];
        $ok    = $this->solicitudModel->actualizarItems((int) $id, $items);
        if (!$ok) {
            return redirect()->back()->withInput()->with('error', 'Agregá al menos un ítem con artículo o descripción, y cantidad válida.');
        }

        $this->solicitudModel->update($id, [
            'fecha'           => $this->request->getPost('fecha') ?: date('Y-m-d'),
            'id_centro_costo' => $idCentro,
            'motivo'          => $motivo,
        ]);

        return redirect()->to('/stock/compras/solicitudes/ver/' . $id)->with('success', 'Solicitud actualizada.');
    }

    public function enviar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $solicitud = $this->solicitudModel->conItems((int) $id, $id_cuenta);
        if (!$solicitud) {
            return redirect()->to('/stock/compras/solicitudes')->with('error', 'Solicitud no encontrada.');
        }
        if ($solicitud['estado'] !== 'borrador' || !$this->_esDuenoOAdmin($solicitud)) {
            return redirect()->to('/stock/compras/solicitudes/ver/' . $id)->with('error', 'La solicitud no se puede enviar.');
        }
        if (empty($solicitud['items'])) {
            return redirect()->to('/stock/compras/solicitudes/ver/' . $id)->with('error', 'Agregá al menos un ítem antes de enviar.');
        }

        $this->solicitudModel->cambiarEstado((int) $id, 'pendiente');
        return redirect()->to('/stock/compras/solicitudes/ver/' . $id)->with('success', 'Solicitud enviada a aprobación.');
    }

    public function eliminar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $solicitud = $this->solicitudModel->getUno((int) $id, $id_cuenta);
        if (!$solicitud) {
            return redirect()->to('/stock/compras/solicitudes')->with('error', 'Solicitud no encontrada.');
        }
        if ($solicitud['estado'] !== 'borrador' || !$this->_esDuenoOAdmin($solicitud)) {
            return redirect()->to('/stock/compras/solicitudes/ver/' . $id)->with('error', 'La solicitud no se puede eliminar.');
        }

        $this->solicitudModel->delete($id);
        return redirect()->to('/stock/compras/solicitudes')->with('success', 'Solicitud eliminada.');
    }
}
