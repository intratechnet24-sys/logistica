<?php

namespace App\Controllers\Stock\Compras;

use App\Controllers\BaseController;
use App\Models\Stock\Compras\OrdenCompraModel;
use App\Models\Stock\Compras\CotizacionModel;
use App\Models\Stock\Compras\ApropiacionSetupModel;
use App\Models\Stock\Compras\ApropiacionModel;
use App\Models\Stock\Compras\SolicitudModel;
use App\Models\ProveedorModel;
use App\Models\Stock\CentroCostoModel;
use App\Models\Stock\AlmacenModel;
use App\Models\Stock\ProductoModel;
use App\Models\Stock\ComprasRolModel;

class OrdenesCompra extends BaseController
{
    protected OrdenCompraModel $ocModel;
    protected CotizacionModel $cotizacionModel;
    protected ApropiacionSetupModel $setupModel;
    protected ApropiacionModel $apropModel;
    protected SolicitudModel $solicitudModel;
    protected ProveedorModel $proveedorModel;
    protected CentroCostoModel $centroModel;
    protected AlmacenModel $almacenModel;
    protected ProductoModel $productoModel;
    protected ComprasRolModel $rolModel;

    public function __construct()
    {
        $this->ocModel         = new OrdenCompraModel();
        $this->cotizacionModel = new CotizacionModel();
        $this->setupModel      = new ApropiacionSetupModel();
        $this->apropModel      = new ApropiacionModel();
        $this->solicitudModel  = new SolicitudModel();
        $this->proveedorModel  = new ProveedorModel();
        $this->centroModel     = new CentroCostoModel();
        $this->almacenModel    = new AlmacenModel();
        $this->productoModel   = new ProductoModel();
        $this->rolModel        = new ComprasRolModel();
    }

    private function _acceso(): bool
    {
        if (session('rol_activo') === 'administrador') return true;
        return $this->rolModel->tieneRol((int) session('id_usuario'), (int) session('id_cuenta'), 'compras');
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('stock/compras/oc/index', [
            'titulo'  => 'Órdenes de Compra',
            'ordenes' => $this->ocModel->getListado($id_cuenta),
        ]);
    }

    /**
     * Propuesta de apropiación para un producto (regla 23-24): por
     * artículo, si no por categoría, si no 100% al centro de costo de la
     * solicitud. Si el centro propuesto tiene subauxiliares, no se
     * autocompleta (el usuario elige uno a mano).
     */
    private function _apropiacionPropuesta(?int $idProducto, int $id_cuenta, int $idCentroSolicitud): array
    {
        if ($idProducto) {
            $producto = $this->productoModel->getUno($idProducto, $id_cuenta);
            $setup    = $this->setupModel->getParaProducto($idProducto, $producto['id_categoria'] ?? null, $id_cuenta);
            if (!empty($setup['filas'])) {
                return array_map(fn ($f) => [
                    'id_centro_costo' => (int) $f['id_centro_costo'],
                    'porcentaje'      => (float) $f['porcentaje'],
                    'origen'          => $setup['origen'],
                ], $setup['filas']);
            }
        }

        $hijos = $this->centroModel->getHijos($idCentroSolicitud);
        if (!empty($hijos)) {
            return []; // auxiliar con subauxiliares: el usuario tiene que elegir uno a mano
        }

        return [['id_centro_costo' => $idCentroSolicitud, 'porcentaje' => 100, 'origen' => 'solicitud']];
    }

    public function nuevo($idSolicitud)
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
        $elegida      = null;
        $preciosPorItem = [];
        foreach ($cotizaciones as $c) {
            if ($c['elegida']) {
                $elegida = $c;
                foreach ($this->cotizacionModel->getItems((int) $c['id_cotizacion']) as $it) {
                    $preciosPorItem[(int) $it['id_solicitud_item']] = $it['precio_unitario'];
                }
            }
        }

        $itemsForm = [];
        foreach ($solicitud['items'] as $it) {
            $itemsForm[] = $it + [
                'precio_unitario' => $preciosPorItem[$it['id_solicitud_item']] ?? '',
                'apropiaciones'   => $this->_apropiacionPropuesta($it['id_producto'] ? (int) $it['id_producto'] : null, $id_cuenta, (int) $solicitud['id_centro_costo']),
            ];
        }

        return view('stock/compras/oc/nuevo', [
            'titulo'      => 'Nueva Orden de Compra — Solicitud ' . $solicitud['numero'],
            'solicitud'   => $solicitud,
            'itemsForm'   => $itemsForm,
            'proveedorElegido' => $elegida ? (int) $elegida['id_proveedor'] : null,
            'idCotizacionElegida' => $elegida ? (int) $elegida['id_cotizacion'] : null,
            'proveedores' => $this->proveedorModel->getListado($id_cuenta),
            'centros'     => $this->centroModel->getListado($id_cuenta),
            'almacenes'   => $this->almacenModel->getListado($id_cuenta, true),
            'numero'      => $this->ocModel->generarNumero($id_cuenta),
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
        if (!$this->proveedorModel->legajoCompleto($idProveedor, $id_cuenta)) {
            return redirect()->back()->withInput()->with('error', 'No se puede emitir la OC: el proveedor no tiene el legajo documental completo.');
        }

        $idCentro = (int) $this->request->getPost('id_centro_costo');
        if (!$this->centroModel->getUno($idCentro, $id_cuenta)) {
            return redirect()->back()->withInput()->with('error', 'Elegí un centro de costo válido.');
        }
        $idAlmacen = (int) $this->request->getPost('id_almacen_entrega');
        if (!$this->almacenModel->getUno($idAlmacen, $id_cuenta)) {
            return redirect()->back()->withInput()->with('error', 'Elegí un almacén de entrega válido.');
        }

        $itemsPost = $this->request->getPost('items') ?? [];
        $itemsPorSolItem = [];
        foreach ($solicitud['items'] as $it) {
            $itemsPorSolItem[(int) $it['id_solicitud_item']] = $it;
        }

        $items = [];
        foreach ($itemsPost as $i) {
            $idSolItem = (int) ($i['id_solicitud_item'] ?? 0);
            if (!isset($itemsPorSolItem[$idSolItem])) continue;
            $cantidad = (float) ($i['cantidad'] ?? 0);
            $precio   = (float) ($i['precio_unitario'] ?? -1);
            if ($cantidad <= 0 || $precio < 0) continue;

            $apropiaciones = [];
            foreach (($i['apropiacion_centro'] ?? []) as $k => $idCentroAprop) {
                $pct = (float) ($i['apropiacion_pct'][$k] ?? 0);
                if ((int) $idCentroAprop > 0 && $pct > 0) {
                    $apropiaciones[] = ['id_centro_costo' => (int) $idCentroAprop, 'porcentaje' => $pct, 'origen' => $i['apropiacion_origen'][$k] ?? 'manual'];
                }
            }

            $solItem = $itemsPorSolItem[$idSolItem];
            $items[] = [
                'id_solicitud_item' => $idSolItem,
                'id_producto'       => $solItem['id_producto'],
                'descripcion'       => $solItem['descripcion'],
                'cantidad'          => $cantidad,
                'precio_unitario'   => $precio,
                'apropiaciones'     => $apropiaciones,
                'id_orden_trabajo'  => $solicitud['id_orden_trabajo'] ?? null,
            ];
        }

        $idOc = $this->ocModel->crearConItems([
            'id_cuenta'          => $id_cuenta,
            'numero'             => $this->ocModel->generarNumero($id_cuenta),
            'fecha'              => $this->request->getPost('fecha') ?: date('Y-m-d'),
            'id_proveedor'       => $idProveedor,
            'id_solicitud'       => $idSolicitud,
            'id_cotizacion'      => $this->request->getPost('id_cotizacion') ?: null,
            'id_centro_costo'    => $idCentro,
            'id_almacen_entrega' => $idAlmacen,
            'condicion_pago'     => $this->request->getPost('condicion_pago') ?: $proveedor['condicion_pago'],
            'estado'             => 'emitida',
            'id_usuario'         => session('id_usuario'),
        ], $items);

        if (!$idOc) {
            return redirect()->back()->withInput()->with('error', 'Cargá al menos un ítem con cantidad y precio válidos.');
        }

        return redirect()->to('/stock/compras/oc/ver/' . $idOc)->with('success', 'Orden de Compra emitida correctamente.');
    }

    public function ver($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $oc = $this->ocModel->conItems((int) $id, $id_cuenta);
        if (!$oc) {
            return redirect()->to('/stock/compras/oc')->with('error', 'Orden de Compra no encontrada.');
        }

        foreach ($oc['items'] as &$it) {
            $it['apropiaciones'] = $this->apropModel->getDeItem((int) $it['id_oc_item']);
        }
        unset($it);

        return view('stock/compras/oc/ver', [
            'titulo'   => 'Orden de Compra ' . $oc['numero'],
            'oc'       => $oc,
            'estadoApropiacion' => $this->ocModel->estadoApropiacion((int) $id),
            'centros'  => $this->centroModel->getListado($id_cuenta),
            'recepciones' => $this->ocModel->getRecepciones((int) $id),
            'puedeAnular' => $oc['estado'] !== 'anulada' && !$this->ocModel->tieneRecepcionesConfirmadas((int) $id),
        ]);
    }

    public function imprimir($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $oc = $this->ocModel->conItems((int) $id, $id_cuenta);
        if (!$oc) {
            return redirect()->to('/stock/compras/oc')->with('error', 'Orden de Compra no encontrada.');
        }

        if ($oc['estado'] === 'emitida') {
            $this->ocModel->cambiarEstado((int) $id, 'enviada');
            $oc['estado'] = 'enviada';
        }

        return view('stock/compras/oc/imprimir', ['oc' => $oc]);
    }

    public function anular($id)
    {
        if (!$this->_acceso()) {
            return redirect()->to('/')->with('error', 'No tenés el rol de compras.');
        }

        $id_cuenta = (int) session('id_cuenta');
        $oc = $this->ocModel->getUno((int) $id, $id_cuenta);
        if (!$oc || $oc['estado'] === 'anulada') {
            return redirect()->to('/stock/compras/oc')->with('error', 'La OC no se puede anular.');
        }
        if ($this->ocModel->tieneRecepcionesConfirmadas((int) $id)) {
            return redirect()->to('/stock/compras/oc/ver/' . $id)->with('error', 'No se puede anular: ya tiene recepciones confirmadas.');
        }

        $motivo = trim((string) $this->request->getPost('motivo_anulacion'));
        if ($motivo === '') {
            return redirect()->to('/stock/compras/oc/ver/' . $id)->with('error', 'El motivo de anulación es obligatorio.');
        }

        $this->ocModel->cambiarEstado((int) $id, 'anulada', ['motivo_anulacion' => $motivo]);
        return redirect()->to('/stock/compras/oc/ver/' . $id)->with('success', 'Orden de Compra anulada.');
    }

    public function guardarApropiacion($idOcItem)
    {
        if (!$this->_acceso()) {
            return redirect()->to('/')->with('error', 'No tenés el rol de compras.');
        }

        $id_cuenta = (int) session('id_cuenta');
        $item = db_connect()->table('oc_items i')
            ->select('i.*, oc.id_cuenta, oc.estado AS oc_estado, oc.id_orden_compra')
            ->join('ordenes_compra oc', 'oc.id_orden_compra = i.id_orden_compra')
            ->where('i.id_oc_item', $idOcItem)
            ->get()->getRowArray();

        if (!$item || (int) $item['id_cuenta'] !== $id_cuenta) {
            return redirect()->to('/stock/compras/oc')->with('error', 'Ítem no encontrado.');
        }
        if ($item['oc_estado'] === 'anulada') {
            return redirect()->to('/stock/compras/oc/ver/' . $item['id_orden_compra'])->with('error', 'La OC está anulada.');
        }

        $centros = $this->request->getPost('id_centro_costo') ?? [];
        $pcts    = $this->request->getPost('porcentaje') ?? [];
        $filas   = [];
        $suma    = 0.0;
        foreach ($centros as $k => $idCentro) {
            $pct = (float) ($pcts[$k] ?? 0);
            if ((int) $idCentro > 0 && $pct > 0) {
                if (!$this->centroModel->getUno((int) $idCentro, $id_cuenta)) {
                    return redirect()->to('/stock/compras/oc/ver/' . $item['id_orden_compra'])->with('error', 'Centro de costo inválido.');
                }
                $filas[] = ['id_centro_costo' => (int) $idCentro, 'porcentaje' => $pct, 'origen' => 'manual'];
                $suma += $pct;
            }
        }

        if ($suma > 100.001) {
            return redirect()->to('/stock/compras/oc/ver/' . $item['id_orden_compra'])->with('error', 'La suma de porcentajes no puede superar 100%.');
        }

        $this->apropModel->sincronizar((int) $idOcItem, $filas);
        return redirect()->to('/stock/compras/oc/ver/' . $item['id_orden_compra'])->with('success', 'Apropiación actualizada.');
    }
}
