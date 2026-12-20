<?php

namespace App\Controllers;

use App\Models\CarpetaEmpresaArchivoModel;
use App\Models\CarpetaEmpresaModel;
use App\Models\EmpresaModel;

/**
 * Carpetas de Empresa — estructura libre tipo Drive, hasta 3 niveles, solo
 * para subir y organizar PDF/imágenes. Independiente de la Documentación
 * con seguimiento de vencimiento (DocumentosTitular) — no la reemplaza.
 */
class CarpetasEmpresa extends BaseController
{
    const MAX_ARCHIVO_MB   = 10;
    const PROFUNDIDAD_MAX  = 3;
    const UPLOAD_PATH      = FCPATH . 'uploads/carpetas_empresa/';
    const MIMES_ALLOWED    = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    const EXT_ALLOWED      = ['jpg', 'jpeg', 'png', 'pdf'];

    protected CarpetaEmpresaModel $carpetaModel;
    protected CarpetaEmpresaArchivoModel $archivoModel;
    protected EmpresaModel $empresaModel;

    public function __construct()
    {
        $this->carpetaModel  = new CarpetaEmpresaModel();
        $this->archivoModel  = new CarpetaEmpresaArchivoModel();
        $this->empresaModel  = new EmpresaModel();
    }

    public function index($idEmpresa, $idCarpeta = null)
    {
        $id_cuenta = (int) session('id_cuenta');
        $empresa = $this->_getEmpresa((int) $idEmpresa, $id_cuenta);
        if (!$empresa) return redirect()->to('/empresas')->with('error', 'Empresa no encontrada.');

        $carpetaActual = null;
        $ruta = [];
        if ($idCarpeta) {
            $carpetaActual = $this->carpetaModel->getUno((int) $idCarpeta, $id_cuenta);
            if (!$carpetaActual || (int) $carpetaActual['id_empresa'] !== (int) $idEmpresa) {
                return redirect()->to('empresas/' . $idEmpresa . '/carpetas')->with('error', 'Carpeta no encontrada.');
            }
            $ruta = $this->carpetaModel->getRuta((int) $idCarpeta);
        }

        return view('carpetas_empresa/index', [
            'titulo'        => 'Carpetas — ' . $empresa['razon_social'],
            'empresa'       => $empresa,
            'carpetaActual' => $carpetaActual,
            'ruta'          => $ruta,
            'carpetas'      => $this->carpetaModel->getHijas($idCarpeta ? (int) $idCarpeta : null, (int) $idEmpresa),
            'archivos'      => $this->archivoModel->getPorCarpeta($idCarpeta ? (int) $idCarpeta : null, (int) $idEmpresa),
            'puedeCrearSub' => !$carpetaActual || (int) $carpetaActual['profundidad'] < self::PROFUNDIDAD_MAX,
        ]);
    }

    public function crear($idEmpresa)
    {
        $id_cuenta = (int) session('id_cuenta');
        $empresa = $this->_getEmpresa((int) $idEmpresa, $id_cuenta);
        if (!$empresa) return redirect()->to('/empresas')->with('error', 'Empresa no encontrada.');

        $nombre = trim((string) $this->request->getPost('nombre'));
        $idPadre = (int) $this->request->getPost('id_carpeta_padre') ?: null;

        if ($nombre === '' || preg_match('#[\\\\/]#', $nombre)) {
            return redirect()->back()->with('error', 'El nombre de la carpeta es obligatorio y no puede contener "/" ni "\\".');
        }

        $profundidad = 1;
        if ($idPadre) {
            $padre = $this->carpetaModel->getUno($idPadre, $id_cuenta);
            if (!$padre || (int) $padre['id_empresa'] !== (int) $idEmpresa) {
                return redirect()->to('empresas/' . $idEmpresa . '/carpetas')->with('error', 'Carpeta padre no encontrada.');
            }
            $profundidad = (int) $padre['profundidad'] + 1;
            if ($profundidad > self::PROFUNDIDAD_MAX) {
                return redirect()->to('empresas/' . $idEmpresa . '/carpetas/' . $idPadre)
                    ->with('error', 'Máximo ' . self::PROFUNDIDAD_MAX . ' niveles de carpetas.');
            }
        }

        $this->carpetaModel->insert([
            'id_cuenta'          => $id_cuenta,
            'id_empresa'         => $idEmpresa,
            'id_carpeta_padre'   => $idPadre,
            'nombre'             => $nombre,
            'profundidad'        => $profundidad,
            'id_usuario_creador' => session('id_usuario'),
        ]);

        $destino = $idPadre ? 'empresas/' . $idEmpresa . '/carpetas/' . $idPadre : 'empresas/' . $idEmpresa . '/carpetas';
        return redirect()->to($destino)->with('success', 'Carpeta creada correctamente.');
    }

    public function renombrar($idCarpeta)
    {
        $id_cuenta = (int) session('id_cuenta');
        $carpeta = $this->carpetaModel->getUno((int) $idCarpeta, $id_cuenta);
        if (!$carpeta) return redirect()->to('/empresas')->with('error', 'Carpeta no encontrada.');

        $nombre = trim((string) $this->request->getPost('nombre'));
        if ($nombre === '' || preg_match('#[\\\\/]#', $nombre)) {
            return redirect()->back()->with('error', 'El nombre de la carpeta es obligatorio y no puede contener "/" ni "\\".');
        }

        $this->carpetaModel->update($idCarpeta, ['nombre' => $nombre]);

        return redirect()->to($this->_rutaCarpeta((int) $carpeta['id_empresa'], (int) $carpeta['id_carpeta_padre']))
            ->with('success', 'Carpeta renombrada.');
    }

    public function eliminar($idCarpeta)
    {
        $id_cuenta = (int) session('id_cuenta');
        $carpeta = $this->carpetaModel->getUno((int) $idCarpeta, $id_cuenta);
        if (!$carpeta) return redirect()->to('/empresas')->with('error', 'Carpeta no encontrada.');

        // Los archivos físicos de todo el árbol debajo hay que borrarlos del
        // disco a mano — la cascada de FKs borra las filas, no los archivos.
        $arbol = array_merge([$carpeta], $this->carpetaModel->getDescendientes((int) $idCarpeta));
        foreach ($arbol as $c) {
            foreach ($this->archivoModel->getPorCarpeta((int) $c['id_carpeta'], (int) $c['id_empresa']) as $a) {
                $ruta = self::UPLOAD_PATH . $a['nombre_archivo'];
                if (file_exists($ruta)) unlink($ruta);
            }
        }

        $this->carpetaModel->delete($idCarpeta);

        return redirect()->to($this->_rutaCarpeta((int) $carpeta['id_empresa'], (int) $carpeta['id_carpeta_padre']))
            ->with('success', 'Carpeta eliminada.');
    }

    // -------------------------------------------------------
    // Archivos adjuntos (mismo patrón que DocumentosTitular::subirArchivo())
    // -------------------------------------------------------

    public function subirArchivo($idCarpeta)
    {
        $id_cuenta = (int) session('id_cuenta');
        $carpeta = $this->carpetaModel->getUno((int) $idCarpeta, $id_cuenta);
        if (!$carpeta) return redirect()->to('/empresas')->with('error', 'Carpeta no encontrada.');

        return $this->_procesarSubida(
            $id_cuenta,
            (int) $carpeta['id_empresa'],
            (int) $idCarpeta,
            $this->_rutaCarpeta((int) $carpeta['id_empresa'], (int) $idCarpeta)
        );
    }

    /**
     * Archivo "suelto" en la raíz de la empresa, sin carpeta (igual que
     * subir un archivo en la raíz de Google Drive).
     */
    public function subirArchivoRaiz($idEmpresa)
    {
        $id_cuenta = (int) session('id_cuenta');
        $empresa = $this->_getEmpresa((int) $idEmpresa, $id_cuenta);
        if (!$empresa) return redirect()->to('/empresas')->with('error', 'Empresa no encontrada.');

        return $this->_procesarSubida($id_cuenta, (int) $idEmpresa, null, $this->_rutaCarpeta((int) $idEmpresa, null));
    }

    private function _procesarSubida(int $id_cuenta, int $idEmpresa, ?int $idCarpeta, string $destino)
    {
        $archivo = $this->request->getFile('archivo');
        if (!$archivo || !$archivo->isValid()) {
            return redirect()->to($destino)->with('error', 'Archivo inválido.');
        }

        $mime = $archivo->getClientMimeType();
        $ext  = strtolower($archivo->getClientExtension());
        if (!in_array($mime, self::MIMES_ALLOWED, true) || !in_array($ext, self::EXT_ALLOWED, true)) {
            return redirect()->to($destino)->with('error', 'Solo se permiten archivos JPG, PNG o PDF.');
        }
        if ($archivo->getSize() > self::MAX_ARCHIVO_MB * 1024 * 1024) {
            return redirect()->to($destino)->with('error', 'El archivo supera el límite de ' . self::MAX_ARCHIVO_MB . ' MB.');
        }

        if (!is_dir(self::UPLOAD_PATH) && !mkdir(self::UPLOAD_PATH, 0755, true) && !is_dir(self::UPLOAD_PATH)) {
            log_message('error', '[CarpetasEmpresa] No se pudo crear la carpeta de uploads: ' . self::UPLOAD_PATH);
            return redirect()->to($destino)->with('error', 'No se pudo guardar el archivo. Avisale al soporte técnico.');
        }

        $nombreArchivo = 'cemp_' . $idEmpresa . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $rutaDestino   = rtrim(self::UPLOAD_PATH, '/') . '/' . $nombreArchivo;
        $movido        = false;

        try {
            $archivo->move(self::UPLOAD_PATH, $nombreArchivo);
            $movido = true;
        } catch (\Throwable $e) {
            log_message('error', '[CarpetasEmpresa] move() falló: ' . $e->getMessage());
        }

        if (!$movido) {
            $origen = $archivo->getTempName();
            if (is_uploaded_file($origen) && @copy($origen, $rutaDestino)) {
                @unlink($origen);
                $movido = true;
            }
        }

        if (!$movido) {
            return redirect()->to($destino)->with('error', 'No se pudo guardar el archivo. Avisale al soporte técnico.');
        }

        $this->archivoModel->insert([
            'id_cuenta'        => $id_cuenta,
            'id_empresa'       => $idEmpresa,
            'id_carpeta'       => $idCarpeta,
            'nombre_original'  => $archivo->getClientName(),
            'nombre_archivo'   => $nombreArchivo,
            'tipo_mime'        => $mime,
            'tamanio'          => $archivo->getSize(),
        ]);

        return redirect()->to($destino)->with('success', 'Archivo subido correctamente.');
    }

    public function eliminarArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/empresas')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (file_exists($ruta)) unlink($ruta);

        $this->archivoModel->delete($idarchivo);

        return redirect()->to($this->_rutaCarpeta((int) $archivo['id_empresa'], (int) $archivo['id_carpeta']))
            ->with('success', 'Archivo eliminado.');
    }

    public function verArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/empresas')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (!file_exists($ruta)) {
            return redirect()->to($this->_rutaCarpeta((int) $archivo['id_empresa'], (int) $archivo['id_carpeta']))
                ->with('error', 'Archivo no encontrado en el servidor.');
        }

        return $this->response
            ->setHeader('Content-Type', $archivo['tipo_mime'])
            ->setHeader('Content-Disposition', 'inline; filename="' . $archivo['nombre_original'] . '"')
            ->setBody(file_get_contents($ruta));
    }

    // -------------------------------------------------------

    private function _getEmpresa(int $id, int $id_cuenta): ?array
    {
        $e = $this->empresaModel->find($id);
        if (!$e || (int) $e['id_cuenta'] !== $id_cuenta) return null;
        return $e;
    }

    private function _rutaCarpeta(int $idEmpresa, ?int $idCarpetaPadre): string
    {
        return $idCarpetaPadre
            ? 'empresas/' . $idEmpresa . '/carpetas/' . $idCarpetaPadre
            : 'empresas/' . $idEmpresa . '/carpetas';
    }

    private function _getArchivo(int $idarchivo): ?array
    {
        $archivo = $this->archivoModel->getConDetalle($idarchivo);
        if (!$archivo || (int) $archivo['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $archivo;
    }
}
