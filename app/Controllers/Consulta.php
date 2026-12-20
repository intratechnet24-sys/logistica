<?php

namespace App\Controllers;

use App\Models\ComponenteModel;
use App\Models\EquipoModel;
use App\Models\CertificadoModel;
use App\Models\DocumentacionModel;
use CodeIgniter\Controller;

class Consulta extends Controller
{
    public function ver(string $token)
    {
        $model      = new ComponenteModel();
        $componente = $model->getByToken($token);

        if (!$componente) {
            return view('consulta/no_encontrado');
        }

        return view('consulta/ver', ['componente' => $componente]);
    }

    public function equipo(string $token)
    {
        $equipoModel = new EquipoModel();
        $equipo      = $equipoModel->getByToken($token);

        if (!$equipo) {
            return view('consulta/no_encontrado');
        }

        $compModel  = new ComponenteModel();
        $certModel  = new CertificadoModel();
        $docModel   = new DocumentacionModel();

        // Accesorios del equipo
        $componentes = $compModel->getComponentesPorEquipo($equipo['id_equipo']);

        // Certificados de todos los accesorios de este equipo
        $certificados = $certModel->db->table('certificados cert')
            ->select('cert.*, c.descripcion as comp_desc, c.tipo as comp_tipo')
            ->join('componentes c', 'c.id_componente = cert.id_componente')
            ->where('c.id_equipo', $equipo['id_equipo'])
            ->orderBy('cert.fecha_vencimiento', 'ASC')
            ->get()->getResultArray();

        // Documentación del equipo
        $documentacion = $docModel->db->table('documentaciones d')
            ->select('d.*, t.descripcion as tipo_descripcion')
            ->join('tipo_documentaciones t', 't.idtipodocumentacion = d.idtipodocumentacion')
            ->where('d.id_equipo', $equipo['id_equipo'])
            ->where('d.estado !=', 'deshabilitado')
            ->orderBy('d.fecha_vencimiento', 'ASC')
            ->get()->getResultArray();

        return view('consulta/equipo', [
            'equipo'       => $equipo,
            'componentes'  => $componentes,
            'certificados' => $certificados,
            'documentacion'=> $documentacion,
        ]);
    }
}
