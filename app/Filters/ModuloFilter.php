<?php

namespace App\Filters;

use Config\Modulos;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ModuloFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $deshabilitados = session('modulos_deshabilitados') ?? [];

        if (empty($deshabilitados)) {
            return null;
        }

        $uri = ltrim(uri_string(), '/');

        foreach (Modulos::$items as $key => $modulo) {
            foreach ($modulo['prefijos'] as $prefijo) {
                if (str_starts_with($uri, $prefijo)) {
                    if (in_array($key, $deshabilitados)) {
                        session()->setFlashdata('error', 'Esta sección no está disponible para tu cuenta.');
                        return redirect()->to(base_url('/'));
                    }
                    return null;
                }
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
