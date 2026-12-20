<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Filters\ApiKeyFilter;
use App\Models\ArticuloModel;
use CodeIgniter\HTTP\ResponseInterface;

class ArticulosController extends BaseController
{
    protected ArticuloModel $model;

    public function __construct()
    {
        $this->model = new ArticuloModel();
    }

    /**
     * POST /api/v1/articulos
     * Idempotente: si cod_articulo ya existe (dentro de la cuenta de la API Key)
     * retorna 200 con el registro existente, sin modificarlo.
     *
     * Body: {
     *   "cod_articulo": "ART-001",
     *   "descripcion": "Tornillo hexagonal 1/4"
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
            'cod_articulo' => 'required|max_length[14]',
            'descripcion'  => 'required|max_length[200]',
        ])) {
            return $this->response->setStatusCode(422)
                ->setJSON(['error' => 'Validación fallida.', 'detail' => $this->validator->getErrors()]);
        }

        $codArticulo = trim((string) $data['cod_articulo']);

        $existing = $this->model->findByCodigo($cuentaId, $codArticulo);
        if ($existing) {
            return $this->response->setStatusCode(200)
                ->setJSON(['data' => $existing, 'created' => false]);
        }

        $insertData = [
            'cuenta_id'    => $cuentaId,
            'cod_articulo' => $codArticulo,
            'descripcion'  => $data['descripcion'],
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
}
