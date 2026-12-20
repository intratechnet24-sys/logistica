<?php

namespace App\Controllers;

use App\Models\DocumentacionModel;
use App\Models\DocumentacionArchivoModel;
use App\Models\TipoDocumentacionModel;
use App\Models\PersonalModel;
use App\Models\EmpresaModel;
use App\Models\ProveedorModel;
use App\Models\CarpetaEmpresaModel;
use App\Models\CarpetaEmpresaArchivoModel;

/**
 * Carga, renovación, historial y legajo de documentos para los titulares
 * "personal", "empresa" y "proveedor" (vehículo sigue usando
 * Documentaciones.php, que no se tocó para no arriesgar lo que ya
 * funciona — ver nota en la migración de Fase 1).
 */
class DocumentosTitular extends BaseController
{
    protected DocumentacionModel $docModel;
    protected DocumentacionArchivoModel $archivoModel;
    protected TipoDocumentacionModel $tipoModel;
    protected PersonalModel $personalModel;
    protected EmpresaModel $empresaModel;
    protected ProveedorModel $proveedorModel;
    protected CarpetaEmpresaModel $carpetaEmpresaModel;
    protected CarpetaEmpresaArchivoModel $carpetaArchivoModel;

    const TITULARES_VALIDOS = ['personal', 'empresa', 'proveedor'];
    const MAX_ARCHIVOS       = 5;
    const UPLOAD_PATH        = FCPATH . 'uploads/documentaciones/';
    const MIMES_ALLOWED      = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    const EXT_ALLOWED        = ['jpg', 'jpeg', 'png', 'pdf'];

    public function __construct()
    {
        $this->docModel      = new DocumentacionModel();
        $this->archivoModel  = new DocumentacionArchivoModel();
        $this->tipoModel     = new TipoDocumentacionModel();
        $this->personalModel = new PersonalModel();
        $this->empresaModel  = new EmpresaModel();
        $this->proveedorModel = new ProveedorModel();
        $this->carpetaEmpresaModel  = new CarpetaEmpresaModel();
        $this->carpetaArchivoModel  = new CarpetaEmpresaArchivoModel();
    }

    // -------------------------------------------------------
    // Legajo (listado del titular)
    // -------------------------------------------------------

    public function legajo($titularTipo, $idTitular)
    {
        $titular = $this->_getTitular($titularTipo, (int) $idTitular);
        if (!$titular) return redirect()->to('/' . $this->_rutaIndex($titularTipo))->with('error', 'No encontrado.');

        $id_cuenta = (int) session('id_cuenta');
        $docs      = $this->docModel->getPorTitular($titularTipo, (int) $idTitular, $id_cuenta);

        foreach ($docs as &$d) {
            $d['archivos_count'] = $this->archivoModel->contarPorDocumentacion((int) $d['iddocumentacion']);
            $d['valoresCampos']  = $this->docModel->getValoresCampos((int) $d['iddocumentacion']);
        }
        unset($d);

        $carpetasRaiz = [];
        $archivosRaiz = [];
        if ($titularTipo === 'empresa') {
            $carpetasRaiz = $this->carpetaEmpresaModel->getHijas(null, (int) $idTitular);
            $archivosRaiz = $this->carpetaArchivoModel->getPorCarpeta(null, (int) $idTitular);
        }

        return view('documentos_titular/legajo', [
            'titulo'       => 'Documentación — ' . $this->_nombreTitular($titularTipo, $titular),
            'titularTipo'  => $titularTipo,
            'titular'      => $titular,
            'documentos'   => $docs,
            'carpetasRaiz' => $carpetasRaiz,
            'archivosRaiz' => $archivosRaiz,
        ]);
    }

    // -------------------------------------------------------
    // Carga
    // -------------------------------------------------------

    public function nuevo($titularTipo, $idTitular)
    {
        $titular = $this->_getTitular($titularTipo, (int) $idTitular);
        if (!$titular) return redirect()->to('/' . $this->_rutaIndex($titularTipo))->with('error', 'No encontrado.');

        $id_cuenta = (int) session('id_cuenta');

        // Solo se ofrecen tipos que todavía no tienen un documento actual
        // para este titular (si ya tiene uno, se renueva, no se duplica).
        $tiposTitular = $this->tipoModel->getListado($id_cuenta, $titularTipo, true);
        $actuales     = array_map('intval', array_column($this->docModel->getPorTitular($titularTipo, (int) $idTitular, $id_cuenta), 'idtipodocumentacion'));
        $tiposDisponibles = array_values(array_filter($tiposTitular, fn($t) => !in_array((int) $t['idtipodocumentacion'], $actuales, true)));

        $camposPorTipo = [];
        foreach ($tiposDisponibles as $t) {
            $camposPorTipo[(int) $t['idtipodocumentacion']] = $this->tipoModel->getCampos((int) $t['idtipodocumentacion']);
        }

        return view('documentos_titular/form', [
            'titulo'        => 'Cargar documento',
            'titularTipo'   => $titularTipo,
            'titular'       => $titular,
            'tipos'         => $tiposDisponibles,
            'camposPorTipo' => $camposPorTipo,
            'doc'           => null,
            'anterior'      => null,
            'campos'        => [],
        ]);
    }

    public function guardar()
    {
        $id_cuenta   = (int) session('id_cuenta');
        $titularTipo = (string) $this->request->getPost('titular_tipo');
        $idTitular   = (int) $this->request->getPost('id_titular');
        $idTipo      = (int) $this->request->getPost('idtipodocumentacion');

        if (!in_array($titularTipo, self::TITULARES_VALIDOS, true)) {
            return redirect()->to('/personal')->with('error', 'Titular inválido.');
        }

        $titular = $this->_getTitular($titularTipo, $idTitular);
        if (!$titular) return redirect()->to('/' . $this->_rutaIndex($titularTipo))->with('error', 'No encontrado.');

        $tipo = $this->tipoModel->getVisible($idTipo, $id_cuenta);
        if (!$tipo || $tipo['titular_tipo'] !== $titularTipo) {
            return redirect()->back()->withInput()->with('error', 'Tipo de documento no válido.');
        }

        $fecha     = (string) $this->request->getPost('fecha');
        $fechaVenc = $this->request->getPost('fecha_vencimiento') ?: null;

        if (!$fecha) {
            return redirect()->back()->withInput()->with('error', 'La fecha de emisión es obligatoria.');
        }
        if ($tipo['maneja_vencimiento'] && !$fechaVenc) {
            return redirect()->back()->withInput()->with('error', 'Este tipo de documento vence: la fecha de vencimiento es obligatoria.');
        }

        $estado = $fechaVenc ? $this->_calcularEstado($fechaVenc, (int) $tipo['dias_preaviso']) : 'vigente';
        $col    = $this->_columnaTitular($titularTipo);

        $payload = [
            $col                   => $idTitular,
            'id_cuenta'            => $id_cuenta,
            'idtipodocumentacion'  => $idTipo,
            'fecha'                => $fecha,
            'fecha_vencimiento'    => $fechaVenc,
            'descripcion'          => $this->request->getPost('descripcion'),
            'estado'               => $estado,
            'es_actual'            => 1,
            'id_usuario_carga'     => (int) session('id_usuario') ?: null,
        ];

        $idDoc = $this->docModel->insert($payload);
        $this->_guardarCampos((int) $idDoc, (int) $idTipo);

        return redirect()->to($this->_rutaLegajo($titularTipo, $idTitular))->with('success', 'Documento cargado correctamente.');
    }

    // -------------------------------------------------------
    // Renovación (regla 12: nuevo registro, conserva el anterior)
    // -------------------------------------------------------

    public function renovar($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $anterior  = $this->docModel->getUnaGenerica((int) $id, $id_cuenta);
        if (!$anterior || !in_array($anterior['tipo_titular_tipo'], self::TITULARES_VALIDOS, true)) {
            return redirect()->to('/personal')->with('error', 'Documento no encontrado.');
        }

        $titularTipo = $anterior['tipo_titular_tipo'];
        $idTitular   = (int) $anterior[$this->_columnaTitular($titularTipo)];
        $titular     = $this->_getTitular($titularTipo, $idTitular);
        $tipo        = $this->tipoModel->find((int) $anterior['idtipodocumentacion']);

        return view('documentos_titular/form', [
            'titulo'          => 'Renovar documento',
            'titularTipo'     => $titularTipo,
            'titular'         => $titular,
            'tipos'           => [],
            'doc'             => null,
            'anterior'        => $anterior,
            'campos'          => $this->tipoModel->getCampos((int) $anterior['idtipodocumentacion']),
            'valoresAnterior' => $this->docModel->getValoresCampos((int) $anterior['iddocumentacion']),
            'manejaVencimiento' => !empty($tipo['maneja_vencimiento']),
        ]);
    }

    public function guardarRenovacion($id)
    {
        $id_cuenta = (int) session('id_cuenta');
        $anterior  = $this->docModel->getUnaGenerica((int) $id, $id_cuenta);
        if (!$anterior || !in_array($anterior['tipo_titular_tipo'], self::TITULARES_VALIDOS, true)) {
            return redirect()->to('/personal')->with('error', 'Documento no encontrado.');
        }

        $titularTipo = $anterior['tipo_titular_tipo'];
        $idTitular   = (int) $anterior[$this->_columnaTitular($titularTipo)];
        $tipo        = $this->tipoModel->find((int) $anterior['idtipodocumentacion']);

        $fecha     = (string) $this->request->getPost('fecha');
        $fechaVenc = $this->request->getPost('fecha_vencimiento') ?: null;

        if (!$fecha) {
            return redirect()->back()->withInput()->with('error', 'La fecha de emisión es obligatoria.');
        }
        if (!empty($tipo['maneja_vencimiento']) && !$fechaVenc) {
            return redirect()->back()->withInput()->with('error', 'Este tipo de documento vence: la fecha de vencimiento es obligatoria.');
        }

        $estado = $fechaVenc ? $this->_calcularEstado($fechaVenc, (int) ($tipo['dias_preaviso'] ?? 10)) : 'vigente';
        $col    = $this->_columnaTitular($titularTipo);

        $idNuevo = $this->docModel->renovar($anterior, [
            $col                  => $idTitular,
            'id_cuenta'           => $id_cuenta,
            'idtipodocumentacion' => $anterior['idtipodocumentacion'],
            'fecha'               => $fecha,
            'fecha_vencimiento'   => $fechaVenc,
            'descripcion'         => $this->request->getPost('descripcion'),
            'estado'              => $estado,
            'id_usuario_carga'    => (int) session('id_usuario') ?: null,
        ]);
        $this->_guardarCampos($idNuevo, (int) $anterior['idtipodocumentacion']);

        return redirect()->to($this->_rutaLegajo($titularTipo, $idTitular))->with('success', 'Documento renovado. El anterior queda en el historial.');
    }

    public function eliminar($id)
    {
        $doc = $this->docModel->getUnaGenerica((int) $id, (int) session('id_cuenta'));
        if (!$doc || !in_array($doc['tipo_titular_tipo'], self::TITULARES_VALIDOS, true)) {
            return redirect()->to('/personal')->with('error', 'Documento no encontrado.');
        }

        $titularTipo = $doc['tipo_titular_tipo'];
        $idTitular   = (int) $doc[$this->_columnaTitular($titularTipo)];

        // Un documento histórico (ya reemplazado por una renovación) no se
        // puede borrar: además de romper la trazabilidad de la regla 12, la
        // FK fk_doc_reemplaza lo impide (la renovación lo referencia).
        if (!$doc['es_actual']) {
            return redirect()->to($this->_rutaLegajo($titularTipo, $idTitular))
                ->with('error', 'No se puede eliminar: es un documento histórico (ya fue reemplazado por una renovación).');
        }

        $archivos = $this->archivoModel->getPorDocumentacion((int) $id);
        foreach ($archivos as $a) {
            $ruta = self::UPLOAD_PATH . $a['nombre_archivo'];
            if (file_exists($ruta)) unlink($ruta);
        }
        $this->docModel->delete($id);

        return redirect()->to($this->_rutaLegajo($titularTipo, $idTitular))->with('success', 'Documento eliminado.');
    }

    // -------------------------------------------------------
    // Archivos adjuntos (mismo patrón que Documentaciones/Contratos)
    // -------------------------------------------------------

    public function archivos($id)
    {
        $doc = $this->docModel->getUnaGenerica((int) $id, (int) session('id_cuenta'));
        if (!$doc) return redirect()->to('/personal')->with('error', 'Documento no encontrado.');

        return view('documentos_titular/archivos', [
            'titulo'        => 'Archivos — ' . $doc['tipo_descripcion'],
            'doc'           => $doc,
            'archivos'      => $this->archivoModel->getPorDocumentacion((int) $id),
            'max'           => self::MAX_ARCHIVOS,
            'valoresCampos' => $this->docModel->getValoresCampos((int) $id),
        ]);
    }

    public function subirArchivo($id)
    {
        $doc = $this->docModel->getUnaGenerica((int) $id, (int) session('id_cuenta'));
        if (!$doc) return redirect()->to('/personal')->with('error', 'Documento no encontrado.');

        if ($this->archivoModel->contarPorDocumentacion($id) >= self::MAX_ARCHIVOS) {
            return redirect()->to('documentos-titular/archivos/' . $id)
                ->with('error', 'Límite de ' . self::MAX_ARCHIVOS . ' archivos alcanzado.');
        }

        $archivo = $this->request->getFile('archivo');
        if (!$archivo || !$archivo->isValid()) {
            return redirect()->to('documentos-titular/archivos/' . $id)->with('error', 'Archivo inválido.');
        }

        $mime = $archivo->getClientMimeType();
        $ext  = strtolower($archivo->getClientExtension());
        if (!in_array($mime, self::MIMES_ALLOWED, true) || !in_array($ext, self::EXT_ALLOWED, true)) {
            return redirect()->to('documentos-titular/archivos/' . $id)->with('error', 'Solo se permiten archivos JPG, PNG o PDF.');
        }
        if ($archivo->getSize() > 10 * 1024 * 1024) {
            return redirect()->to('documentos-titular/archivos/' . $id)->with('error', 'El archivo supera el límite de 10 MB.');
        }

        if (!is_dir(self::UPLOAD_PATH) && !mkdir(self::UPLOAD_PATH, 0755, true) && !is_dir(self::UPLOAD_PATH)) {
            log_message('error', '[DocumentosTitular] No se pudo crear la carpeta de uploads: ' . self::UPLOAD_PATH);
            return redirect()->to('documentos-titular/archivos/' . $id)->with('error', 'No se pudo guardar el archivo (carpeta de destino). Avisale al soporte técnico.');
        }

        $nombreArchivo = 'doc_' . $id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destino       = rtrim(self::UPLOAD_PATH, '/') . '/' . $nombreArchivo;
        $movido        = false;

        try {
            $archivo->move(self::UPLOAD_PATH, $nombreArchivo);
            $movido = true;
        } catch (\Throwable $e) {
            log_message('error', '[DocumentosTitular] move() falló: ' . $e->getMessage());
        }

        if (!$movido) {
            $origen = $archivo->getTempName();
            if (is_uploaded_file($origen) && @copy($origen, $destino)) {
                @unlink($origen);
                $movido = true;
            } else {
                log_message('error', sprintf(
                    '[DocumentosTitular] copy() de respaldo también falló. origen=%s existe=%d es_subido=%d destino=%s carpeta_escribible=%d',
                    $origen, file_exists($origen) ? 1 : 0, is_uploaded_file($origen) ? 1 : 0, $destino, is_writable(self::UPLOAD_PATH) ? 1 : 0
                ));
            }
        }

        if (!$movido) {
            return redirect()->to('documentos-titular/archivos/' . $id)->with('error', 'No se pudo guardar el archivo. Avisale al soporte técnico.');
        }

        $this->archivoModel->insert([
            'iddocumentacion' => $id,
            'nombre_original' => $archivo->getClientName(),
            'nombre_archivo'  => $nombreArchivo,
            'tipo_mime'       => $mime,
            'tamanio'         => $archivo->getSize(),
        ]);

        return redirect()->to('documentos-titular/archivos/' . $id)->with('success', 'Archivo subido correctamente.');
    }

    public function eliminarArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/personal')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (file_exists($ruta)) unlink($ruta);

        $this->archivoModel->delete($idarchivo);
        return redirect()->to('documentos-titular/archivos/' . $archivo['iddocumentacion'])->with('success', 'Archivo eliminado.');
    }

    public function verArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/personal')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (!file_exists($ruta)) {
            return redirect()->to('documentos-titular/archivos/' . $archivo['iddocumentacion'])->with('error', 'Archivo no encontrado en el servidor.');
        }

        return $this->response
            ->setHeader('Content-Type', $archivo['tipo_mime'])
            ->setHeader('Content-Disposition', 'inline; filename="' . $archivo['nombre_original'] . '"')
            ->setBody(file_get_contents($ruta));
    }

    // -------------------------------------------------------
    // Legajo en ZIP (regla 16)
    // -------------------------------------------------------

    public function legajoZip($titularTipo, $idTitular)
    {
        $titular = $this->_getTitular($titularTipo, (int) $idTitular);
        if (!$titular) return redirect()->to('/' . $this->_rutaIndex($titularTipo))->with('error', 'No encontrado.');

        $id_cuenta = (int) session('id_cuenta');
        $docs      = $this->docModel->getPorTitular($titularTipo, (int) $idTitular, $id_cuenta);

        if (!$docs) {
            return redirect()->to($this->_rutaLegajo($titularTipo, (int) $idTitular))->with('error', 'No hay documentos para armar el legajo.');
        }

        // Se arma la lista de archivos ANTES de abrir el ZipArchive: si
        // ningún documento actual tiene un archivo realmente presente en
        // disco, no se abre ningún ZIP. Cerrar un ZipArchive sin haberle
        // agregado nada se comporta distinto según la versión de libzip del
        // hosting (en algunas tira un error fatal en vez de un ZIP vacío).
        $paraIncluir = [];
        foreach ($docs as $d) {
            foreach ($this->archivoModel->getPorDocumentacion((int) $d['iddocumentacion']) as $a) {
                $ruta = self::UPLOAD_PATH . $a['nombre_archivo'];
                if (!file_exists($ruta)) continue;
                $paraIncluir[] = [
                    'ruta'    => $ruta,
                    'carpeta' => preg_replace('/[^A-Za-z0-9_\- ]/', '', (string) $d['tipo_descripcion']),
                    'nombre'  => $a['nombre_original'],
                ];
            }
        }

        if (!$paraIncluir) {
            return redirect()->to($this->_rutaLegajo($titularTipo, (int) $idTitular))->with('error', 'Los documentos actuales no tienen archivos adjuntos para incluir en el legajo.');
        }

        $zip  = new \ZipArchive();
        $tmp  = WRITEPATH . 'uploads/legajo_' . uniqid() . '.zip';
        if (!is_dir(WRITEPATH . 'uploads')) mkdir(WRITEPATH . 'uploads', 0755, true);

        if ($zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            log_message('error', '[DocumentosTitular] No se pudo crear el ZIP del legajo en ' . $tmp);
            return redirect()->to($this->_rutaLegajo($titularTipo, (int) $idTitular))->with('error', 'No se pudo armar el legajo. Avisale al soporte técnico.');
        }

        foreach ($paraIncluir as $f) {
            $zip->addFile($f['ruta'], $f['carpeta'] . '/' . $f['nombre']);
        }
        $zip->close();

        $nombreDescarga = 'legajo_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $this->_nombreTitular($titularTipo, $titular)) . '.zip';

        // CI4's DownloadResponse no tiene "borrar después de enviar": se lee
        // el contenido a memoria y se borra el temporal de una, antes de
        // devolver la respuesta.
        $zipContent = file_get_contents($tmp);
        @unlink($tmp);

        return $this->response->download($nombreDescarga, $zipContent);
    }

    // -------------------------------------------------------

    private function _calcularEstado(string $fechaVenc, int $diasPreaviso): string
    {
        $hoy       = new \DateTime();
        $venc      = new \DateTime($fechaVenc);
        $porVencer = (new \DateTime())->modify("+{$diasPreaviso} days");

        if ($venc < $hoy)        return 'vencido';
        if ($venc <= $porVencer) return 'por_vencer';
        return 'vigente';
    }

    private function _guardarCampos(int $idDoc, int $idTipo): void
    {
        $campos = $this->tipoModel->getCampos($idTipo);
        if (!$campos) return;

        $db = db_connect();
        foreach ($campos as $c) {
            $valor = $this->request->getPost('campo_' . $c['idcampo']);
            if ($valor === null || $valor === '') continue;
            $db->table('documentacion_valores')->insert([
                'iddocumentacion' => $idDoc,
                'idcampo'         => $c['idcampo'],
                'valor'           => $valor,
            ]);
        }
    }

    private function _getTitular(string $titularTipo, int $id): ?array
    {
        if (!in_array($titularTipo, self::TITULARES_VALIDOS, true)) return null;
        $id_cuenta = (int) session('id_cuenta');

        if ($titularTipo === 'personal') {
            $p = $this->personalModel->find($id);
            if (!$p || (int) $p['id_cuenta'] !== $id_cuenta) return null;
            return $p;
        }

        if ($titularTipo === 'proveedor') {
            return $this->proveedorModel->getUno($id, $id_cuenta);
        }

        $e = $this->empresaModel->find($id);
        if (!$e || (int) $e['id_cuenta'] !== $id_cuenta) return null;
        return $e;
    }

    private function _columnaTitular(string $titularTipo): string
    {
        return match ($titularTipo) {
            'personal'  => 'id_personal',
            'proveedor' => 'id_proveedor',
            default     => 'id_empresa',
        };
    }

    private function _nombreTitular(string $titularTipo, array $titular): string
    {
        return $titularTipo === 'personal'
            ? $titular['apellido'] . ', ' . $titular['nombre']
            : $titular['razon_social'];
    }

    private function _rutaIndex(string $titularTipo): string
    {
        return match ($titularTipo) {
            'personal'  => 'personal',
            'proveedor' => 'proveedores',
            default     => 'empresas',
        };
    }

    private function _rutaLegajo(string $titularTipo, int $idTitular): string
    {
        return $this->_rutaIndex($titularTipo) . '/' . $idTitular . '/documentos';
    }

    private function _getArchivo(int $idarchivo): ?array
    {
        $archivo = $this->archivoModel->getConDetalle($idarchivo);
        if (!$archivo || (int) $archivo['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $archivo;
    }
}
