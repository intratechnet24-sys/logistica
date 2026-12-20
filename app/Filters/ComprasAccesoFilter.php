<?php

namespace App\Filters;

use App\Models\Stock\ComprasRolModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Permite el paso a administradores de la cuenta, y a cualquier otro
 * usuario que tenga al menos un rol de compras (solicitante, aprobador o
 * compras) asignado en /stock/roles-compras. El rol específico necesario
 * para cada acción lo resuelve cada controlador — este filtro solo decide
 * si puede entrar a la sección.
 */
class ComprasAccesoFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session('rol_activo') === 'administrador') {
            return null;
        }

        $idUsuario = (int) session('id_usuario');
        $idCuenta  = (int) session('id_cuenta');

        if ((new ComprasRolModel())->tieneAlgunRol($idUsuario, $idCuenta)) {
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
