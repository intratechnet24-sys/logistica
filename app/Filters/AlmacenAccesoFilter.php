<?php

namespace App\Filters;

use App\Models\Stock\AlmacenEncargadoModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Permite el paso a administradores de la cuenta, y a cualquier otro
 * usuario (colaborador) que sea encargado de al menos un almacén. El
 * alcance real (a qué almacenes puede entrar) lo resuelve cada
 * controlador — este filtro solo decide si puede entrar a la sección.
 */
class AlmacenAccesoFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session('rol_activo') === 'administrador') {
            return null;
        }

        $idUsuario = (int) session('id_usuario');
        $idCuenta  = (int) session('id_cuenta');

        $esEncargado = (new AlmacenEncargadoModel())->esEncargadoDeAlgunAlmacen($idUsuario, $idCuenta);
        if ($esEncargado) {
            return null;
        }

        session()->setFlashdata('error', 'No tenés acceso a esta sección.');
        return redirect()->to(base_url('/'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
