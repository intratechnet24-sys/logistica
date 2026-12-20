<?php

namespace App\Controllers\Stock\Compras;

use App\Controllers\BaseController;
use App\Models\Stock\Compras\CotizacionModel;
use App\Models\Stock\Compras\SolicitudModel;
use App\Models\ProveedorModel;
use App\Models\Stock\ComprasRolModel;

class Comparativo extends BaseController
{
    protected CotizacionModel $cotizacionModel;
    protected SolicitudModel $solicitudModel;
    protected ProveedorModel $proveedorModel;
    protected ComprasRolModel $rolModel;

    public function __construct()
    {
        $this->cotizacionModel = new CotizacionModel();
        $this->solicitudModel  = new SolicitudModel();
        $this->proveedorModel  = new ProveedorModel();
        $this->rolModel        = new ComprasRolModel();
    }

    private function _acceso(): bool
    {
        if (session('rol_activo') === 'administrador') return true;
        return $this->rolModel->tieneRol((int) session('id_usuario'), (int) session('id_cuenta'), 'compras');
    }

    public function index($idSolicitud)
    {
        if (!$this->_acceso()) {
            return redirect()->to('/')->with('error', 'No tenés el rol de compras.');
        }

        $id_cuenta = (int) session('id_cuenta');
        $solicitud = $this->solicitudModel->conItems((int) $idSolicitud, $id_cuenta);
        if (!$solicitud || $solicitud['estado'] !== 'aprobada') {
            return redirect()->to('/stock/compras/solicitudes')->with('error', 'La solicitud no está aprobada o no existe.');
        }

        $cotizaciones = $this->cotizacionModel->getPorSolicitud((int) $idSolicitud);
        foreach ($cotizaciones as &$c) {
            $c['items'] = $this->cotizacionModel->getItems((int) $c['id_cotizacion']);
        }
        unset($c);

        return view('stock/compras/comparativo/index', [
            'titulo'       => 'Comparativo — Solicitud ' . $solicitud['numero'],
            'solicitud'    => $solicitud,
            'cotizaciones' => $cotizaciones,
            'proveedores'  => $this->proveedorModel->getListado($id_cuenta),
        ]);
    }

    public function guardar($idSolicitud)
    {
        if (!$this->_acceso()) {
            return redirect()->to('/')->with('error', 'No tenés el rol de compras.');
        }

        $id_cuenta = (int) session('id_cuenta');
        $solicitud = $this->solicitudModel->conItems((int) $idSolicitud, $id_cuenta);
        if (!$solicitud || $solicitud['estado'] !== 'aprobada') {
            return redirect()->to('/stock/compras/solicitudes')->with('error', 'La solicitud no está aprobada o no existe.');
        }

        $idProveedor = (int) $this->request->getPost('id_proveedor');
        $proveedor   = $this->proveedorModel->getUno($idProveedor, $id_cuenta);
        if (!$proveedor) {
            return redirect()->back()->withInput()->with('error', 'Elegí un proveedor válido.');
        }

        $precios = $this->request->getPost('precio') ?? [];
        $items   = [];
        foreach ($solicitud['items'] as $it) {
            $precio = $precios[$it['id_solicitud_item']] ?? null;
            if ($precio !== null && $precio !== '') {
                $items[] = ['id_solicitud_item' => $it['id_solicitud_item'], 'precio_unitario' => $precio];
            }
        }

        $idCotizacion = $this->cotizacionModel->crearConItems([
            'id_solicitud'          => $idSolicitud,
            'id_proveedor'          => $idProveedor,
            'fecha'                 => $this->request->getPost('fecha') ?: date('Y-m-d'),
            'plazo_entrega_dias'    => $this->request->getPost('plazo_entrega_dias') ?: null,
            'observaciones_calidad' => $this->request->getPost('observaciones_calidad'),
        ], $items);

        if (!$idCotizacion) {
            return redirect()->back()->withInput()->with('error', 'Cargá el precio de al menos un ítem.');
        }

        return redirect()->to('/stock/compras/comparativo/' . $idSolicitud)->with('success', 'Cotización agregada.');
    }

    public function elegir($idCotizacion)
    {
        if (!$this->_acceso()) {
            return redirect()->to('/')->with('error', 'No tenés el rol de compras.');
        }

        $id_cuenta  = (int) session('id_cuenta');
        $cotizacion = $this->cotizacionModel->getUna((int) $idCotizacion);
        $solicitud  = $cotizacion ? $this->solicitudModel->getUno((int) $cotizacion['id_solicitud'], $id_cuenta) : null;
        if (!$cotizacion || !$solicitud) {
            return redirect()->to('/stock/compras/solicitudes')->with('error', 'Cotización no encontrada.');
        }

        $this->cotizacionModel->marcarElegida((int) $idCotizacion, (int) $cotizacion['id_solicitud']);
        return redirect()->to('/stock/compras/comparativo/' . $cotizacion['id_solicitud'])->with('success', 'Cotización elegida.');
    }
}
