<?php

namespace App\Controllers\Stock\Compras;

use App\Controllers\BaseController;
use App\Models\Stock\Compras\OrdenCompraModel;
use App\Models\Stock\CentroCostoModel;

class ReporteApropiacion extends BaseController
{
    protected OrdenCompraModel $ocModel;
    protected CentroCostoModel $centroModel;

    public function __construct()
    {
        $this->ocModel     = new OrdenCompraModel();
        $this->centroModel = new CentroCostoModel();
    }

    public function index()
    {
        $id_cuenta  = (int) session('id_cuenta');
        $desde      = $this->request->getGet('desde') ?: null;
        $hasta      = $this->request->getGet('hasta') ?: null;
        $idCentro   = $this->request->getGet('id_centro_costo') ?: null;

        $filas = $this->_getReporte($id_cuenta, $desde, $hasta, $idCentro ? (int) $idCentro : null);

        return view('stock/compras/reporte_apropiacion/index', [
            'titulo'  => 'Reporte de Apropiación',
            'filas'   => $filas,
            'centros' => $this->centroModel->getListado($id_cuenta),
            'desde'   => $desde,
            'hasta'   => $hasta,
            'idCentroFiltro' => $idCentro,
        ]);
    }

    /**
     * Una fila por OC (no anulada) de la cuenta, con total / apropiado /
     * pendiente $ y estado — consulta de referencia de la sección 6 del
     * documento, con los nombres reales de tabla de este proyecto.
     */
    private function _getReporte(int $id_cuenta, ?string $desde, ?string $hasta, ?int $idCentro): array
    {
        $q = db_connect()->table('ordenes_compra oc')
            ->select("oc.id_orden_compra, oc.numero, oc.fecha, oc.estado, p.razon_social AS proveedor_nombre, cc.nombre AS centro_costo_nombre,
                      SUM(i.cantidad * i.precio_unitario) AS total,
                      SUM(i.cantidad * i.precio_unitario * COALESCE(a.pct, 0) / 100) AS apropiado")
            ->join('oc_items i', 'i.id_orden_compra = oc.id_orden_compra')
            ->join('proveedores p', 'p.id_proveedor = oc.id_proveedor', 'left')
            ->join('centros_costo cc', 'cc.id_centro_costo = oc.id_centro_costo', 'left')
            ->join('(SELECT id_oc_item, SUM(porcentaje) pct FROM oc_item_apropiaciones GROUP BY id_oc_item) a', 'a.id_oc_item = i.id_oc_item', 'left')
            ->where('oc.id_cuenta', $id_cuenta)
            ->where('oc.estado !=', 'anulada')
            ->groupBy('oc.id_orden_compra');

        if ($desde) $q->where('oc.fecha >=', $desde);
        if ($hasta) $q->where('oc.fecha <=', $hasta);
        if ($idCentro) $q->where('oc.id_centro_costo', $idCentro);

        $filas = $q->orderBy('oc.fecha', 'DESC')->get()->getResultArray();

        foreach ($filas as &$f) {
            $total = (float) $f['total'];
            $apropiado = (float) $f['apropiado'];
            $pendiente = round($total - $apropiado, 2);
            $f['pendiente'] = max($pendiente, 0);
            $f['estado_apropiacion'] = $apropiado <= 0.0 ? 'sin_apropiar' : ($pendiente <= 0.009 ? 'apropiada' : 'parcial');
        }
        unset($f);

        return $filas;
    }
}
