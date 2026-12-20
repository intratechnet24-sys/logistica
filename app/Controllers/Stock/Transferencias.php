<?php

namespace App\Controllers\Stock;

use App\Controllers\BaseController;
use App\Models\Stock\MovimientoModel;
use App\Models\Stock\AlmacenModel;
use App\Models\Stock\InventarioModel;

class Transferencias extends BaseController
{
    protected MovimientoModel $movimientoModel;
    protected AlmacenModel    $almacenModel;
    protected InventarioModel $inventarioModel;

    public function __construct()
    {
        $this->movimientoModel = new MovimientoModel();
        $this->almacenModel    = new AlmacenModel();
        $this->inventarioModel = new InventarioModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('stock/movimientos/index', [
            'titulo'      => 'Transferencias de Stock',
            'tipo'        => 'transferencia',
            'movimientos' => $this->movimientoModel->conRelaciones($id_cuenta, 'transferencia'),
        ]);
    }

    public function nuevo()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('stock/movimientos/form', [
            'titulo'    => 'Nueva Transferencia',
            'tipo'      => 'transferencia',
            'almacenes' => $this->almacenModel->getListado($id_cuenta, true),
            'numero'    => $this->movimientoModel->generarNumero($id_cuenta, 'transferencia'),
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');
        $idOrigen  = (int) $this->request->getPost('almacen_origen_id');
        $idDestino = (int) $this->request->getPost('almacen_destino_id');
        $lineas    = $this->request->getPost('productos') ?? [];

        if (!$idOrigen || !$idDestino || empty($lineas)) {
            return redirect()->back()->withInput()->with('error', 'Elegí almacén de origen, destino y al menos un producto.');
        }
        if ($idOrigen === $idDestino) {
            return redirect()->back()->withInput()->with('error', 'El almacén de origen y destino no pueden ser el mismo.');
        }

        $idMovimiento = $this->movimientoModel->crearConDetalles([
            'id_cuenta'          => $id_cuenta,
            'tipo'               => 'transferencia',
            'numero'             => $this->movimientoModel->generarNumero($id_cuenta, 'transferencia'),
            'fecha'              => $this->request->getPost('fecha') ?: date('Y-m-d'),
            'id_almacen_origen'  => $idOrigen,
            'id_almacen_destino' => $idDestino,
            'observaciones'      => $this->request->getPost('observaciones'),
            'estado'             => 'borrador',
            'id_usuario'         => session('id_usuario'),
        ], $lineas);

        if (!$idMovimiento) {
            return redirect()->back()->withInput()->with('error', 'Agregá al menos un producto con cantidad válida.');
        }

        return redirect()->to('/stock/transferencias')->with('success', 'Transferencia guardada como borrador.');
    }

    public function ver($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $mov       = $this->movimientoModel->conDetalles((int) $id, $id_cuenta);
        if (!$mov || $mov['tipo'] !== 'transferencia') {
            return redirect()->to('/stock/transferencias')->with('error', 'Transferencia no encontrada.');
        }

        return view('stock/movimientos/ver', ['titulo' => 'Detalle de Transferencia', 'tipo' => 'transferencia', 'mov' => $mov]);
    }

    public function confirmar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $mov       = $this->movimientoModel->conDetalles((int) $id, $id_cuenta);
        if (!$mov || $mov['tipo'] !== 'transferencia' || $mov['estado'] !== 'borrador') {
            return redirect()->to('/stock/transferencias')->with('error', 'La transferencia no se puede confirmar.');
        }

        foreach ($mov['detalles'] as $linea) {
            if (!$this->inventarioModel->restar((int) $linea['id_producto'], (int) $mov['id_almacen_origen'], (float) $linea['cantidad'])) {
                return redirect()->to('/stock/transferencias')->with('error', "No hay stock suficiente de «{$linea['producto_nombre']}» en el almacén de origen.");
            }
            $this->inventarioModel->sumar($id_cuenta, (int) $linea['id_producto'], (int) $mov['id_almacen_destino'], (float) $linea['cantidad']);
        }

        $this->movimientoModel->actualizarEstado((int) $id, 'confirmado');
        return redirect()->to('/stock/transferencias')->with('success', 'Transferencia confirmada. Stock actualizado.');
    }

    public function anular($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $mov       = $this->movimientoModel->conDetalles((int) $id, $id_cuenta);
        if (!$mov || $mov['tipo'] !== 'transferencia' || $mov['estado'] === 'anulado') {
            return redirect()->to('/stock/transferencias')->with('error', 'La transferencia no se puede anular.');
        }

        if ($mov['estado'] === 'confirmado') {
            foreach ($mov['detalles'] as $linea) {
                $this->inventarioModel->sumar($id_cuenta, (int) $linea['id_producto'], (int) $mov['id_almacen_origen'], (float) $linea['cantidad']);
                if (!$this->inventarioModel->restar((int) $linea['id_producto'], (int) $mov['id_almacen_destino'], (float) $linea['cantidad'])) {
                    return redirect()->to('/stock/transferencias')->with('error', 'No se puede anular: el stock de destino ya fue consumido por otros movimientos.');
                }
            }
        }

        $this->movimientoModel->actualizarEstado((int) $id, 'anulado');
        return redirect()->to('/stock/transferencias')->with('success', 'Transferencia anulada.');
    }
}
