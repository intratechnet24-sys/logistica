<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Restringe un grupo de rutas a usuarios con rol_activo = 'administrador'.
 * Se aplica por grupo de rutas (no global), igual que el resto de los
 * filtros de esta app.
 */
class SoloAdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session('rol_activo') !== 'administrador') {
            session()->setFlashdata('error', 'Esta sección es solo para administradores de la cuenta.');
            return redirect()->to(base_url('/'));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
