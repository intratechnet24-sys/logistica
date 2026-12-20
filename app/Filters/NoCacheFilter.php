<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Evita que el navegador (o un proxy) cachee páginas autenticadas. Sin esto,
 * en una PC/navegador compartido, "Atrás" puede mostrar el dashboard u otra
 * pantalla del usuario anterior con datos de su cuenta/rol.
 */
class NoCacheFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private')
                  ->setHeader('Pragma', 'no-cache');
        return $response;
    }
}
