<?php

namespace App\Models\Stock\Compras;

use CodeIgniter\Model;

class SolicitudModel extends Model
{
    protected $table            = 'solicitudes_pedido';
    protected $primaryKey       = 'id_solicitud';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_cuenta', 'numero', 'fecha', 'id_usuario_solicitante', 'id_centro_costo', 'motivo',
        'estado', 'id_usuario_aprobador', 'fecha_aprobacion', 'motivo_rechazo', 'id_orden_trabajo',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function generarNumero(int $id_cuenta): string
    {
        $periodo = date('Ym');
        $like    = 'SP-' . $periodo . '%';

        $ultimo = $this->where('id_cuenta', $id_cuenta)
            ->like('numero', $like, 'none')
            ->orderBy('id_solicitud', 'DESC')
            ->first();

        $siguiente = 1;
        if ($ultimo && preg_match('/(\d+)$/', $ultimo['numero'], $m)) {
            $siguiente = (int) $m[1] + 1;
        }

        return sprintf('SP-%s-%04d', $periodo, $siguiente);
    }

    public function getListado(int $id_cuenta): array
    {
        return $this->db->table('solicitudes_pedido s')
            ->select('s.*, cc.nombre AS centro_costo_nombre, u.nombre AS solicitante_nombre, u.apellido AS solicitante_apellido')
            ->join('centros_costo cc', 'cc.id_centro_costo = s.id_centro_costo', 'left')
            ->join('usuarios u',       'u.id_usuario = s.id_usuario_solicitante', 'left')
            ->where('s.id_cuenta', $id_cuenta)
            ->orderBy('s.id_solicitud', 'DESC')
            ->get()->getResultArray();
    }

    public function getPendientes(int $id_cuenta): array
    {
        return $this->db->table('solicitudes_pedido s')
            ->select('s.*, cc.nombre AS centro_costo_nombre, u.nombre AS solicitante_nombre, u.apellido AS solicitante_apellido')
            ->join('centros_costo cc', 'cc.id_centro_costo = s.id_centro_costo', 'left')
            ->join('usuarios u',       'u.id_usuario = s.id_usuario_solicitante', 'left')
            ->where('s.id_cuenta', $id_cuenta)
            ->where('s.estado', 'pendiente')
            ->orderBy('s.id_solicitud', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Solicitudes de pedido vinculadas a una OT (botón "Pedir a Compras").
     */
    public function getDeOrdenTrabajo(int $idOt): array
    {
        return $this->db->table('solicitudes_pedido s')
            ->select('s.*, cc.nombre AS centro_costo_nombre')
            ->join('centros_costo cc', 'cc.id_centro_costo = s.id_centro_costo', 'left')
            ->where('s.id_orden_trabajo', $idOt)
            ->orderBy('s.id_solicitud', 'DESC')
            ->get()->getResultArray();
    }

    public function getUno(int $id, int $id_cuenta): ?array
    {
        $row = $this->find($id);
        if (!$row || (int) $row['id_cuenta'] !== $id_cuenta) {
            return null;
        }
        return $row;
    }

    /**
     * Cabecera + ítems (con nombre/código del producto cuando hay artículo elegido).
     */
    public function conItems(int $id, int $id_cuenta): ?array
    {
        $solicitud = $this->db->table('solicitudes_pedido s')
            ->select('s.*, cc.nombre AS centro_costo_nombre, u.nombre AS solicitante_nombre, u.apellido AS solicitante_apellido, ua.nombre AS aprobador_nombre, ua.apellido AS aprobador_apellido')
            ->join('centros_costo cc', 'cc.id_centro_costo = s.id_centro_costo', 'left')
            ->join('usuarios u',       'u.id_usuario = s.id_usuario_solicitante', 'left')
            ->join('usuarios ua',      'ua.id_usuario = s.id_usuario_aprobador', 'left')
            ->where('s.id_solicitud', $id)
            ->get()->getRowArray();

        if (!$solicitud || (int) $solicitud['id_cuenta'] !== $id_cuenta) {
            return null;
        }

        $solicitud['items'] = $this->db->table('solicitud_items si')
            ->select('si.*, p.codigo, p.nombre AS producto_nombre, p.unidad_medida')
            ->join('stock_productos p', 'p.id_producto = si.id_producto', 'left')
            ->where('si.id_solicitud', $id)
            ->get()->getResultArray();

        return $solicitud;
    }

    /**
     * Crea la cabecera (estado 'borrador') junto con sus ítems, en una
     * transacción. $items: array de ['id_producto'?, 'descripcion'?, 'cantidad', 'unidad'?].
     * Devuelve el id de la solicitud creada, o null si no había ítems válidos.
     */
    public function crearConItems(array $cabecera, array $items): ?int
    {
        $itemsValidos = array_filter($items, fn ($i) => (!empty($i['id_producto']) || trim((string) ($i['descripcion'] ?? '')) !== '') && (float) ($i['cantidad'] ?? 0) > 0);
        if (empty($itemsValidos)) {
            return null;
        }

        $db = $this->db;
        $db->transStart();

        $this->insert($cabecera);
        $idSolicitud = $this->getInsertID();

        $this->_insertarItems($idSolicitud, $itemsValidos);

        $db->transComplete();
        return $idSolicitud;
    }

    /**
     * Reemplaza todos los ítems de una solicitud (borra e inserta, mismo
     * patrón que AlmacenEncargadoModel::sincronizarEncargados()). Solo
     * tiene sentido mientras la solicitud está en 'borrador' — el
     * controller es responsable de chequear el estado antes de llamarla.
     */
    public function actualizarItems(int $idSolicitud, array $items): bool
    {
        $itemsValidos = array_filter($items, fn ($i) => (!empty($i['id_producto']) || trim((string) ($i['descripcion'] ?? '')) !== '') && (float) ($i['cantidad'] ?? 0) > 0);
        if (empty($itemsValidos)) {
            return false;
        }

        $this->db->table('solicitud_items')->where('id_solicitud', $idSolicitud)->delete();
        $this->_insertarItems($idSolicitud, $itemsValidos);
        return true;
    }

    private function _insertarItems(int $idSolicitud, array $itemsValidos): void
    {
        $tabla = $this->db->table('solicitud_items');
        foreach ($itemsValidos as $i) {
            $tabla->insert([
                'id_solicitud' => $idSolicitud,
                'id_producto'  => !empty($i['id_producto']) ? (int) $i['id_producto'] : null,
                'descripcion'  => $i['descripcion'] ?? null,
                'cantidad'     => (float) $i['cantidad'],
                'unidad'       => $i['unidad'] ?? null,
            ]);
        }
    }

    public function cambiarEstado(int $id, string $estado, array $extra = []): void
    {
        $this->update($id, array_merge(['estado' => $estado], $extra));
    }
}
