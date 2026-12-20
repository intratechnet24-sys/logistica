<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ConductorFilter implements FilterInterface
{
    // URIs permitidas de forma exacta (no sus sub-rutas) para conductores
    private array $permitidosExactos = [
        'equipos',
    ];

    // Prefijos de URI permitidos para conductores
    private array $permitidos = [
        'circuitos',
        'clientes',
        'equipos/ver',
        'checklists/responder',
        'checklists/guardar-respuesta',
        'checklists/respuestas',
        'checklists/ver-respuesta',
        'rutas/iniciar',
        'rutas/visita',
        'rutas/finalizar',
        'perfil',
        'auth',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (session('rol_activo') !== 'conductor') {
            return null;
        }

        $uri = ltrim(uri_string(), '/');

        // Dashboard → redirigir silenciosamente a circuitos
        if ($uri === '') {
            return redirect()->to(base_url('circuitos'));
        }

        if (in_array($uri, $this->permitidosExactos, true)) {
            return null;
        }

        foreach ($this->permitidos as $prefijo) {
            if (str_starts_with($uri, $prefijo)) return null;
        }

        session()->setFlashdata('error', 'No tenés permisos para acceder a esa sección.');
        return redirect()->to(base_url('circuitos'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
