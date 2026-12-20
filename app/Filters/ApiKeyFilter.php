<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class ApiKeyFilter implements FilterInterface
{
    private static ?int $cuentaId = null;

    public function before(RequestInterface $request, $arguments = null)
    {
        $apiKey = $request->getHeaderLine('X-API-Key');
        $mapa   = $this->parseKeys(env('API_KEYS', ''));

        if ($apiKey === '' || !isset($mapa[$apiKey])) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['error' => 'API Key inválida o ausente.']);
        }

        self::$cuentaId = $mapa[$apiKey];
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    public static function getCuentaId(): int
    {
        return self::$cuentaId ?? 0;
    }

    /**
     * Convierte "key1:cuenta1,key2:cuenta2" en ['key1' => cuenta1, 'key2' => cuenta2].
     * Cada API Key pertenece a una única cuenta, que es la que se usa para
     * filtrar/asignar todos los datos que entran por esta API.
     */
    private function parseKeys(string $config): array
    {
        $mapa = [];
        foreach (explode(',', $config) as $par) {
            $par = trim($par);
            if ($par === '' || !str_contains($par, ':')) {
                continue;
            }
            [$key, $cuentaId] = explode(':', $par, 2);
            $mapa[trim($key)] = (int) trim($cuentaId);
        }
        return $mapa;
    }
}
