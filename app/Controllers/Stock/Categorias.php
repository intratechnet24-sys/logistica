<?php

namespace App\Controllers\Stock;

use App\Controllers\BaseController;
use App\Models\Stock\CategoriaModel;

class Categorias extends BaseController
{
    protected CategoriaModel $categoriaModel;

    public function __construct()
    {
        $this->categoriaModel = new CategoriaModel();
    }

    public function index()
    {
        return view('stock/categorias/index', [
            'titulo'     => 'Categorías de Stock',
            'categorias' => $this->categoriaModel->getListado(session('id_cuenta')),
        ]);
    }

    public function nuevo()
    {
        return view('stock/categorias/form', [
            'titulo'    => 'Nueva Categoría',
            'categoria' => null,
        ]);
    }

    public function guardar()
    {
        $rules = ['nombre' => 'required|max_length[100]'];
        if (!$this->validate($rules)) {
            return view('stock/categorias/form', [
                'titulo'     => 'Nueva Categoría',
                'categoria'  => null,
                'validation' => $this->validator,
            ]);
        }

        $this->categoriaModel->save([
            'id_cuenta'   => session('id_cuenta') ?: null,
            'nombre'      => $this->request->getPost('nombre'),
            'descripcion' => $this->request->getPost('descripcion'),
            'estado'      => 1,
        ]);

        return redirect()->to('/stock/categorias')->with('success', 'Categoría registrada correctamente.');
    }

    public function editar($id)
    {
        $categoria = $this->categoriaModel->getUna((int) $id, (int) session('id_cuenta'));
        if (!$categoria) {
            return redirect()->to('/stock/categorias')->with('error', 'Categoría no encontrada.');
        }

        return view('stock/categorias/form', [
            'titulo'    => 'Editar Categoría',
            'categoria' => $categoria,
        ]);
    }

    public function actualizar($id)
    {
        $categoria = $this->categoriaModel->getUna((int) $id, (int) session('id_cuenta'));
        if (!$categoria) {
            return redirect()->to('/stock/categorias')->with('error', 'Categoría no encontrada.');
        }

        $rules = ['nombre' => 'required|max_length[100]'];
        if (!$this->validate($rules)) {
            return view('stock/categorias/form', [
                'titulo'     => 'Editar Categoría',
                'categoria'  => $categoria,
                'validation' => $this->validator,
            ]);
        }

        $this->categoriaModel->update($id, [
            'nombre'      => $this->request->getPost('nombre'),
            'descripcion' => $this->request->getPost('descripcion'),
            'estado'      => $this->request->getPost('estado') ?? 1,
        ]);

        return redirect()->to('/stock/categorias')->with('success', 'Categoría actualizada correctamente.');
    }

    public function eliminar($id)
    {
        $categoria = $this->categoriaModel->getUna((int) $id, (int) session('id_cuenta'));
        if ($categoria) {
            $this->categoriaModel->update($id, ['estado' => 0]);
        }
        return redirect()->to('/stock/categorias')->with('success', 'Categoría desactivada.');
    }
}
