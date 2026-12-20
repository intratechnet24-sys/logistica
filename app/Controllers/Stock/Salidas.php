<?php

namespace App\Controllers\Stock;

use App\Controllers\BaseController;
use App\Models\Stock\MovimientoModel;
use App\Models\Stock\AlmacenModel;
use App\Models\Stock\InventarioModel;
use App\Models\Stock\AlmacenEncargadoModel;
use App\Models\Stock\ProductoModel;
use App\Models\Stock\CentroCostoModel;
use App\Models\PersonalModel;
use App\Models\EquipoModel;
use App\Models\OrdenTrabajoModel;
use App\Libraries\Imputador;

class Salidas extends BaseController
{
    const UPLOAD_PATH   = FCPATH . 'uploads/stock_movimientos/';
    const MIMES_ALLOWED = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    const EXT_ALLOWED    = ['jpg', 'jpeg', 'png', 'pdf'];

    protected MovimientoModel $movimientoModel;
    protected AlmacenModel    $almacenModel;
    protected InventarioModel $inventarioModel;
    protected AlmacenEncargadoModel $encargadoModel;
    protected ProductoModel   $productoModel;
    protected CentroCostoModel $centroModel;
    protected PersonalModel   $personalModel;
    protected EquipoModel     $equipoModel;
    protected OrdenTrabajoModel $otModel;

    public function __construct()
    {
        $this->movimientoModel = new MovimientoModel();
        $this->almacenModel    = new AlmacenModel();
        $this->inventarioModel = new InventarioModel();
        $this->encargadoModel  = new AlmacenEncargadoModel();
        $this->productoModel   = new ProductoModel();
        $this->centroModel     = new CentroCostoModel();
        $this->personalModel   = new PersonalModel();
        $this->equipoModel     = new EquipoModel();
        $this->otModel         = new OrdenTrabajoModel();
    }

    /**
     * OT propia, abierta/en_ejecucion, para el enganche "+ Salida de stock"
     * (regla 9: destinatario = vehículo de la OT, depósito = base de la OT,
     * editable). Devuelve null si el id no es válido — el caller decide si
     * eso es un error (guardar) o simplemente ignora el prefill (nuevo).
     */
    private function _getOtParaSalida(int $idOt): ?array
    {
        $ot = $this->otModel->getUnoConDetalle($idOt, (int) session('id_cuenta'));
        if (!$ot || !in_array($ot['estado'], ['abierta', 'en_ejecucion'], true)) {
            return null;
        }
        return $ot;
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
            'titulo'      => 'Salidas de Stock',
            'tipo'        => 'salida',
            'movimientos' => $this->movimientoModel->conRelaciones($id_cuenta, 'salida', $idsPermitidos),
        ]);
    }

    public function nuevo()
    {
        $id_cuenta = (int) session('id_cuenta');
        [$esAdmin, $idsPermitidos] = $this->_acceso();

        $idOt = (int) ($this->request->getGet('id_orden_trabajo') ?: 0);
        $ot   = $idOt ? $this->_getOtParaSalida($idOt) : null;

        return view('stock/movimientos/form', [
            'titulo'    => $ot ? 'Salida de stock — OT ' . $ot['numero'] : 'Nueva Salida',
            'tipo'      => 'salida',
            'almacenes' => $this->almacenModel->getListadoParaUsuario($id_cuenta, $esAdmin, $idsPermitidos ?? []),
            'personal'  => $this->personalModel->getListado($id_cuenta),
            'equipos'   => $this->equipoModel->getEquiposActivos($id_cuenta),
            'centros'   => $this->centroModel->getListado($id_cuenta),
            'numero'    => $this->movimientoModel->generarNumero($id_cuenta, 'salida'),
            'ot'        => $ot,
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');
        $idAlmacen = (int) $this->request->getPost('almacen_origen_id');
        $lineas    = $this->request->getPost('productos') ?? [];

        if (!$idAlmacen || empty($lineas)) {
            return redirect()->back()->withInput()->with('error', 'Elegí un almacén de origen y al menos un producto.');
        }

        [$esAdmin, $idsPermitidos] = $this->_acceso();
        if (!$esAdmin && !in_array($idAlmacen, $idsPermitidos, true)) {
            return redirect()->to('/stock/salidas')->with('error', 'No sos encargado de ese depósito.');
        }

        // Si viene de una OT (botón "+ Salida de stock"), el destinatario queda
        // fijo en el vehículo de la OT (regla 9) — no se confía en lo que
        // mande el formulario para tipo_destino/id_equipo_destino en ese caso.
        $idOt = (int) ($this->request->getPost('id_orden_trabajo') ?: 0);
        $ot   = $idOt ? $this->_getOtParaSalida($idOt) : null;
        if ($idOt && !$ot) {
            return redirect()->back()->withInput()->with('error', 'La orden de trabajo no es válida o ya no admite salidas.');
        }

        if ($ot) {
            $idPersonal = $idCentro = null;
            $idEquipo   = (int) $ot['id_equipo'];
        } else {
            // Destinatario (regla: exactamente uno de los 3) — validado en
            // código, no como CHECK de base (ver migracion_compras_fase4.sql).
            $tipoDestino = (string) $this->request->getPost('tipo_destino');
            $idPersonal = $idEquipo = $idCentro = null;
            if ($tipoDestino === 'personal') {
                $idPersonal = (int) $this->request->getPost('id_personal_destino') ?: null;
                $p = $idPersonal ? $this->personalModel->find($idPersonal) : null;
                if (!$p || (int) $p['id_cuenta'] !== $id_cuenta) {
                    return redirect()->back()->withInput()->with('error', 'Elegí una persona válida como destinatario.');
                }
            } elseif ($tipoDestino === 'equipo') {
                $idEquipo = (int) $this->request->getPost('id_equipo_destino') ?: null;
                $e = $idEquipo ? $this->equipoModel->find($idEquipo) : null;
                if (!$e || (int) $e['id_cuenta'] !== $id_cuenta) {
                    return redirect()->back()->withInput()->with('error', 'Elegí un vehículo válido como destinatario.');
                }
            } elseif ($tipoDestino === 'centro_costo') {
                $idCentro = (int) $this->request->getPost('id_centro_costo_destino') ?: null;
                if (!$idCentro || !$this->centroModel->getUno($idCentro, $id_cuenta)) {
                    return redirect()->back()->withInput()->with('error', 'Elegí un centro de costo válido como destinatario.');
                }
            } else {
                return redirect()->back()->withInput()->with('error', 'Elegí un destinatario: persona, vehículo o centro de costo.');
            }
        }

        // Validar stock disponible ya al guardar el borrador, para no dejar
        // cargar una salida que después nunca se va a poder confirmar.
        $pedidoPorProducto = [];
        foreach ($lineas as $l) {
            $idProd = (int) ($l['id_producto'] ?? 0);
            $cant   = (float) ($l['cantidad'] ?? 0);
            if ($idProd && $cant > 0) {
                $pedidoPorProducto[$idProd] = ($pedidoPorProducto[$idProd] ?? 0) + $cant;
            }
        }

        $faltantes = [];
        foreach ($pedidoPorProducto as $idProd => $cantPedida) {
            $disponible = $this->inventarioModel->stockActual($idProd, $idAlmacen);
            if ($cantPedida > $disponible) {
                $producto    = $this->productoModel->getUno($idProd, $id_cuenta);
                $nombre      = $producto['nombre'] ?? "producto #{$idProd}";
                $faltantes[] = "{$nombre} (pedís {$cantPedida}, hay {$disponible})";
            }
        }

        if ($faltantes) {
            return redirect()->back()->withInput()
                ->with('error', 'No hay stock suficiente de: ' . implode('; ', $faltantes) . '.');
        }

        $idMovimiento = $this->movimientoModel->crearConDetalles([
            'id_cuenta'          => $id_cuenta,
            'tipo'               => 'salida',
            'numero'             => $this->movimientoModel->generarNumero($id_cuenta, 'salida'),
            'fecha'              => $this->request->getPost('fecha') ?: date('Y-m-d'),
            'id_almacen_origen'  => $idAlmacen,
            'cliente_referencia' => $this->request->getPost('cliente_referencia'),
            'referencia_externa' => $this->request->getPost('referencia_externa'),
            'observaciones'      => $this->request->getPost('observaciones'),
            'estado'             => 'borrador',
            'id_usuario'         => session('id_usuario'),
            'id_personal'        => $idPersonal,
            'id_equipo'          => $idEquipo,
            'id_centro_costo'    => $idCentro,
            'id_orden_trabajo'   => $ot['id_ot'] ?? null,
        ], $lineas);

        if (!$idMovimiento) {
            return redirect()->back()->withInput()->with('error', 'Agregá al menos un producto con cantidad válida.');
        }

        $destino = $ot ? ('/ordenes-trabajo/' . $ot['id_ot']) : '/stock/salidas';
        return redirect()->to($destino)->with('success', 'Salida guardada como borrador.');
    }

    public function ver($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        [, $idsPermitidos] = $this->_acceso();
        $mov       = $this->movimientoModel->conDetalles((int) $id, $id_cuenta, $idsPermitidos);
        if (!$mov || $mov['tipo'] !== 'salida') {
            return redirect()->to('/stock/salidas')->with('error', 'Salida no encontrada.');
        }

        return view('stock/movimientos/ver', ['titulo' => 'Detalle de Salida', 'tipo' => 'salida', 'mov' => $mov]);
    }

    public function confirmar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        [, $idsPermitidos] = $this->_acceso();
        $mov       = $this->movimientoModel->conDetalles((int) $id, $id_cuenta, $idsPermitidos);
        if (!$mov || $mov['tipo'] !== 'salida' || $mov['estado'] !== 'borrador') {
            return redirect()->to('/stock/salidas')->with('error', 'La salida no se puede confirmar.');
        }

        $db = db_connect();
        $db->transStart();

        foreach ($mov['detalles'] as $linea) {
            if (!$this->inventarioModel->restar((int) $linea['id_producto'], (int) $mov['id_almacen_origen'], (float) $linea['cantidad'])) {
                $db->transRollback();
                return redirect()->to('/stock/salidas')->with('error', "No hay stock suficiente de «{$linea['producto_nombre']}» para confirmar esta salida.");
            }
        }

        foreach ($mov['detalles'] as $linea) {
            Imputador::imputarSalidaDetalle($linea, $mov);
        }

        $this->movimientoModel->actualizarEstado((int) $id, 'confirmado');
        $db->transComplete();

        return redirect()->to('/stock/salidas')->with('success', 'Salida confirmada. Stock actualizado.');
    }

    public function anular($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        [, $idsPermitidos] = $this->_acceso();
        $mov       = $this->movimientoModel->conDetalles((int) $id, $id_cuenta, $idsPermitidos);
        if (!$mov || $mov['tipo'] !== 'salida' || $mov['estado'] === 'anulado') {
            return redirect()->to('/stock/salidas')->with('error', 'La salida no se puede anular.');
        }

        $db = db_connect();
        $db->transStart();

        if ($mov['estado'] === 'confirmado') {
            foreach ($mov['detalles'] as $linea) {
                $this->inventarioModel->sumar($id_cuenta, (int) $linea['id_producto'], (int) $mov['id_almacen_origen'], (float) $linea['cantidad']);
                Imputador::anularSalidaDetalle($linea);
            }
        }

        $this->movimientoModel->actualizarEstado((int) $id, 'anulado');
        $db->transComplete();

        return redirect()->to('/stock/salidas')->with('success', 'Salida anulada.');
    }

    // -------------------------------------------------------
    // Archivos adjuntos (mismo patrón que Entradas)
    // -------------------------------------------------------

    public function subirArchivo($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        [, $idsPermitidos] = $this->_acceso();
        $mov = $this->movimientoModel->conDetalles((int) $id, $id_cuenta, $idsPermitidos);
        if (!$mov || $mov['tipo'] !== 'salida') {
            return redirect()->to('/stock/salidas')->with('error', 'Salida no encontrada.');
        }

        $archivo = $this->request->getFile('archivo');
        if (!$archivo || !$archivo->isValid()) {
            return redirect()->to('/stock/salidas/ver/' . $id)->with('error', 'Archivo inválido.');
        }

        $mime = $archivo->getClientMimeType();
        $ext  = strtolower($archivo->getClientExtension());
        if (!in_array($mime, self::MIMES_ALLOWED, true) || !in_array($ext, self::EXT_ALLOWED, true)) {
            return redirect()->to('/stock/salidas/ver/' . $id)->with('error', 'Solo se permiten archivos JPG, PNG o PDF.');
        }
        if ($archivo->getSize() > 10 * 1024 * 1024) {
            return redirect()->to('/stock/salidas/ver/' . $id)->with('error', 'El archivo supera el límite de 10 MB.');
        }

        if (!is_dir(self::UPLOAD_PATH) && !mkdir(self::UPLOAD_PATH, 0755, true) && !is_dir(self::UPLOAD_PATH)) {
            log_message('error', '[Salidas] No se pudo crear la carpeta de uploads: ' . self::UPLOAD_PATH);
            return redirect()->to('/stock/salidas/ver/' . $id)->with('error', 'No se pudo guardar el archivo. Avisale al soporte técnico.');
        }

        $nombreArchivo = 'mov_' . $id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destino       = rtrim(self::UPLOAD_PATH, '/') . '/' . $nombreArchivo;
        $movido        = false;

        try {
            $archivo->move(self::UPLOAD_PATH, $nombreArchivo);
            $movido = true;
        } catch (\Throwable $e) {
            log_message('error', '[Salidas] move() falló: ' . $e->getMessage());
        }

        if (!$movido) {
            $origen = $archivo->getTempName();
            if (is_uploaded_file($origen) && @copy($origen, $destino)) {
                @unlink($origen);
                $movido = true;
            }
        }

        if (!$movido) {
            return redirect()->to('/stock/salidas/ver/' . $id)->with('error', 'No se pudo guardar el archivo. Avisale al soporte técnico.');
        }

        db_connect()->table('stock_movimiento_archivos')->insert([
            'id_movimiento'    => $id,
            'nombre_original'  => $archivo->getClientName(),
            'nombre_archivo'   => $nombreArchivo,
            'tipo_mime'        => $mime,
            'tamanio'          => $archivo->getSize(),
            'created_at'       => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/stock/salidas/ver/' . $id)->with('success', 'Archivo subido correctamente.');
    }

    public function eliminarArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/stock/salidas')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (file_exists($ruta)) unlink($ruta);

        db_connect()->table('stock_movimiento_archivos')->where('idarchivo', $idarchivo)->delete();
        return redirect()->to('/stock/salidas/ver/' . $archivo['id_movimiento'])->with('success', 'Archivo eliminado.');
    }

    public function verArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/stock/salidas')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (!file_exists($ruta)) {
            return redirect()->to('/stock/salidas/ver/' . $archivo['id_movimiento'])->with('error', 'Archivo no encontrado en el servidor.');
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
