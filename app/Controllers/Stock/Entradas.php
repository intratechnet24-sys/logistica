<?php

namespace App\Controllers\Stock;

use App\Controllers\BaseController;
use App\Models\Stock\MovimientoModel;
use App\Models\Stock\AlmacenModel;
use App\Models\Stock\InventarioModel;
use App\Models\Stock\AlmacenEncargadoModel;
use App\Models\Stock\Compras\OrdenCompraModel;
use App\Models\ProveedorModel;
use App\Libraries\Imputador;

class Entradas extends BaseController
{
    const UPLOAD_PATH   = FCPATH . 'uploads/stock_movimientos/';
    const MIMES_ALLOWED = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    const EXT_ALLOWED    = ['jpg', 'jpeg', 'png', 'pdf'];

    protected MovimientoModel $movimientoModel;
    protected AlmacenModel    $almacenModel;
    protected InventarioModel $inventarioModel;
    protected ProveedorModel  $proveedorModel;
    protected AlmacenEncargadoModel $encargadoModel;
    protected OrdenCompraModel $ocModel;

    public function __construct()
    {
        $this->movimientoModel = new MovimientoModel();
        $this->almacenModel    = new AlmacenModel();
        $this->inventarioModel = new InventarioModel();
        $this->proveedorModel  = new ProveedorModel();
        $this->encargadoModel  = new AlmacenEncargadoModel();
        $this->ocModel         = new OrdenCompraModel();
    }

    /**
     * [esAdmin, idsAlmacenesPermitidos|null]. null = sin restricción (admin).
     */
    private function _acceso(): array
    {
        if (session('rol_activo') === 'administrador') {
            return [true, null];
        }
        $ids = $this->encargadoModel->getIdsAlmacenesDeUsuario((int) session('id_usuario'), (int) session('id_cuenta'));
        return [false, $ids];
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        [, $idsPermitidos] = $this->_acceso();
        return view('stock/movimientos/index', [
            'titulo'     => 'Entradas de Stock',
            'tipo'       => 'entrada',
            'movimientos'=> $this->movimientoModel->conRelaciones($id_cuenta, 'entrada', $idsPermitidos),
        ]);
    }

    public function nuevo()
    {
        $id_cuenta = (int) session('id_cuenta');
        [$esAdmin, $idsPermitidos] = $this->_acceso();

        $idOrdenCompra = (int) ($this->request->getGet('id_orden_compra') ?: 0);
        $oc = null;
        if ($idOrdenCompra) {
            $oc = $this->ocModel->conItems($idOrdenCompra, $id_cuenta);
            if (!$oc || !in_array($oc['estado'], ['emitida', 'enviada', 'recibida_parcial'], true)) {
                return redirect()->to('/stock/compras/oc/ver/' . $idOrdenCompra)->with('error', 'Esa OC no admite más recepciones.');
            }
            foreach ($oc['items'] as &$it) {
                $it['pendiente'] = round((float) $it['cantidad'] - (float) $it['cantidad_recibida'], 4);
            }
            unset($it);
        }

        return view('stock/movimientos/form', [
            'titulo'      => $oc ? 'Recepción — OC ' . $oc['numero'] : 'Nueva Entrada',
            'tipo'        => 'entrada',
            'almacenes'   => $this->almacenModel->getListadoParaUsuario($id_cuenta, $esAdmin, $idsPermitidos ?? []),
            'proveedores' => $this->proveedorModel->getListado($id_cuenta),
            'numero'      => $this->movimientoModel->generarNumero($id_cuenta, 'entrada'),
            'oc'          => $oc,
        ]);
    }

    public function guardar()
    {
        $id_cuenta  = (int) session('id_cuenta');
        $idAlmacen  = (int) $this->request->getPost('almacen_destino_id');
        $idOrdenCompra = (int) ($this->request->getPost('id_orden_compra') ?: 0);

        if (!$idAlmacen) {
            return redirect()->back()->withInput()->with('error', 'Elegí un almacén de destino.');
        }

        [$esAdmin, $idsPermitidos] = $this->_acceso();
        if (!$esAdmin && !in_array($idAlmacen, $idsPermitidos, true)) {
            return redirect()->to('/stock/entradas')->with('error', 'No sos encargado de ese depósito.');
        }

        $cabecera = [
            'id_cuenta'          => $id_cuenta,
            'tipo'               => 'entrada',
            'numero'             => $this->movimientoModel->generarNumero($id_cuenta, 'entrada'),
            'fecha'              => $this->request->getPost('fecha') ?: date('Y-m-d'),
            'id_almacen_destino' => $idAlmacen,
            'referencia_externa' => $this->request->getPost('referencia_externa'),
            'observaciones'      => $this->request->getPost('observaciones'),
            'estado'             => 'borrador',
            'id_usuario'         => session('id_usuario'),
        ];

        if ($idOrdenCompra) {
            $oc = $this->ocModel->conItems($idOrdenCompra, $id_cuenta);
            if (!$oc || !in_array($oc['estado'], ['emitida', 'enviada', 'recibida_parcial'], true)) {
                return redirect()->to('/stock/compras/oc/ver/' . $idOrdenCompra)->with('error', 'Esa OC no admite más recepciones.');
            }
            $nroRemito = trim((string) $this->request->getPost('nro_remito'));
            if ($nroRemito === '') {
                return redirect()->back()->withInput()->with('error', 'El número de remito es obligatorio para recibir contra una OC.');
            }

            $recibeAhora = $this->request->getPost('recibe_ahora') ?? [];
            $lineas = [];
            foreach ($oc['items'] as $it) {
                $cant = (float) ($recibeAhora[$it['id_oc_item']] ?? 0);
                if ($cant <= 0) continue;
                $pendiente = (float) $it['cantidad'] - (float) $it['cantidad_recibida'];
                if ($cant > $pendiente + 0.0001) {
                    return redirect()->back()->withInput()->with('error', 'No se puede recibir más de lo pendiente en ningún ítem.');
                }
                $lineas[] = [
                    'id_producto'     => $it['id_producto'],
                    'cantidad'        => $cant,
                    'precio_unitario' => $it['precio_unitario'],
                    'id_oc_item'      => $it['id_oc_item'],
                ];
            }

            $cabecera['id_proveedor']    = $oc['id_proveedor'];
            $cabecera['id_orden_compra'] = $idOrdenCompra;
            $cabecera['nro_remito']      = $nroRemito;
        } else {
            $lineas = $this->request->getPost('productos') ?? [];
            $cabecera['id_proveedor'] = $this->request->getPost('id_proveedor') ?: null;
        }

        if (empty($lineas)) {
            return redirect()->back()->withInput()->with('error', 'Agregá al menos un producto con cantidad válida.');
        }

        $idMovimiento = $this->movimientoModel->crearConDetalles($cabecera, $lineas);

        if (!$idMovimiento) {
            return redirect()->back()->withInput()->with('error', 'Agregá al menos un producto con cantidad válida.');
        }

        return redirect()->to('/stock/entradas')->with('success', 'Entrada guardada como borrador.');
    }

    public function ver($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        [, $idsPermitidos] = $this->_acceso();
        $mov       = $this->movimientoModel->conDetalles((int) $id, $id_cuenta, $idsPermitidos);
        if (!$mov || $mov['tipo'] !== 'entrada') {
            return redirect()->to('/stock/entradas')->with('error', 'Entrada no encontrada.');
        }

        return view('stock/movimientos/ver', ['titulo' => 'Detalle de Entrada', 'tipo' => 'entrada', 'mov' => $mov]);
    }

    public function confirmar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        [, $idsPermitidos] = $this->_acceso();
        $mov       = $this->movimientoModel->conDetalles((int) $id, $id_cuenta, $idsPermitidos);
        if (!$mov || $mov['tipo'] !== 'entrada' || $mov['estado'] !== 'borrador') {
            return redirect()->to('/stock/entradas')->with('error', 'La entrada no se puede confirmar.');
        }

        $db = db_connect();
        $db->transStart();

        foreach ($mov['detalles'] as $linea) {
            // Ítem de OC sin artículo (regla 11: "no mueven stock") — solo
            // se actualiza cantidad_recibida, sin tocar stock_inventario.
            if (!empty($linea['id_producto'])) {
                $this->inventarioModel->sumar($id_cuenta, (int) $linea['id_producto'], (int) $mov['id_almacen_destino'], (float) $linea['cantidad']);
            }
            if (!empty($linea['id_oc_item'])) {
                $db->table('oc_items')->set('cantidad_recibida', 'cantidad_recibida + ' . (float) $linea['cantidad'], false)
                    ->where('id_oc_item', $linea['id_oc_item'])->update();
                Imputador::imputarOcItemDetalle($linea, $mov);
            }
        }

        if (!empty($mov['id_orden_compra'])) {
            $this->ocModel->recalcularEstado((int) $mov['id_orden_compra']);
        }

        $this->movimientoModel->actualizarEstado((int) $id, 'confirmado');
        $db->transComplete();

        return redirect()->to('/stock/entradas')->with('success', 'Entrada confirmada. Stock actualizado.');
    }

    public function anular($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        [, $idsPermitidos] = $this->_acceso();
        $mov       = $this->movimientoModel->conDetalles((int) $id, $id_cuenta, $idsPermitidos);
        if (!$mov || $mov['tipo'] !== 'entrada' || $mov['estado'] === 'anulado') {
            return redirect()->to('/stock/entradas')->with('error', 'La entrada no se puede anular.');
        }

        $db = db_connect();
        $db->transStart();

        if ($mov['estado'] === 'confirmado') {
            foreach ($mov['detalles'] as $linea) {
                if (!empty($linea['id_producto']) && !$this->inventarioModel->restar((int) $linea['id_producto'], (int) $mov['id_almacen_destino'], (float) $linea['cantidad'])) {
                    $db->transRollback();
                    return redirect()->to('/stock/entradas')->with('error', 'No se puede anular: el stock ya fue consumido por otros movimientos.');
                }
                if (!empty($linea['id_oc_item'])) {
                    $db->table('oc_items')->set('cantidad_recibida', 'cantidad_recibida - ' . (float) $linea['cantidad'], false)
                        ->where('id_oc_item', $linea['id_oc_item'])->update();
                    Imputador::anularOcItemDetalle($linea);
                }
            }
            if (!empty($mov['id_orden_compra'])) {
                $this->ocModel->recalcularEstado((int) $mov['id_orden_compra']);
            }
        }

        $this->movimientoModel->actualizarEstado((int) $id, 'anulado');
        $db->transComplete();

        return redirect()->to('/stock/entradas')->with('success', 'Entrada anulada.');
    }

    // -------------------------------------------------------
    // Archivos adjuntos (mismo patrón que DocumentosTitular::subirArchivo())
    // -------------------------------------------------------

    public function subirArchivo($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        [, $idsPermitidos] = $this->_acceso();
        $mov = $this->movimientoModel->conDetalles((int) $id, $id_cuenta, $idsPermitidos);
        if (!$mov || $mov['tipo'] !== 'entrada') {
            return redirect()->to('/stock/entradas')->with('error', 'Entrada no encontrada.');
        }

        $archivo = $this->request->getFile('archivo');
        if (!$archivo || !$archivo->isValid()) {
            return redirect()->to('/stock/entradas/ver/' . $id)->with('error', 'Archivo inválido.');
        }

        $mime = $archivo->getClientMimeType();
        $ext  = strtolower($archivo->getClientExtension());
        if (!in_array($mime, self::MIMES_ALLOWED, true) || !in_array($ext, self::EXT_ALLOWED, true)) {
            return redirect()->to('/stock/entradas/ver/' . $id)->with('error', 'Solo se permiten archivos JPG, PNG o PDF.');
        }
        if ($archivo->getSize() > 10 * 1024 * 1024) {
            return redirect()->to('/stock/entradas/ver/' . $id)->with('error', 'El archivo supera el límite de 10 MB.');
        }

        if (!is_dir(self::UPLOAD_PATH) && !mkdir(self::UPLOAD_PATH, 0755, true) && !is_dir(self::UPLOAD_PATH)) {
            log_message('error', '[Entradas] No se pudo crear la carpeta de uploads: ' . self::UPLOAD_PATH);
            return redirect()->to('/stock/entradas/ver/' . $id)->with('error', 'No se pudo guardar el archivo. Avisale al soporte técnico.');
        }

        $nombreArchivo = 'mov_' . $id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destino       = rtrim(self::UPLOAD_PATH, '/') . '/' . $nombreArchivo;
        $movido        = false;

        try {
            $archivo->move(self::UPLOAD_PATH, $nombreArchivo);
            $movido = true;
        } catch (\Throwable $e) {
            log_message('error', '[Entradas] move() falló: ' . $e->getMessage());
        }

        if (!$movido) {
            $origen = $archivo->getTempName();
            if (is_uploaded_file($origen) && @copy($origen, $destino)) {
                @unlink($origen);
                $movido = true;
            }
        }

        if (!$movido) {
            return redirect()->to('/stock/entradas/ver/' . $id)->with('error', 'No se pudo guardar el archivo. Avisale al soporte técnico.');
        }

        db_connect()->table('stock_movimiento_archivos')->insert([
            'id_movimiento'    => $id,
            'nombre_original'  => $archivo->getClientName(),
            'nombre_archivo'   => $nombreArchivo,
            'tipo_mime'        => $mime,
            'tamanio'          => $archivo->getSize(),
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/stock/entradas/ver/' . $id)->with('success', 'Archivo subido correctamente.');
    }

    public function eliminarArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/stock/entradas')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (file_exists($ruta)) unlink($ruta);

        db_connect()->table('stock_movimiento_archivos')->where('idarchivo', $idarchivo)->delete();
        return redirect()->to('/stock/entradas/ver/' . $archivo['id_movimiento'])->with('success', 'Archivo eliminado.');
    }

    public function verArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/stock/entradas')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (!file_exists($ruta)) {
            return redirect()->to('/stock/entradas/ver/' . $archivo['id_movimiento'])->with('error', 'Archivo no encontrado en el servidor.');
        }

        return $this->response
            ->setHeader('Content-Type', $archivo['tipo_mime'])
            ->setHeader('Content-Disposition', 'inline; filename="' . $archivo['nombre_original'] . '"')
            ->setBody(file_get_contents($ruta));
    }

    private function _getArchivo(int $idarchivo): ?array
    {
        $archivo = db_connect()->table('stock_movimiento_archivos a')
            ->select('a.*, m.id_cuenta')
            ->join('stock_movimientos m', 'm.id_movimiento = a.id_movimiento')
            ->where('a.idarchivo', $idarchivo)
            ->get()->getRowArray();
        if (!$archivo || (int) $archivo['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $archivo;
    }
}
