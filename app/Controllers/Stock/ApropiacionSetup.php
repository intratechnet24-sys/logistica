<?php

namespace App\Controllers\Stock;

use App\Controllers\BaseController;
use App\Models\Stock\Compras\ApropiacionSetupModel;
use App\Models\Stock\CategoriaModel;
use App\Models\Stock\ProductoModel;
use App\Models\Stock\CentroCostoModel;

class ApropiacionSetup extends BaseController
{
    protected ApropiacionSetupModel $setupModel;
    protected CategoriaModel $categoriaModel;
    protected ProductoModel $productoModel;
    protected CentroCostoModel $centroModel;

    public function __construct()
    {
        $this->setupModel    = new ApropiacionSetupModel();
        $this->categoriaModel = new CategoriaModel();
        $this->productoModel  = new ProductoModel();
        $this->centroModel    = new CentroCostoModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('stock/compras/apropiacion_setup/index', [
            'titulo' => 'Setup de Apropiación',
            'filas'  => $this->setupModel->getListado($id_cuenta),
        ]);
    }

    public function nuevo()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('stock/compras/apropiacion_setup/form', [
            'titulo'     => 'Nuevo Setup de Apropiación',
            'setup'      => null,
            'categorias' => $this->categoriaModel->getListado($id_cuenta, true),
            'productos'  => $this->productoModel->conCategoria($id_cuenta, true),
            'centros'    => $this->centroModel->getListado($id_cuenta),
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');
        [$idCategoria, $idProducto, $error] = $this->_validarTipo($id_cuenta, null);
        if ($error) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $idCentro = (int) $this->request->getPost('id_centro_costo');
        if (!$this->centroModel->getUno($idCentro, $id_cuenta)) {
            return redirect()->back()->withInput()->with('error', 'Elegí un centro de costo válido.');
        }

        $pct = (float) $this->request->getPost('porcentaje');
        $errorSuma = $this->_errorSuma($id_cuenta, $idCategoria, $idProducto, $pct, null);
        if ($errorSuma) {
            return redirect()->back()->withInput()->with('error', $errorSuma);
        }

        $this->setupModel->insert([
            'id_cuenta'       => $id_cuenta,
            'id_categoria'    => $idCategoria,
            'id_producto'     => $idProducto,
            'id_centro_costo' => $idCentro,
            'porcentaje'      => $pct,
        ]);

        return redirect()->to('/stock/apropiacion-setup')->with('success', 'Setup creado correctamente.');
    }

    public function eliminar($id)
    {
        $setup = $this->setupModel->getUno((int) $id, (int) session('id_cuenta'));
        if ($setup) {
            $this->setupModel->delete($id);
        }
        return redirect()->to('/stock/apropiacion-setup')->with('success', 'Setup eliminado.');
    }

    private function _validarTipo(int $id_cuenta, ?int $excluirId): array
    {
        $idCategoria = $this->request->getPost('id_categoria') ?: null;
        $idProducto  = $this->request->getPost('id_producto') ?: null;

        if (($idCategoria && $idProducto) || (!$idCategoria && !$idProducto)) {
            return [null, null, 'Elegí categoría o producto, no los dos ni ninguno.'];
        }

        if ($idCategoria && !$this->categoriaModel->getUna((int) $idCategoria, $id_cuenta)) {
            return [null, null, 'Categoría inválida.'];
        }
        if ($idProducto && !$this->productoModel->getUno((int) $idProducto, $id_cuenta)) {
            return [null, null, 'Producto inválido.'];
        }

        return [$idCategoria ? (int) $idCategoria : null, $idProducto ? (int) $idProducto : null, null];
    }

    private function _errorSuma(int $id_cuenta, ?int $idCategoria, ?int $idProducto, float $pct, ?int $excluirId): ?string
    {
        if ($pct <= 0 || $pct > 100) {
            return 'El porcentaje tiene que estar entre 0 y 100.';
        }
        $suma = $this->setupModel->sumaExistente($id_cuenta, $idCategoria, $idProducto, $excluirId);
        if ($suma + $pct > 100.001) {
            return "La suma de porcentajes para ese " . ($idProducto ? 'producto' : 'categoría') . " superaría el 100% (ya hay {$suma}% configurado).";
        }
        return null;
    }
}
