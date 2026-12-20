<?php

namespace App\Controllers;

use App\Models\DocumentacionModel;
use App\Models\DocumentacionArchivoModel;
use App\Models\TipoDocumentacionModel;
use App\Models\EquipoModel;

class Documentaciones extends BaseController
{
    protected $docModel;
    protected $archivoModel;
    protected $tipoModel;
    protected $equipoModel;

    const MAX_ARCHIVOS  = 5;
    const UPLOAD_PATH   = FCPATH . 'uploads/documentaciones/';
    const MIMES_ALLOWED = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    const EXT_ALLOWED   = ['jpg', 'jpeg', 'png', 'pdf'];

    public function __construct()
    {
        $this->docModel     = new DocumentacionModel();
        $this->archivoModel = new DocumentacionArchivoModel();
        $this->tipoModel    = new TipoDocumentacionModel();
        $this->equipoModel  = new EquipoModel();
    }

    public function index()
    {
        $id_cuenta = session('id_cuenta');
        $this->docModel->recalcularEstados();

        return view('documentaciones/index', [
            'titulo'         => 'Documentación de Equipos',
            'documentaciones' => $this->docModel->getConDetalle($id_cuenta),
        ]);
    }

    public function nuevo($id_equipo = null)
    {
        $id_cuenta = session('id_cuenta');
        return view('documentaciones/form', [
            'titulo'      => 'Nueva Documentación',
            'doc'         => null,
            'tipos'       => $this->tipoModel->getListado($id_cuenta, 'vehiculo', true),
            'equipos'     => $this->equipoModel->getEquiposActivos($id_cuenta),
            'id_equipo'   => $id_equipo,
        ]);
    }

    public function guardar()
    {
        $rules = [
            'id_equipo'           => 'required|integer',
            'idtipodocumentacion' => 'required|integer',
            'fecha'               => 'required|valid_date[Y-m-d]',
        ];

        $id_cuenta = session('id_cuenta');

        if (!$this->validate($rules)) {
            return view('documentaciones/form', [
                'titulo'    => 'Nueva Documentación',
                'doc'       => null,
                'tipos'     => $this->tipoModel->getListado($id_cuenta, 'vehiculo', true),
                'equipos'   => $this->equipoModel->getEquiposActivos($id_cuenta),
                'id_equipo' => $this->request->getPost('id_equipo'),
                'validation'=> $this->validator,
            ]);
        }

        $equipo = $this->equipoModel->find((int) $this->request->getPost('id_equipo'));
        if (!$equipo || (int) $equipo['id_cuenta'] !== (int) $id_cuenta) {
            return redirect()->to('/documentaciones')->with('error', 'Equipo no encontrado.');
        }

        $fechaVenc = $this->request->getPost('fecha_vencimiento') ?: null;
        $tipo      = $this->tipoModel->find((int) $this->request->getPost('idtipodocumentacion'));
        $estado    = $fechaVenc ? $this->_calcularEstado($fechaVenc, (int) ($tipo['dias_preaviso'] ?? 10)) : 'vigente';

        $this->docModel->save([
            'id_equipo'           => $this->request->getPost('id_equipo'),
            'id_cuenta'           => $id_cuenta ?: null,
            'idtipodocumentacion' => $this->request->getPost('idtipodocumentacion'),
            'fecha'               => $this->request->getPost('fecha'),
            'fecha_vencimiento'   => $fechaVenc,
            'descripcion'         => $this->request->getPost('descripcion'),
            'estado'              => $estado,
        ]);

        return redirect()->to('/documentaciones')->with('success', 'Documentación registrada correctamente.');
    }

    public function editar($id)
    {
        $doc = $this->_getDocumentacion((int) $id);
        if (!$doc) return redirect()->to('/documentaciones')->with('error', 'Registro no encontrado.');

        $id_cuenta = session('id_cuenta');
        return view('documentaciones/form', [
            'titulo'    => 'Editar Documentación',
            'doc'       => $doc,
            'tipos'     => $this->tipoModel->getListado($id_cuenta, 'vehiculo', true),
            'equipos'   => $this->equipoModel->getEquiposActivos($id_cuenta),
            'id_equipo' => $doc['id_equipo'],
        ]);
    }

    public function actualizar($id)
    {
        $doc = $this->_getDocumentacion((int) $id);
        if (!$doc) return redirect()->to('/documentaciones')->with('error', 'Registro no encontrado.');

        $rules = [
            'id_equipo'           => 'required|integer',
            'idtipodocumentacion' => 'required|integer',
            'fecha'               => 'required|valid_date[Y-m-d]',
        ];

        $id_cuenta = session('id_cuenta');

        if (!$this->validate($rules)) {
            return view('documentaciones/form', [
                'titulo'    => 'Editar Documentación',
                'doc'       => $doc,
                'tipos'     => $this->tipoModel->getListado($id_cuenta, 'vehiculo', true),
                'equipos'   => $this->equipoModel->getEquiposActivos($id_cuenta),
                'id_equipo' => $this->request->getPost('id_equipo'),
                'validation'=> $this->validator,
            ]);
        }

        $equipo = $this->equipoModel->find((int) $this->request->getPost('id_equipo'));
        if (!$equipo || (int) $equipo['id_cuenta'] !== (int) $id_cuenta) {
            return redirect()->to('/documentaciones')->with('error', 'Equipo no encontrado.');
        }

        $fechaVenc    = $this->request->getPost('fecha_vencimiento') ?: null;
        $tipo         = $this->tipoModel->find((int) $this->request->getPost('idtipodocumentacion'));
        $estadoActual = $doc['estado'];
        $estado       = ($estadoActual === 'deshabilitado')
                        ? 'deshabilitado'
                        : ($fechaVenc ? $this->_calcularEstado($fechaVenc, (int) ($tipo['dias_preaviso'] ?? 10)) : 'vigente');

        $this->docModel->update($id, [
            'id_equipo'           => $this->request->getPost('id_equipo'),
            'idtipodocumentacion' => $this->request->getPost('idtipodocumentacion'),
            'fecha'               => $this->request->getPost('fecha'),
            'fecha_vencimiento'   => $fechaVenc,
            'descripcion'         => $this->request->getPost('descripcion'),
            'estado'              => $estado,
        ]);

        return redirect()->to('/documentaciones')->with('success', 'Documentación actualizada.');
    }

    public function cambiarEstado($id)
    {
        $doc = $this->_getDocumentacion((int) $id);
        if (!$doc) return redirect()->to('/documentaciones')->with('error', 'Registro no encontrado.');

        $nuevoEstado = $this->request->getPost('estado');
        if (!in_array($nuevoEstado, ['vigente', 'por_vencer', 'vencido', 'deshabilitado'])) {
            return redirect()->to('/documentaciones')->with('error', 'Estado inválido.');
        }

        $this->docModel->update($id, ['estado' => $nuevoEstado]);
        return redirect()->to('/documentaciones')->with('success', 'Estado actualizado.');
    }

    public function eliminar($id)
    {
        if (!$this->_getDocumentacion((int) $id)) {
            return redirect()->to('/documentaciones')->with('error', 'Registro no encontrado.');
        }

        $archivos = $this->archivoModel->getPorDocumentacion($id);
        foreach ($archivos as $a) {
            $ruta = self::UPLOAD_PATH . $a['nombre_archivo'];
            if (file_exists($ruta)) unlink($ruta);
        }
        $this->docModel->delete($id);
        return redirect()->to('/documentaciones')->with('success', 'Documentación eliminada.');
    }

    // -------------------------------------------------------
    // Archivos adjuntos
    // -------------------------------------------------------

    public function archivos($id)
    {
        $doc = $this->_getDocumentacion((int) $id);
        if (!$doc) return redirect()->to('/documentaciones')->with('error', 'Registro no encontrado.');

        return view('documentaciones/archivos', [
            'titulo'   => 'Archivos — ' . $doc['tipo_descripcion'],
            'doc'      => $doc,
            'archivos' => $this->archivoModel->getPorDocumentacion($id),
            'max'      => self::MAX_ARCHIVOS,
        ]);
    }

    public function subirArchivo($id)
    {
        $doc = $this->_getDocumentacion((int) $id);
        if (!$doc) return redirect()->to('/documentaciones')->with('error', 'Registro no encontrado.');

        if ($this->archivoModel->contarPorDocumentacion($id) >= self::MAX_ARCHIVOS) {
            return redirect()->to('documentaciones/archivos/' . $id)
                ->with('error', 'Límite de ' . self::MAX_ARCHIVOS . ' archivos alcanzado.');
        }

        $archivo = $this->request->getFile('archivo');

        if (!$archivo || !$archivo->isValid()) {
            return redirect()->to('documentaciones/archivos/' . $id)->with('error', 'Archivo inválido.');
        }

        $mime = $archivo->getClientMimeType();
        $ext  = strtolower($archivo->getClientExtension());

        if (!in_array($mime, self::MIMES_ALLOWED) || !in_array($ext, self::EXT_ALLOWED)) {
            return redirect()->to('documentaciones/archivos/' . $id)
                ->with('error', 'Solo se permiten archivos JPG, PNG o PDF.');
        }

        if ($archivo->getSize() > 10 * 1024 * 1024) {
            return redirect()->to('documentaciones/archivos/' . $id)
                ->with('error', 'El archivo supera el límite de 10 MB.');
        }

        if (!is_dir(self::UPLOAD_PATH)) {
            mkdir(self::UPLOAD_PATH, 0755, true);
        }

        $nombreArchivo = 'doc_' . $id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $archivo->move(self::UPLOAD_PATH, $nombreArchivo);

        $this->archivoModel->save([
            'iddocumentacion' => $id,
            'nombre_original' => $archivo->getClientName(),
            'nombre_archivo'  => $nombreArchivo,
            'tipo_mime'       => $mime,
            'tamanio'         => $archivo->getSize(),
        ]);

        return redirect()->to('documentaciones/archivos/' . $id)
            ->with('success', 'Archivo subido correctamente.');
    }

    public function eliminarArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/documentaciones')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (file_exists($ruta)) unlink($ruta);

        $this->archivoModel->delete($idarchivo);
        return redirect()->to('documentaciones/archivos/' . $archivo['iddocumentacion'])
            ->with('success', 'Archivo eliminado.');
    }

    public function verArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/documentaciones')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (!file_exists($ruta)) {
            return redirect()->to('documentaciones/archivos/' . $archivo['iddocumentacion'])
                ->with('error', 'Archivo no encontrado en el servidor.');
        }

        return $this->response
            ->setHeader('Content-Type', $archivo['tipo_mime'])
            ->setHeader('Content-Disposition', 'inline; filename="' . $archivo['nombre_original'] . '"')
            ->setBody(file_get_contents($ruta));
    }

    // -------------------------------------------------------

    private function _calcularEstado(string $fechaVenc, int $diasPreaviso = 10): string
    {
        $hoy        = new \DateTime();
        $venc       = new \DateTime($fechaVenc);
        $porVencer  = (new \DateTime())->modify("+{$diasPreaviso} days");

        if ($venc < $hoy)       return 'vencido';
        if ($venc <= $porVencer) return 'por_vencer';
        return 'vigente';
    }

    // -------------------------------------------------------
    // Helpers de pertenencia (evitan IDOR entre cuentas)
    // -------------------------------------------------------

    private function _getDocumentacion(int $id): ?array
    {
        $doc = $this->docModel->getUnaConDetalle($id);
        if (!$doc || (int) $doc['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $doc;
    }

    private function _getArchivo(int $idarchivo): ?array
    {
        $archivo = $this->archivoModel->getConDetalle($idarchivo);
        if (!$archivo || (int) $archivo['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $archivo;
    }
}
