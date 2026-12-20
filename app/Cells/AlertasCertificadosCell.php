<?php

namespace App\Cells;

use App\Models\CertificadoModel;
use App\Models\DocumentacionModel;
use App\Models\ServicioModel;
use CodeIgniter\View\Cells\Cell;

class AlertasCertificadosCell extends Cell
{
    public function render(): string
    {
        $certModel = new CertificadoModel();
        $docModel  = new DocumentacionModel();
        $hoy       = date('Y-m-d');
        $id_cuenta = session('id_cuenta');

        // Certificados vencidos
        $qVenc = $certModel->db->table('certificados cert')
            ->select('cert.*, c.tipo, c.seccion, ta.nombre AS tipo_nombre, se.nombre AS seccion_nombre, e.codigo, e.descripcion')
            ->join('componentes c', 'c.id_componente = cert.id_componente')
            ->join('equipos e', 'e.id_equipo = c.id_equipo')
            ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = c.tipo', 'left')
            ->join('secciones se', 'se.id_seccion = c.seccion', 'left')
            ->where('cert.fecha_vencimiento <', $hoy);
        if ($id_cuenta) $qVenc->where('c.id_cuenta', $id_cuenta);
        $vencidos = $qVenc->orderBy('cert.fecha_vencimiento', 'ASC')->get()->getResultArray();

        // Certificados por vencer en 30 días
        $qProx = $certModel->db->table('certificados cert')
            ->select('cert.*, c.tipo, c.seccion, ta.nombre AS tipo_nombre, se.nombre AS seccion_nombre, e.codigo, e.descripcion')
            ->join('componentes c', 'c.id_componente = cert.id_componente')
            ->join('equipos e', 'e.id_equipo = c.id_equipo')
            ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = c.tipo', 'left')
            ->join('secciones se', 'se.id_seccion = c.seccion', 'left')
            ->where('cert.fecha_vencimiento >=', $hoy)
            ->where('cert.fecha_vencimiento <=', date('Y-m-d', strtotime('+30 days')));
        if ($id_cuenta) $qProx->where('c.id_cuenta', $id_cuenta);
        $proximos = $qProx->orderBy('cert.fecha_vencimiento', 'ASC')->get()->getResultArray();

        // Documentaciones vencidas
        $qDocVenc = $docModel->db->table('documentaciones d')
            ->select('d.*, t.descripcion as tipo_descripcion, e.codigo as equipo_codigo, e.dominio')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = d.idtipodocumentacion')
            ->join('equipos e', 'e.id_equipo = d.id_equipo')
            ->where('d.estado', 'vencido');
        if ($id_cuenta) $qDocVenc->where('d.id_cuenta', $id_cuenta);
        $doc_vencidas = $qDocVenc->orderBy('d.fecha_vencimiento', 'ASC')->get()->getResultArray();

        // Documentaciones por vencer (ventana por tipo, tipo_documentaciones.dias_preaviso)
        $qDocCrit = $docModel->db->table('documentaciones d')
            ->select('d.*, t.descripcion as tipo_descripcion, e.codigo as equipo_codigo, e.dominio')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = d.idtipodocumentacion')
            ->join('equipos e', 'e.id_equipo = d.id_equipo')
            ->where('d.estado', 'por_vencer');
        if ($id_cuenta) $qDocCrit->where('d.id_cuenta', $id_cuenta);
        $doc_criticas = $qDocCrit->orderBy('d.fecha_vencimiento', 'ASC')->get()->getResultArray();

        // Servicios vencidos y en alerta
        $servicioModel    = new ServicioModel();
        $todosServicios   = $servicioModel->getServiciosDeCuenta((int)$id_cuenta);
        $srv_vencidos     = array_filter($todosServicios, fn($s) => $s['estado'] === 'vencido');
        $srv_alerta       = array_filter($todosServicios, fn($s) => $s['estado'] === 'alerta');

        return view('cells/alertas_certificados', [
            'vencidos'     => $vencidos,
            'proximos'     => $proximos,
            'doc_vencidas' => $doc_vencidas,
            'doc_criticas' => $doc_criticas,
            'srv_vencidos' => array_values($srv_vencidos),
            'srv_alerta'   => array_values($srv_alerta),
        ]);
    }
}
