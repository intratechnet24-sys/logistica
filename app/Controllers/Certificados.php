<?php

namespace App\Controllers;

use App\Models\CertificadoModel;
use App\Models\CertificadoDocumentoModel;
use App\Models\ComponenteModel;

class Certificados extends BaseController
{
    protected $certificadoModel;
    protected $componenteModel;
    protected $docModel;

    const MAX_DOCUMENTOS = 5;
    const UPLOAD_PATH    = FCPATH . 'uploads/certificados/';

    public function __construct()
    {
        $this->certificadoModel = new CertificadoModel();
        $this->componenteModel  = new ComponenteModel();
        $this->docModel         = new CertificadoDocumentoModel();
    }

    public function index()
    {
        $id_cuenta    = session('id_cuenta');
        $certificados = $this->certificadoModel->getCertificadosConDetalle($id_cuenta);

        // Agrupar por accesorio (componente), para mostrar una fila por
        // accesorio con flecha para desplegar sus certificados.
        $porAccesorio = [];
        foreach ($certificados as $cert) {
            $idComp = (int) $cert['id_componente'];
            if (!isset($porAccesorio[$idComp])) {
                $porAccesorio[$idComp] = [
                    'id_componente' => $idComp,
                    'descripcion'   => $cert['componente_descripcion'],
                    'codigo_trazabilidad' => $cert['codigo_trazabilidad'],
                    'tipo_nombre'   => $cert['tipo_nombre'],
                    'seccion_nombre'=> $cert['seccion_nombre'],
                    'id_equipo'     => $cert['id_equipo'],
                    'equipo_codigo' => $cert['codigo'],
                    'equipo_marca'  => $cert['marca'],
                    'equipo_modelo' => $cert['modelo'],
                    'certificados'  => [],
                ];
            }
            $porAccesorio[$idComp]['certificados'][] = $cert;
        }

        return view('certificados/index', [
            'titulo'       => 'Certificados de Vigencia',
            'certificados' => $certificados,
            'porAccesorio' => $porAccesorio,
            'conteo_docs'  => $this->docModel->getConteosPorCertificados(),
        ]);
    }

    public function nuevo($id_componente = null)
    {
        $id_cuenta  = session('id_cuenta');
        $componente = null;
        if ($id_componente) {
            $componente = $this->_getComponente((int) $id_componente);
            if (!$componente) {
                return redirect()->to('/certificados')->with('error', 'Accesorio no encontrado.');
            }
        }

        return view('certificados/form', [
            'titulo'        => 'Nuevo Certificado',
            'certificado'   => null,
            'componentes'   => $this->componenteModel->getComponentesConEquipo($id_cuenta),
            'id_componente' => $id_componente,
            'componente'    => $componente,
        ]);
    }

    public function guardar()
    {
        $rules = [
            'id_componente'         => 'required|integer',
            'numero_certificado'    => 'required|min_length[2]|max_length[100]',
            'entidad_certificadora' => 'required|min_length[2]|max_length[200]',
            'fecha_emision'         => 'required|valid_date[Y-m-d]',
            'fecha_vencimiento'     => 'required|valid_date[Y-m-d]',
        ];

        if (!$this->validate($rules)) {
            $id_comp   = $this->request->getPost('id_componente');
            $id_cuenta = session('id_cuenta');
            return view('certificados/form', [
                'titulo'        => 'Nuevo Certificado',
                'certificado'   => null,
                'componentes'   => $this->componenteModel->getComponentesConEquipo($id_cuenta),
                'id_componente' => $id_comp,
                'componente'    => $id_comp ? $this->_getComponente((int) $id_comp) : null,
                'validation'    => $this->validator,
            ]);
        }

        if (!$this->_getComponente((int) $this->request->getPost('id_componente'))) {
            return redirect()->to('/certificados')->with('error', 'Accesorio no encontrado.');
        }

        $this->certificadoModel->save([
            'id_componente'         => $this->request->getPost('id_componente'),
            'numero_certificado'    => $this->request->getPost('numero_certificado'),
            'entidad_certificadora' => $this->request->getPost('entidad_certificadora'),
            'fecha_emision'         => $this->request->getPost('fecha_emision'),
            'fecha_vencimiento'     => $this->request->getPost('fecha_vencimiento'),
            'observaciones'         => $this->request->getPost('observaciones'),
        ]);

        return redirect()->to('/certificados')->with('success', 'Certificado registrado correctamente.');
    }

    public function editar($id)
    {
        $certificado = $this->_getCertificado((int) $id);
        if (!$certificado) {
            return redirect()->to('/certificados')->with('error', 'Certificado no encontrado.');
        }

        $id_cuenta = session('id_cuenta');
        return view('certificados/form', [
            'titulo'        => 'Editar Certificado',
            'certificado'   => $certificado,
            'componentes'   => $this->componenteModel->getComponentesConEquipo($id_cuenta),
            'id_componente' => $certificado['id_componente'],
            'componente'    => $this->componenteModel->find($certificado['id_componente']),
        ]);
    }

    public function actualizar($id)
    {
        $certificado = $this->_getCertificado((int) $id);
        if (!$certificado) {
            return redirect()->to('/certificados')->with('error', 'Certificado no encontrado.');
        }

        $rules = [
            'id_componente'         => 'required|integer',
            'numero_certificado'    => 'required|min_length[2]|max_length[100]',
            'entidad_certificadora' => 'required|min_length[2]|max_length[200]',
            'fecha_emision'         => 'required|valid_date[Y-m-d]',
            'fecha_vencimiento'     => 'required|valid_date[Y-m-d]',
        ];

        if (!$this->validate($rules)) {
            $id_cuenta = session('id_cuenta');
            return view('certificados/form', [
                'titulo'        => 'Editar Certificado',
                'certificado'   => $certificado,
                'componentes'   => $this->componenteModel->getComponentesConEquipo($id_cuenta),
                'id_componente' => $this->request->getPost('id_componente'),
                'componente'    => $this->componenteModel->find($this->request->getPost('id_componente')),
                'validation'    => $this->validator,
            ]);
        }

        if (!$this->_getComponente((int) $this->request->getPost('id_componente'))) {
            return redirect()->to('/certificados')->with('error', 'Accesorio no encontrado.');
        }

        $this->certificadoModel->update($id, [
            'id_componente'         => $this->request->getPost('id_componente'),
            'numero_certificado'    => $this->request->getPost('numero_certificado'),
            'entidad_certificadora' => $this->request->getPost('entidad_certificadora'),
            'fecha_emision'         => $this->request->getPost('fecha_emision'),
            'fecha_vencimiento'     => $this->request->getPost('fecha_vencimiento'),
            'observaciones'         => $this->request->getPost('observaciones'),
        ]);

        return redirect()->to('/certificados')->with('success', 'Certificado actualizado correctamente.');
    }

    public function eliminar($id)
    {
        if (!$this->_getCertificado((int) $id)) {
            return redirect()->to('/certificados')->with('error', 'Certificado no encontrado.');
        }

        // Eliminar archivos físicos del certificado antes de borrarlo
        $docs = $this->docModel->getPorCertificado($id);
        foreach ($docs as $doc) {
            $ruta = self::UPLOAD_PATH . $doc['nombre_archivo'];
            if (file_exists($ruta)) {
                unlink($ruta);
            }
        }
        $this->certificadoModel->delete($id);
        return redirect()->to('/certificados')->with('success', 'Certificado eliminado.');
    }

    public function porComponente($id_componente)
    {
        $componente = $this->_getComponente((int) $id_componente);
        if (!$componente) {
            return redirect()->to('/certificados')->with('error', 'Accesorio no encontrado.');
        }

        return view('certificados/por_componente', [
            'titulo'        => 'Certificados del Accesorio',
            'certificados'  => $this->certificadoModel->getCertificadosPorComponente($id_componente),
            'componente'    => $componente,
            'id_componente' => $id_componente,
        ]);
    }

    // -------------------------------------------------------
    // Documentos adjuntos
    // -------------------------------------------------------

    public function documentos($id_certificado)
    {
        $certificado = $this->_getCertificado((int) $id_certificado);
        if (!$certificado) {
            return redirect()->to('/certificados')->with('error', 'Certificado no encontrado.');
        }

        return view('certificados/documentos', [
            'titulo'        => 'Documentos — Cert. ' . $certificado['numero_certificado'],
            'certificado'   => $certificado,
            'documentos'    => $this->docModel->getPorCertificado($id_certificado),
            'max_docs'      => self::MAX_DOCUMENTOS,
        ]);
    }

    public function subirDocumento($id_certificado)
    {
        $certificado = $this->_getCertificado((int) $id_certificado);
        if (!$certificado) {
            return redirect()->to('/certificados')->with('error', 'Certificado no encontrado.');
        }

        // Verificar límite
        $actuales = count($this->docModel->getPorCertificado($id_certificado));
        if ($actuales >= self::MAX_DOCUMENTOS) {
            return redirect()->to('certificados/documentos/' . $id_certificado)
                ->with('error', 'Se alcanzó el límite de ' . self::MAX_DOCUMENTOS . ' documentos por certificado.');
        }

        $archivo = $this->request->getFile('pdf');

        if (!$archivo || !$archivo->isValid()) {
            return redirect()->to('certificados/documentos/' . $id_certificado)
                ->with('error', 'El archivo no es válido.');
        }

        if ($archivo->getClientMimeType() !== 'application/pdf') {
            return redirect()->to('certificados/documentos/' . $id_certificado)
                ->with('error', 'Solo se permiten archivos PDF.');
        }

        if ($archivo->getSize() > 10 * 1024 * 1024) {
            return redirect()->to('certificados/documentos/' . $id_certificado)
                ->with('error', 'El archivo supera el tamaño máximo de 10 MB.');
        }

        // Crear directorio si no existe
        if (!is_dir(self::UPLOAD_PATH)) {
            mkdir(self::UPLOAD_PATH, 0755, true);
        }

        $nombreOriginal = $archivo->getClientName();
        $nombreArchivo  = 'cert_' . $id_certificado . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';

        $archivo->move(self::UPLOAD_PATH, $nombreArchivo);

        $this->docModel->save([
            'id_certificado' => $id_certificado,
            'nombre_original'=> $nombreOriginal,
            'nombre_archivo' => $nombreArchivo,
            'tamanio'        => $archivo->getSize(),
        ]);

        return redirect()->to('certificados/documentos/' . $id_certificado)
            ->with('success', 'Documento "' . esc($nombreOriginal) . '" subido correctamente.');
    }

    public function eliminarDocumento($id_documento)
    {
        $doc = $this->_getDocumento((int) $id_documento);
        if (!$doc) {
            return redirect()->to('/certificados')->with('error', 'Documento no encontrado.');
        }

        $ruta = self::UPLOAD_PATH . $doc['nombre_archivo'];
        if (file_exists($ruta)) {
            unlink($ruta);
        }

        $this->docModel->delete($id_documento);

        return redirect()->to('certificados/documentos/' . $doc['id_certificado'])
            ->with('success', 'Documento eliminado.');
    }

    public function verDocumento($id_documento)
    {
        $doc = $this->_getDocumento((int) $id_documento);
        if (!$doc) {
            return redirect()->to('/certificados')->with('error', 'Documento no encontrado.');
        }

        $ruta = self::UPLOAD_PATH . $doc['nombre_archivo'];
        if (!file_exists($ruta)) {
            return redirect()->to('certificados/documentos/' . $doc['id_certificado'])
                ->with('error', 'Archivo no encontrado en el servidor.');
        }

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $doc['nombre_original'] . '"')
            ->setBody(file_get_contents($ruta));
    }

    // -------------------------------------------------------
    // Helpers de pertenencia (evitan IDOR entre cuentas)
    // -------------------------------------------------------

    private function _getCertificado(int $id): ?array
    {
        $certificado = $this->certificadoModel->getCertificadoConDetalle($id);
        if (!$certificado || (int) $certificado['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $certificado;
    }

    private function _getComponente(int $id): ?array
    {
        $componente = $this->componenteModel->getUnaConNombres($id);
        if (!$componente || (int) $componente['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $componente;
    }

    private function _getDocumento(int $id): ?array
    {
        $doc = $this->docModel->getConDetalle($id);
        if (!$doc || (int) $doc['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $doc;
    }
}
