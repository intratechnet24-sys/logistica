<?php

namespace App\Controllers\Stock;

use App\Controllers\BaseController;
use App\Models\Stock\ProductoModel;
use App\Models\Stock\CategoriaModel;

class Productos extends BaseController
{
    protected ProductoModel  $productoModel;
    protected CategoriaModel $categoriaModel;

    const IMG_PATH = FCPATH . 'uploads/stock_productos/';

    public function __construct()
    {
        $this->productoModel  = new ProductoModel();
        $this->categoriaModel = new CategoriaModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('stock/productos/index', [
            'titulo'    => 'Productos',
            'productos' => $this->productoModel->conCategoria($id_cuenta),
        ]);
    }

    public function ver($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $producto  = $this->productoModel->getUno((int) $id, $id_cuenta);
        if (!$producto) {
            return redirect()->to('/stock/productos')->with('error', 'Producto no encontrado.');
        }

        return view('stock/productos/ver', [
            'titulo'   => 'Detalle del Producto',
            'producto' => $producto,
            'stock'    => $this->productoModel->stockPorAlmacen((int) $id),
        ]);
    }

    public function nuevo()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('stock/productos/form', [
            'titulo'     => 'Nuevo Producto',
            'producto'   => null,
            'categorias' => $this->categoriaModel->getListado($id_cuenta, true),
        ]);
    }

    private function _reglas(): array
    {
        return [
            'codigo' => 'required|max_length[50]',
            'nombre' => 'required|max_length[150]',
        ];
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');

        if (!$this->validate($this->_reglas())) {
            return view('stock/productos/form', [
                'titulo'     => 'Nuevo Producto',
                'producto'   => null,
                'categorias' => $this->categoriaModel->getListado($id_cuenta, true),
                'validation' => $this->validator,
            ]);
        }

        $data = $this->_datosDesdePost($id_cuenta);
        $data['id_cuenta'] = $id_cuenta;
        $data['imagen']    = $this->_subirImagen(null);

        $this->productoModel->save($data);

        return redirect()->to('/stock/productos')->with('success', 'Producto registrado correctamente.');
    }

    public function editar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $producto  = $this->productoModel->getUno((int) $id, $id_cuenta);
        if (!$producto) {
            return redirect()->to('/stock/productos')->with('error', 'Producto no encontrado.');
        }

        return view('stock/productos/form', [
            'titulo'     => 'Editar Producto',
            'producto'   => $producto,
            'categorias' => $this->categoriaModel->getListado($id_cuenta, true),
        ]);
    }

    public function actualizar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $producto  = $this->productoModel->getUno((int) $id, $id_cuenta);
        if (!$producto) {
            return redirect()->to('/stock/productos')->with('error', 'Producto no encontrado.');
        }

        if (!$this->validate($this->_reglas())) {
            return view('stock/productos/form', [
                'titulo'     => 'Editar Producto',
                'producto'   => $producto,
                'categorias' => $this->categoriaModel->getListado($id_cuenta, true),
                'validation' => $this->validator,
            ]);
        }

        $data           = $this->_datosDesdePost($id_cuenta);
        $data['estado'] = $this->request->getPost('estado') ?? 1;
        $nuevaImagen    = $this->_subirImagen($producto['imagen'] ?? null);
        if ($nuevaImagen !== null) {
            $data['imagen'] = $nuevaImagen;
        }

        $this->productoModel->update($id, $data);

        return redirect()->to('/stock/productos')->with('success', 'Producto actualizado correctamente.');
    }

    public function eliminar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $producto  = $this->productoModel->getUno((int) $id, $id_cuenta);
        if ($producto) {
            $this->productoModel->update($id, ['estado' => 0]);
        }
        return redirect()->to('/stock/productos')->with('success', 'Producto desactivado.');
    }

    /**
     * GET stock/productos/buscar?q=... — typeahead usado por los formularios
     * de movimiento (entradas/salidas/transferencias).
     */
    public function buscar()
    {
        $id_cuenta = (int) session('id_cuenta');
        $q         = trim((string) $this->request->getGet('q'));
        if ($q === '') {
            return $this->response->setJSON([]);
        }

        return $this->response->setJSON($this->productoModel->buscar($id_cuenta, $q));
    }

    private function _datosDesdePost(int $id_cuenta): array
    {
        $p = $this->request->getPost();
        return [
            'codigo'         => strtoupper(trim($p['codigo'])),
            'codigo_barras'  => $p['codigo_barras'] ?: null,
            'nombre'         => trim($p['nombre']),
            'descripcion'    => $p['descripcion'] ?? null,
            'id_categoria'   => !empty($p['id_categoria']) ? (int) $p['id_categoria'] : null,
            'unidad_medida'  => $p['unidad_medida'] ?: 'unidad',
            'precio_costo'   => (float) str_replace(',', '.', $p['precio_costo'] ?? 0),
            'precio_venta'   => (float) str_replace(',', '.', $p['precio_venta'] ?? 0),
            'stock_minimo'   => (float) str_replace(',', '.', $p['stock_minimo'] ?? 0),
            'stock_maximo'   => $p['stock_maximo'] !== '' ? (float) str_replace(',', '.', $p['stock_maximo']) : null,
        ];
    }

    /**
     * Sube la imagen del producto si se adjuntó una nueva, borrando la
     * anterior ($imagenActual) si corresponde. Devuelve el nombre de archivo
     * nuevo, o null si no se subió nada (en ese caso el llamador no debe
     * tocar el campo 'imagen').
     */
    private function _subirImagen(?string $imagenActual): ?string
    {
        $archivo = $this->request->getFile('imagen');
        if (!$archivo || !$archivo->isValid()) {
            return null;
        }

        $mime = $archivo->getClientMimeType();
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'])) {
            return null;
        }

        if (!is_dir(self::IMG_PATH)) {
            mkdir(self::IMG_PATH, 0755, true);
        }

        if ($imagenActual && file_exists(self::IMG_PATH . $imagenActual)) {
            unlink(self::IMG_PATH . $imagenActual);
        }

        $nombre = $archivo->getRandomName();
        $archivo->move(self::IMG_PATH, $nombre);

        return $nombre;
    }
}
