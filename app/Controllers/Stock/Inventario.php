<?php

namespace App\Controllers\Stock;

use App\Controllers\BaseController;
use App\Models\Stock\InventarioModel;
use App\Models\Stock\AlmacenModel;
use App\Models\Stock\ProductoModel;
use App\Models\Stock\MovimientoModel;
use App\Models\Stock\AlmacenEncargadoModel;
use App\Models\Stock\CategoriaModel;

class Inventario extends BaseController
{
    protected InventarioModel $inventarioModel;
    protected AlmacenModel    $almacenModel;
    protected ProductoModel   $productoModel;
    protected MovimientoModel $movimientoModel;
    protected AlmacenEncargadoModel $encargadoModel;
    protected CategoriaModel  $categoriaModel;

    public function __construct()
    {
        $this->inventarioModel = new InventarioModel();
        $this->almacenModel    = new AlmacenModel();
        $this->productoModel   = new ProductoModel();
        $this->movimientoModel = new MovimientoModel();
        $this->encargadoModel  = new AlmacenEncargadoModel();
        $this->categoriaModel  = new CategoriaModel();
    }

    /**
     * Devuelve [esAdmin, idsAlmacenesPermitidos|null]. null = sin restricción
     * (admin, ve todo); array = encargado, solo esos almacenes.
     */
    private function _acceso(): array
    {
        $id_cuenta = (int) session('id_cuenta');
        $esAdmin   = session('rol_activo') === 'administrador';
        if ($esAdmin) {
            return [true, null];
        }
        $ids = $this->encargadoModel->getIdsAlmacenesDeUsuario((int) session('id_usuario'), $id_cuenta);
        return [false, $ids];
    }

    public function index()
    {
        $id_cuenta  = (int) session('id_cuenta');
        [$esAdmin, $idsPermitidos] = $this->_acceso();

        return view('stock/inventario/index', [
            'titulo'          => 'Inventario',
            'inventario'      => $this->inventarioModel->listadoCompleto($id_cuenta, $idsPermitidos),
            'almacenes'       => $this->almacenModel->getListadoParaUsuario($id_cuenta, $esAdmin, $idsPermitidos ?? []),
            'categorias'      => $this->categoriaModel->getListado($id_cuenta, true),
            'stockBajo'       => $this->inventarioModel->productosConStockBajo($id_cuenta, $idsPermitidos),
        ]);
    }

    public function ajuste()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('stock/inventario/ajuste', [
            'titulo'    => 'Ajuste de Stock',
            'almacenes' => $this->almacenModel->getListado($id_cuenta, true),
        ]);
    }

    public function guardarAjuste()
    {
        $id_cuenta  = (int) session('id_cuenta');
        $idProducto = (int) $this->request->getPost('producto_id');
        $idAlmacen  = (int) $this->request->getPost('almacen_id');
        $tipo       = $this->request->getPost('tipo'); // establecer|sumar|restar
        $cantidad   = (float) str_replace(',', '.', $this->request->getPost('cantidad') ?? 0);

        if (!$idProducto || !$idAlmacen || $cantidad < 0 || !in_array($tipo, ['establecer', 'sumar', 'restar'], true)) {
            return redirect()->to('/stock/inventario/ajuste')->with('error', 'Datos de ajuste inválidos.');
        }

        $producto = $this->productoModel->getUno($idProducto, $id_cuenta);
        $almacen  = $this->almacenModel->getUno($idAlmacen, $id_cuenta);
        if (!$producto || !$almacen) {
            return redirect()->to('/stock/inventario/ajuste')->with('error', 'Producto o almacén inválido.');
        }

        $actual = $this->inventarioModel->stockActual($idProducto, $idAlmacen);

        if ($tipo === 'establecer') {
            $diferencia = $cantidad - $actual;
            if ($diferencia > 0) {
                $this->inventarioModel->sumar($id_cuenta, $idProducto, $idAlmacen, $diferencia);
            } elseif ($diferencia < 0) {
                if (!$this->inventarioModel->restar($idProducto, $idAlmacen, abs($diferencia))) {
                    return redirect()->to('/stock/inventario/ajuste')->with('error', 'No se pudo ajustar el stock.');
                }
            }
        } elseif ($tipo === 'sumar') {
            $diferencia = $cantidad;
            $this->inventarioModel->sumar($id_cuenta, $idProducto, $idAlmacen, $cantidad);
        } else { // restar
            if (!$this->inventarioModel->restar($idProducto, $idAlmacen, $cantidad)) {
                return redirect()->to('/stock/inventario/ajuste')->with('error', 'No hay stock suficiente para restar esa cantidad.');
            }
            $diferencia = -$cantidad;
        }

        // Deja trazado el ajuste en el kardex de movimientos, a diferencia de
        // Optimus (donde el ajuste manual era invisible en el historial).
        if ($diferencia !== 0.0) {
            $esEntrada = $diferencia > 0;
            $this->movimientoModel->crearConDetalles([
                'id_cuenta'          => $id_cuenta,
                'tipo'               => 'ajuste',
                'numero'             => $this->movimientoModel->generarNumero($id_cuenta, 'ajuste'),
                'fecha'              => date('Y-m-d'),
                'id_almacen_origen'  => $esEntrada ? null : $idAlmacen,
                'id_almacen_destino' => $esEntrada ? $idAlmacen : null,
                'observaciones'      => 'Ajuste manual de inventario',
                'estado'             => 'confirmado',
                'id_usuario'         => session('id_usuario'),
            ], [
                ['id_producto' => $idProducto, 'cantidad' => abs($diferencia)],
            ]);
        }

        return redirect()->to('/stock/inventario')->with('success', 'Stock ajustado correctamente.');
    }
}
