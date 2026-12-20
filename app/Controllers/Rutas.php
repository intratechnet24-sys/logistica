<?php

namespace App\Controllers;

use App\Models\RutaModel;

class Rutas extends BaseController
{
    protected $rutaModel;

    public function __construct()
    {
        $this->rutaModel = new RutaModel();
    }

    private function json(array $data): \CodeIgniter\HTTP\ResponseInterface
    {
        $data['csrf_hash'] = csrf_hash();
        return $this->response->setContentType('application/json')->setBody(json_encode($data));
    }

    public function iniciar()
    {
        $id_usuario  = (int)session('id_usuario');
        $id_circuito = (int)$this->request->getPost('id_circuito');
        $lat         = $this->request->getPost('lat');
        $lng         = $this->request->getPost('lng');

        $existing = $this->rutaModel->getRutaActiva($id_circuito, $id_usuario);
        if ($existing) {
            return $this->json(['ok' => true, 'id_ruta' => (int)$existing['id_ruta'], 'existente' => true]);
        }

        $id_ruta = $this->rutaModel->insert([
            'id_circuito'  => $id_circuito,
            'id_usuario'   => $id_usuario,
            'fecha_inicio' => date('Y-m-d H:i:s'),
            'lat_inicio'   => $lat ?: null,
            'lng_inicio'   => $lng ?: null,
            'estado'       => 'activa',
        ]);

        return $this->json(['ok' => true, 'id_ruta' => (int)$id_ruta]);
    }

    public function visita()
    {
        $id_usuario = (int)session('id_usuario');
        $id_ruta    = (int)$this->request->getPost('id_ruta');
        $cliente_id = (int)$this->request->getPost('cliente_id');
        $lat        = $this->request->getPost('lat');
        $lng        = $this->request->getPost('lng');
        $estado     = $this->request->getPost('estado') === 'ausente' ? 'ausente' : 'visitado';

        $ruta = $this->rutaModel->find($id_ruta);
        if (!$ruta || (int)$ruta['id_usuario'] !== $id_usuario || $ruta['estado'] !== 'activa') {
            return $this->json(['ok' => false, 'error' => 'Ruta inválida.']);
        }

        $db       = db_connect();
        $existing = $db->table('detalle_rutas')
                       ->where('id_ruta', $id_ruta)
                       ->where('cliente_id', $cliente_id)
                       ->get()->getRowArray();

        $ahora = date('Y-m-d H:i:s');
        if ($existing) {
            $db->table('detalle_rutas')->where('id_detalle', $existing['id_detalle'])->update([
                'lat'        => $lat ?: null,
                'lng'        => $lng ?: null,
                'fecha_hora' => $ahora,
                'estado'     => $estado,
            ]);
            $id_detalle = (int)$existing['id_detalle'];
        } else {
            $db->table('detalle_rutas')->insert([
                'id_ruta'    => $id_ruta,
                'cliente_id' => $cliente_id,
                'lat'        => $lat ?: null,
                'lng'        => $lng ?: null,
                'fecha_hora' => $ahora,
                'estado'     => $estado,
            ]);
            $id_detalle = (int)$db->insertID();
        }

        return $this->json([
            'ok'         => true,
            'id_detalle' => $id_detalle,
            'estado'     => $estado,
            'fecha_hora' => $ahora,
        ]);
    }

    public function finalizar()
    {
        $id_usuario = (int)session('id_usuario');
        $id_ruta    = (int)$this->request->getPost('id_ruta');

        $ruta = $this->rutaModel->find($id_ruta);
        if (!$ruta || (int)$ruta['id_usuario'] !== $id_usuario) {
            return $this->json(['ok' => false, 'error' => 'Ruta inválida.']);
        }

        $this->rutaModel->update($id_ruta, [
            'estado'    => 'finalizada',
            'fecha_fin' => date('Y-m-d H:i:s'),
        ]);

        return $this->json(['ok' => true]);
    }

    // ── Vistas administrativas ────────────────────────────────

    public function visitas()
    {
        $id_cuenta = (int)session('id_cuenta');
        if (!$id_cuenta) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa.');
        }

        $visitas = $this->rutaModel->getVisitasListado($id_cuenta);

        // Zonas únicas para el filtro
        $zonas = [];
        foreach ($visitas as $v) {
            $z = $v['zona'] ?? '';
            if ($z && !\in_array($z, $zonas)) $zonas[] = $z;
        }
        sort($zonas);

        return view('rutas/visitas', [
            'titulo'  => 'Visitas de Clientes',
            'visitas' => $visitas,
            'zonas'   => $zonas,
        ]);
    }

    public function listado()
    {
        $id_cuenta = (int)session('id_cuenta');
        if (!$id_cuenta) {
            return redirect()->to('/cuentas')->with('error', 'Seleccioná una cuenta activa.');
        }
        return view('rutas/index', [
            'titulo' => 'Historial de Rutas',
            'rutas'  => $this->rutaModel->getListadoCuenta($id_cuenta),
        ]);
    }

    public function verDetalle($id)
    {
        $id_cuenta = (int)session('id_cuenta');
        $ruta      = $this->rutaModel->getRutaConInfo((int)$id);

        if (!$ruta || (int)$ruta['cuenta_id'] !== $id_cuenta) {
            return redirect()->to('/rutas')->with('error', 'Ruta no encontrada.');
        }

        $detalles    = $this->rutaModel->getDetallesConCliente((int)$id);
        $visitas_map = [];
        foreach ($detalles as $d) {
            if ($d['cliente_id']) $visitas_map[(int)$d['cliente_id']] = $d;
        }

        // Todos los clientes del circuito en orden de visita
        $clientes_circuito = db_connect()
            ->table('circuito_clientes cc')
            ->select('cc.cliente_id, cc.orden, cl.razon_social, cl.direccion, cl.lat, cl.lng')
            ->join('clientes cl', 'cl.id = cc.cliente_id', 'left')
            ->where('cc.circuito_id', $ruta['id_circuito'])
            ->orderBy('cc.orden', 'ASC')
            ->get()->getResultArray();

        return view('rutas/ver', [
            'titulo'            => 'Ruta — Circuito ' . esc($ruta['nro_circuito']),
            'ruta'              => $ruta,
            'clientes_circuito' => $clientes_circuito,
            'visitas_map'       => $visitas_map,
            'puntos_json'       => json_encode(
                array_values(array_filter($detalles, fn($d) => $d['lat'] && $d['lng'])),
                JSON_HEX_TAG
            ),
        ]);
    }
}
