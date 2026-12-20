<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Filters\ApiKeyFilter;
use App\Models\ClienteModel;
use App\Models\Gva12Model;
use App\Models\Gva53Model;
use CodeIgniter\HTTP\ResponseInterface;

class MovimientosController extends BaseController
{
    protected ClienteModel $clienteModel;
    protected Gva12Model   $gva12;
    protected Gva53Model   $gva53;

    public function __construct()
    {
        $this->clienteModel = new ClienteModel();
        $this->gva12        = new Gva12Model();
        $this->gva53        = new Gva53Model();
    }

    /**
     * POST /api/v1/clientes/{cod_cliente}/movimientos
     *
     * Body: {
     *   "N_comp": "FAC0000001",
     *   "T_comp": "FAC",
     *   "Fecha":  "2026-08-21",
     *   "Filler": "opcional",
     *   "lineas": [
     *     { "cod_articu": "ART-001", "cantidad": 3, "Precio": 1500.00 },
     *     { "cod_articu": "ART-002", "cantidad": 1, "Precio": 800.50, "Filler": "opcional" }
     *   ]
     * }
     *
     * Inserción transaccional: GVA12 primero, luego todas las líneas en GVA53.
     * Si ya existe N_comp + T_comp (dentro de la cuenta) → 409 Conflict.
     */
    public function create(string $codigo): ResponseInterface
    {
        $cuentaId = ApiKeyFilter::getCuentaId();

        $cliente = $this->clienteModel->findByCodigo($cuentaId, $codigo);
        if (!$cliente) {
            return $this->response->setStatusCode(404)
                ->setJSON(['error' => "Cliente '{$codigo}' no encontrado."]);
        }

        $data = $this->request->getJSON(true);
        if (empty($data)) {
            return $this->response->setStatusCode(400)
                ->setJSON(['error' => 'El body debe ser JSON válido.']);
        }

        $lineas = $data['lineas'] ?? [];
        if (empty($lineas) || !is_array($lineas)) {
            return $this->response->setStatusCode(422)
                ->setJSON(['error' => '"lineas" es requerido y debe tener al menos un elemento.']);
        }

        if (!$this->validateData($data, [
            'N_comp' => 'required|max_length[15]',
            'T_comp' => 'required|max_length[3]',
            'Fecha'  => 'permit_empty|valid_date[Y-m-d]',
        ])) {
            return $this->response->setStatusCode(422)
                ->setJSON(['error' => 'Validación fallida.', 'detail' => $this->validator->getErrors()]);
        }

        if ($this->gva12->existeComprobante($cuentaId, $data['N_comp'], $data['T_comp'])) {
            return $this->response->setStatusCode(409)
                ->setJSON(['error' => "El comprobante N_comp={$data['N_comp']} T_comp={$data['T_comp']} ya existe."]);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $cabecera = [
            'cuenta_id'  => $cuentaId,
            'Cod_client' => $codigo,
            'Fecha'      => $data['Fecha'] ?? date('Y-m-d'),
            'N_comp'     => $data['N_comp'],
            'T_comp'     => $data['T_comp'],
            'Filler'     => $data['Filler'] ?? null,
        ];

        if (!$this->gva12->insert($cabecera)) {
            $db->transRollback();
            return $this->response->setStatusCode(422)
                ->setJSON(['error' => 'Error al insertar cabecera GVA12.', 'detail' => $this->gva12->errors()]);
        }

        $errores = [];
        foreach ($lineas as $i => $linea) {
            $fila = [
                'cuenta_id'  => $cuentaId,
                'N_comp'     => $cabecera['N_comp'],
                'T_comp'     => $cabecera['T_comp'],
                'cod_articu' => $linea['cod_articu'] ?? '',
                'cantidad'   => $linea['cantidad']   ?? 0,
                'Precio'     => $linea['Precio']     ?? 0,
                'Filler'     => $linea['Filler']     ?? null,
            ];

            if (!$this->gva53->insert($fila)) {
                $errores["linea_{$i}"] = $this->gva53->errors();
            }
        }

        if (!empty($errores)) {
            $db->transRollback();
            return $this->response->setStatusCode(422)
                ->setJSON(['error' => 'Error en líneas GVA53.', 'detail' => $errores]);
        }

        $db->transComplete();

        if (!$db->transStatus()) {
            return $this->response->setStatusCode(500)
                ->setJSON(['error' => 'Error al confirmar la transacción.']);
        }

        return $this->response->setStatusCode(201)->setJSON([
            'data' => [
                'cabecera' => $cabecera,
                'lineas'   => $this->gva53->getLineas($cuentaId, $cabecera['N_comp'], $cabecera['T_comp']),
            ],
        ]);
    }

    /**
     * GET /api/v1/clientes/{cod_cliente}/movimientos?desde=&hasta=&limit=
     *
     * Retorna cabeceras GVA12 con sus líneas GVA53 anidadas.
     */
    public function index(string $codigo): ResponseInterface
    {
        $cuentaId = ApiKeyFilter::getCuentaId();

        $cliente = $this->clienteModel->findByCodigo($cuentaId, $codigo);
        if (!$cliente) {
            return $this->response->setStatusCode(404)
                ->setJSON(['error' => "Cliente '{$codigo}' no encontrado."]);
        }

        $limit = min((int) ($this->request->getGet('limit') ?? 50), 200);
        $desde = $this->request->getGet('desde') ?? '';
        $hasta = $this->request->getGet('hasta') ?? '';

        $encabezados = $this->gva12->getPorCliente($cuentaId, $codigo, $desde, $hasta, $limit);

        $resultado = array_map(function ($enc) use ($cuentaId) {
            $enc['lineas'] = $this->gva53->getLineas($cuentaId, $enc['N_comp'], $enc['T_comp']);
            return $enc;
        }, $encabezados);

        return $this->response->setStatusCode(200)->setJSON([
            'data'  => $resultado,
            'total' => count($resultado),
        ]);
    }
}
