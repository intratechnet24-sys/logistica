<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Filters\ApiKeyFilter;
use App\Models\ClienteModel;
use CodeIgniter\HTTP\ResponseInterface;

class ClientesController extends BaseController
{
    protected ClienteModel $model;

    public function __construct()
    {
        $this->model = new ClienteModel();
    }

    /**
     * POST /api/v1/clientes
     * Idempotente: si cod_cliente ya existe (dentro de la cuenta de la API Key)
     * retorna 200 con el registro existente en lugar de duplicarlo.
     *
     * Body: {
     *   "cod_cliente": "CLI001",
     *   "razon_social": "Empresa SA",
     *   "cuit": "30-12345678-9",
     *   "direccion": "Av. Siempreviva 123",
     *   "id_provincia": 18,
     *   "id_localidad": 239,
     *   "lat": -31.53,
     *   "lng": -68.50
     * }
     */
    public function create(): ResponseInterface
    {
        $cuentaId = ApiKeyFilter::getCuentaId();
        $data     = $this->request->getJSON(true);

        if (empty($data)) {
            return $this->response->setStatusCode(400)
                ->setJSON(['error' => 'El body debe ser JSON válido.']);
        }

        if (!$this->validateData($data, [
            'cod_cliente'  => 'required|max_length[30]',
            'razon_social' => 'required|max_length[150]',
            'cuit'         => 'required|regex_match[/^\d{2}-\d{8}-\d{1}$/]',
        ], [
            'cuit' => ['regex_match' => 'El CUIT debe tener el formato 20-12345678-9.'],
        ])) {
            return $this->response->setStatusCode(422)
                ->setJSON(['error' => 'Validación fallida.', 'detail' => $this->validator->getErrors()]);
        }

        $codCliente = trim((string) $data['cod_cliente']);

        $existing = $this->model->findByCodigo($cuentaId, $codCliente);
        if ($existing) {
            return $this->response->setStatusCode(200)
                ->setJSON(['data' => $existing, 'created' => false]);
        }

        $insertData = [
            'cuenta_id'    => $cuentaId,
            'cod_cliente'  => $codCliente,
            'razon_social' => $data['razon_social'],
            'cuit'         => $data['cuit'],
            'direccion'    => $data['direccion'] ?? null,
            'id_provincia' => $data['id_provincia'] ?? null,
            'id_localidad' => $data['id_localidad'] ?? null,
            'lat'          => $data['lat'] ?? null,
            'lng'          => $data['lng'] ?? null,
        ];

        if (!$this->model->insert($insertData)) {
            return $this->response->setStatusCode(422)
                ->setJSON(['error' => 'Validación fallida.', 'detail' => $this->model->errors()]);
        }

        return $this->response->setStatusCode(201)->setJSON([
            'data'    => $this->model->find($this->model->getInsertID()),
            'created' => true,
        ]);
    }

    /**
     * GET /api/v1/clientes/{cod_cliente}
     */
    public function show(string $codigo): ResponseInterface
    {
        $cuentaId = ApiKeyFilter::getCuentaId();
        $cliente  = $this->model->findByCodigo($cuentaId, $codigo);

        if (!$cliente) {
            return $this->response->setStatusCode(404)
                ->setJSON(['error' => "Cliente '{$codigo}' no encontrado."]);
        }

        return $this->response->setStatusCode(200)->setJSON(['data' => $cliente]);
    }
}
