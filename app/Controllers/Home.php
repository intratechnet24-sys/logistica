<?php

namespace App\Controllers;

use App\Models\EquipoModel;
use App\Models\ComponenteModel;
use App\Models\CertificadoModel;
use App\Models\DocumentacionModel;
use App\Models\ServicioModel;

class Home extends BaseController
{
    public function index(): string
    {
        $equipoModel      = new EquipoModel();
        $componenteModel  = new ComponenteModel();
        $certificadoModel = new CertificadoModel();
        $docModel         = new DocumentacionModel();
        $servicioModel    = new ServicioModel();

        $hoy       = date('Y-m-d');
        $en30      = date('Y-m-d', strtotime('+30 days'));
        $id_cuenta = session('id_cuenta');

        // ── Resumen (totales simples) ───────────────────────────────────────
        $qEq = $equipoModel->where('estado', 1);
        if ($id_cuenta) $qEq->where('id_cuenta', $id_cuenta);
        $total_equipos = $qEq->countAllResults();

        $qAcc = new ComponenteModel();
        if ($id_cuenta) $qAcc->where('id_cuenta', $id_cuenta);
        $total_accesorios = $qAcc->countAllResults();

        $qCert = $certificadoModel->db->table('certificados cert')
            ->join('componentes c', 'c.id_componente = cert.id_componente');
        if ($id_cuenta) $qCert->where('c.id_cuenta', $id_cuenta);
        $total_certificados = $qCert->countAllResults();

        $ultimos_equipos = $equipoModel->getUltimosConMarca(5, $id_cuenta);

        // ── Necesita atención: un solo feed, agrupado por vehículo ──────────
        $docModel->recalcularEstados();
        $atencion = [];

        // Accesorios vencidos
        $qAccVenc = $componenteModel->db->table('componentes c')
            ->select('c.id_componente, c.id_equipo, c.fecha_vencimiento, ta.nombre AS tipo_nombre, se.nombre AS seccion_nombre, e.codigo, e.dominio')
            ->join('equipos e', 'e.id_equipo = c.id_equipo')
            ->join('tipo_accesorios ta', 'ta.id_tipo_accesorio = c.tipo', 'left')
            ->join('secciones se', 'se.id_seccion = c.seccion', 'left')
            ->where('c.fecha_vencimiento <', $hoy);
        if ($id_cuenta) $qAccVenc->where('c.id_cuenta', $id_cuenta);
        foreach ($qAccVenc->get()->getResultArray() as $a) {
            $this->_agregarAtencion($atencion, (int)$a['id_equipo'], $a['codigo'], $a['dominio'],
                'Accesorio', 'bi-gear-wide-connected',
                trim(($a['tipo_nombre'] ?? '—') . ' · ' . ($a['seccion_nombre'] ?? '—')),
                $a['fecha_vencimiento'], true, base_url('componentes/editar/' . $a['id_componente']));
        }

        // Accesorios por vencer (30 días)
        foreach ($componenteModel->getVencimientosProximos(30, $id_cuenta) as $a) {
            $this->_agregarAtencion($atencion, (int)$a['id_equipo'], $a['codigo'], $a['dominio'] ?? null,
                'Accesorio', 'bi-gear-wide-connected',
                trim(($a['tipo_nombre'] ?? '—') . ' · ' . ($a['seccion_nombre'] ?? '—')),
                $a['fecha_vencimiento'], false, base_url('componentes/editar/' . $a['id_componente']));
        }

        // Certificados vencidos
        $qCertVenc = $certificadoModel->db->table('certificados cert')
            ->select('cert.id_certificado, cert.fecha_vencimiento, cert.numero_certificado, cert.entidad_certificadora, c.id_equipo, e.codigo, e.dominio')
            ->join('componentes c', 'c.id_componente = cert.id_componente')
            ->join('equipos e', 'e.id_equipo = c.id_equipo')
            ->where('cert.fecha_vencimiento <', $hoy);
        if ($id_cuenta) $qCertVenc->where('c.id_cuenta', $id_cuenta);
        foreach ($qCertVenc->get()->getResultArray() as $c) {
            $this->_agregarAtencion($atencion, (int)$c['id_equipo'], $c['codigo'], $c['dominio'],
                'Certificado', 'bi-patch-check',
                $c['numero_certificado'] . ' · ' . $c['entidad_certificadora'],
                $c['fecha_vencimiento'], true, base_url('certificados/editar/' . $c['id_certificado']));
        }

        // Certificados por vencer (30 días)
        foreach ($certificadoModel->getCertificadosVencimientosProximos(30, $id_cuenta) as $c) {
            $this->_agregarAtencion($atencion, (int)$c['id_equipo'], $c['codigo'], $c['dominio'] ?? null,
                'Certificado', 'bi-patch-check',
                $c['numero_certificado'] . ' · ' . $c['entidad_certificadora'],
                $c['fecha_vencimiento'], false, base_url('certificados/editar/' . $c['id_certificado']));
        }

        // Documentaciones vencidas
        $qDocVenc = $docModel->db->table('documentaciones d')
            ->select('d.iddocumentacion, d.fecha_vencimiento, d.descripcion, t.descripcion as tipo_descripcion, e.id_equipo, e.codigo, e.dominio')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = d.idtipodocumentacion')
            ->join('equipos e', 'e.id_equipo = d.id_equipo')
            ->where('d.estado', 'vencido');
        if ($id_cuenta) $qDocVenc->where('d.id_cuenta', $id_cuenta);
        foreach ($qDocVenc->get()->getResultArray() as $d) {
            $this->_agregarAtencion($atencion, (int)$d['id_equipo'], $d['codigo'], $d['dominio'],
                'Documentación', 'bi-file-earmark-text', $d['tipo_descripcion'],
                $d['fecha_vencimiento'], true, base_url('documentaciones/editar/' . $d['iddocumentacion']));
        }

        // Documentaciones por vencer (ventana por tipo, tipo_documentaciones.dias_preaviso)
        $qDocCrit = $docModel->db->table('documentaciones d')
            ->select('d.iddocumentacion, d.fecha_vencimiento, d.descripcion, t.descripcion as tipo_descripcion, e.id_equipo, e.codigo, e.dominio')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = d.idtipodocumentacion')
            ->join('equipos e', 'e.id_equipo = d.id_equipo')
            ->where('d.estado', 'por_vencer');
        if ($id_cuenta) $qDocCrit->where('d.id_cuenta', $id_cuenta);
        foreach ($qDocCrit->get()->getResultArray() as $d) {
            $this->_agregarAtencion($atencion, (int)$d['id_equipo'], $d['codigo'], $d['dominio'],
                'Documentación', 'bi-file-earmark-text', $d['tipo_descripcion'],
                $d['fecha_vencimiento'], false, base_url('documentaciones/editar/' . $d['iddocumentacion']));
        }

        // Servicios vencidos y en alerta
        foreach ($servicioModel->getServiciosDeCuenta($id_cuenta ?: null) as $s) {
            if ($s['estado'] === 'vigente') continue;
            $fecha = $s['tipo'] === 'fecha' ? ($s['proximo'] !== '—' ? $s['proximo'] : null) : null;
            $this->_agregarAtencion($atencion, (int)$s['id_equipo'], $s['codigo'] ?? '—', $s['dominio'] ?? null,
                'Servicio', 'bi-tools', $s['descripcion'],
                $fecha, $s['estado'] === 'vencido', base_url('servicios/editar/' . $s['id_servicio']));
        }

        // Ordenar: primero los vehículos con más vencidos, después con más próximos; dentro de
        // cada vehículo, vencidos primero y por fecha ascendente.
        uasort($atencion, function ($a, $b) {
            if ($a['vencidos'] !== $b['vencidos']) return $b['vencidos'] <=> $a['vencidos'];
            if ($a['proximos'] !== $b['proximos']) return $b['proximos'] <=> $a['proximos'];
            return strcmp($a['codigo'], $b['codigo']);
        });
        foreach ($atencion as &$veh) {
            usort($veh['items'], function ($a, $b) {
                if ($a['vencido'] !== $b['vencido']) return $b['vencido'] <=> $a['vencido'];
                return strcmp((string)$a['fecha'], (string)$b['fecha']);
            });
        }
        unset($veh);

        $total_atencion_vencidos = array_sum(array_column($atencion, 'vencidos'));
        $total_atencion_proximos = array_sum(array_column($atencion, 'proximos'));

        return view('home/dashboard', [
            'titulo'                   => 'Dashboard',
            'total_equipos'            => $total_equipos,
            'total_accesorios'         => $total_accesorios,
            'total_certificados'       => $total_certificados,
            'ultimos_equipos'          => $ultimos_equipos,
            'atencion'                 => $atencion,
            'total_atencion_vencidos'  => $total_atencion_vencidos,
            'total_atencion_proximos'  => $total_atencion_proximos,
        ]);
    }

    /**
     * Agrupa un item de alerta (accesorio/certificado/documentación/servicio) bajo su
     * vehículo dentro del feed unificado "Necesita atención".
     */
    private function _agregarAtencion(
        array &$atencion,
        int $idEquipo,
        string $codigo,
        ?string $dominio,
        string $categoria,
        string $icono,
        string $detalle,
        ?string $fecha,
        bool $vencido,
        string $url
    ): void {
        if (!isset($atencion[$idEquipo])) {
            $atencion[$idEquipo] = [
                'id_equipo' => $idEquipo,
                'codigo'    => $codigo,
                'dominio'   => $dominio,
                'items'     => [],
                'vencidos'  => 0,
                'proximos'  => 0,
            ];
        }
        $atencion[$idEquipo]['items'][] = [
            'categoria' => $categoria,
            'icono'     => $icono,
            'detalle'   => $detalle,
            'fecha'     => $fecha,
            'vencido'   => $vencido,
            'url'       => $url,
        ];
        if ($vencido) {
            $atencion[$idEquipo]['vencidos']++;
        } else {
            $atencion[$idEquipo]['proximos']++;
        }
    }
}
