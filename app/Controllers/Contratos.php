<?php

namespace App\Controllers;

use App\Models\ContratoModel;
use App\Models\ContratoArchivoModel;
use App\Models\ContratoDocumentoModel;
use App\Models\ClienteModel;
use App\Models\OrdenServicioModel;
use App\Models\EmpresaModel;
use App\Models\PerfilModel;
use App\Models\PlantillaDocModel;
use App\Models\TipoDocumentacionModel;
use App\Libraries\EstadoDocumentalHelper;

class Contratos extends BaseController
{
    protected ContratoModel $contratoModel;
    protected ContratoArchivoModel $archivoModel;
    protected ContratoDocumentoModel $contratoDocModel;
    protected ClienteModel $clienteModel;
    protected OrdenServicioModel $ordenModel;
    protected EmpresaModel $empresaModel;
    protected PerfilModel $perfilModel;
    protected PlantillaDocModel $plantillaModel;
    protected TipoDocumentacionModel $tipoDocModel;
    protected EstadoDocumentalHelper $estadoHelper;

    const MAX_ARCHIVOS_MB = 10;
    // FCPATH (como Documentaciones/Certificados), no WRITEPATH: en producción
    // "writable/uploads/" nunca se usó y crearlo de cero con mkdir() dentro de
    // writable/ dio 500 (probablemente permisos del hosting). FCPATH/uploads/
    // ya existe y es escribible porque los otros módulos de adjuntos lo usan.
    const UPLOAD_PATH      = FCPATH . 'uploads/contratos/';
    const MIMES_ALLOWED    = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
    const EXT_ALLOWED      = ['jpg', 'jpeg', 'png', 'pdf'];

    public function __construct()
    {
        $this->contratoModel    = new ContratoModel();
        $this->archivoModel     = new ContratoArchivoModel();
        $this->contratoDocModel = new ContratoDocumentoModel();
        $this->clienteModel     = new ClienteModel();
        $this->ordenModel       = new OrdenServicioModel();
        $this->empresaModel     = new EmpresaModel();
        $this->perfilModel      = new PerfilModel();
        $this->plantillaModel   = new PlantillaDocModel();
        $this->tipoDocModel     = new TipoDocumentacionModel();
        $this->estadoHelper     = new EstadoDocumentalHelper();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('contratos/index', [
            'titulo'    => 'Contratos',
            'contratos' => $this->contratoModel->getConDetalle($id_cuenta),
        ]);
    }

    public function nuevo()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('contratos/form', [
            'titulo'   => 'Nuevo Contrato',
            'contrato' => null,
            'clientes' => $this->clienteModel->getListado($id_cuenta),
            'empresas' => $this->empresaModel->getActivas($id_cuenta),
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');

        if (!$this->validate($this->_reglas())) {
            return view('contratos/form', [
                'titulo'     => 'Nuevo Contrato',
                'contrato'   => null,
                'clientes'   => $this->clienteModel->getListado($id_cuenta),
                'empresas'   => $this->empresaModel->getActivas($id_cuenta),
                'validation' => $this->validator,
            ]);
        }

        $cliente = $this->_getCliente((int) $this->request->getPost('id_cliente'), $id_cuenta);
        if (!$cliente) {
            return redirect()->back()->withInput()->with('error', 'Cliente no encontrado.');
        }

        if ($this->request->getPost('fecha_hasta') < $this->request->getPost('fecha_desde')) {
            return redirect()->back()->withInput()->with('error', 'La fecha "hasta" no puede ser anterior a la fecha "desde".');
        }

        $id = $this->contratoModel->insert([
            'id_cliente'   => $cliente['id'],
            'id_empresa'   => $this->_idEmpresaDelPost($id_cuenta),
            'denominacion' => $this->request->getPost('denominacion'),
            'fecha_desde'  => $this->request->getPost('fecha_desde'),
            'fecha_hasta'  => $this->request->getPost('fecha_hasta'),
            'dias_aviso'   => (int) $this->request->getPost('dias_aviso') ?: 15,
            'descripcion'  => $this->request->getPost('descripcion'),
        ]);

        return redirect()->to('/contratos/ver/' . $id)->with('success', 'Contrato creado correctamente.');
    }

    public function editar($id)
    {
        $contrato = $this->_getContrato((int) $id);
        if (!$contrato) return redirect()->to('/contratos')->with('error', 'Contrato no encontrado.');

        $id_cuenta = (int) session('id_cuenta');
        return view('contratos/form', [
            'titulo'   => 'Editar Contrato',
            'contrato' => $contrato,
            'clientes' => $this->clienteModel->getListado($id_cuenta),
            'empresas' => $this->empresaModel->getActivas($id_cuenta),
        ]);
    }

    public function actualizar($id)
    {
        $contrato = $this->_getContrato((int) $id);
        if (!$contrato) return redirect()->to('/contratos')->with('error', 'Contrato no encontrado.');

        $id_cuenta = (int) session('id_cuenta');

        if (!$this->validate($this->_reglas())) {
            return view('contratos/form', [
                'titulo'     => 'Editar Contrato',
                'contrato'   => $contrato,
                'clientes'   => $this->clienteModel->getListado($id_cuenta),
                'empresas'   => $this->empresaModel->getActivas($id_cuenta),
                'validation' => $this->validator,
            ]);
        }

        $cliente = $this->_getCliente((int) $this->request->getPost('id_cliente'), $id_cuenta);
        if (!$cliente) {
            return redirect()->back()->withInput()->with('error', 'Cliente no encontrado.');
        }

        if ($this->request->getPost('fecha_hasta') < $this->request->getPost('fecha_desde')) {
            return redirect()->back()->withInput()->with('error', 'La fecha "hasta" no puede ser anterior a la fecha "desde".');
        }

        $this->contratoModel->update($id, [
            'id_cliente'   => $cliente['id'],
            'id_empresa'   => $this->_idEmpresaDelPost($id_cuenta),
            'denominacion' => $this->request->getPost('denominacion'),
            'fecha_desde'  => $this->request->getPost('fecha_desde'),
            'fecha_hasta'  => $this->request->getPost('fecha_hasta'),
            'dias_aviso'   => (int) $this->request->getPost('dias_aviso') ?: 15,
            'descripcion'  => $this->request->getPost('descripcion'),
        ]);

        return redirect()->to('/contratos/ver/' . $id)->with('success', 'Contrato actualizado.');
    }

    public function ver($id)
    {
        $contrato = $this->_getContrato((int) $id);
        if (!$contrato) return redirect()->to('/contratos')->with('error', 'Contrato no encontrado.');

        $id_cuenta = (int) session('id_cuenta');

        return view('contratos/ver', [
            'titulo'           => 'Contrato — ' . $contrato['denominacion'],
            'contrato'         => $contrato,
            'archivos'         => $this->archivoModel->getPorContrato((int) $id),
            'ordenes'          => $this->ordenModel->getDeContrato((int) $id),
            'itemsRequeridos'  => $this->contratoDocModel->getPorContrato((int) $id),
            'tiposDoc'         => $this->tipoDocModel->getListado($id_cuenta, null, true),
            'perfiles'         => $this->perfilModel->getListado($id_cuenta, true),
            'plantillas'       => $this->plantillaModel->getListado($id_cuenta),
            'estadoDocumental' => $this->estadoHelper->calcularParaContrato($contrato, $id_cuenta),
        ]);
    }

    public function eliminar($id)
    {
        $contrato = $this->_getContrato((int) $id);
        if (!$contrato) return redirect()->to('/contratos')->with('error', 'Contrato no encontrado.');

        $enUso = db_connect()->table('ordenes_servicio')->where('id_contrato', $id)->countAllResults();
        if ($enUso > 0) {
            return redirect()->to('/contratos')->with('error', "No se puede eliminar: tiene {$enUso} orden(es) de servicio asociada(s).");
        }

        $archivos = $this->archivoModel->getPorContrato((int) $id);
        foreach ($archivos as $a) {
            $ruta = self::UPLOAD_PATH . $a['nombre_archivo'];
            if (file_exists($ruta)) unlink($ruta);
        }

        $this->contratoModel->delete($id);
        return redirect()->to('/contratos')->with('success', 'Contrato eliminado.');
    }

    // -------------------------------------------------------
    // Archivos adjuntos
    // -------------------------------------------------------

    public function subirArchivo($id)
    {
        $contrato = $this->_getContrato((int) $id);
        if (!$contrato) return redirect()->to('/contratos')->with('error', 'Contrato no encontrado.');

        $archivo = $this->request->getFile('archivo');
        if (!$archivo || !$archivo->isValid()) {
            return redirect()->to('contratos/ver/' . $id)->with('error', 'Archivo inválido.');
        }

        $mime = $archivo->getClientMimeType();
        $ext  = strtolower($archivo->getClientExtension());

        if (!in_array($mime, self::MIMES_ALLOWED) || !in_array($ext, self::EXT_ALLOWED)) {
            return redirect()->to('contratos/ver/' . $id)->with('error', 'Solo se permiten archivos JPG, PNG o PDF.');
        }

        if ($archivo->getSize() > self::MAX_ARCHIVOS_MB * 1024 * 1024) {
            return redirect()->to('contratos/ver/' . $id)->with('error', 'El archivo supera el límite de ' . self::MAX_ARCHIVOS_MB . ' MB.');
        }

        if (!is_dir(self::UPLOAD_PATH) && !mkdir(self::UPLOAD_PATH, 0755, true) && !is_dir(self::UPLOAD_PATH)) {
            log_message('error', '[Contratos] No se pudo crear la carpeta de uploads: ' . self::UPLOAD_PATH);
            return redirect()->to('contratos/ver/' . $id)->with('error', 'No se pudo guardar el archivo (carpeta de destino). Avisale al soporte técnico.');
        }

        $nombreArchivo = 'contrato_' . $id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destino       = rtrim(self::UPLOAD_PATH, '/') . '/' . $nombreArchivo;
        $movido        = false;

        try {
            $archivo->move(self::UPLOAD_PATH, $nombreArchivo);
            $movido = true;
        } catch (\Throwable $e) {
            log_message('error', '[Contratos] move() falló: ' . $e->getMessage());
        }

        if (!$movido) {
            // En este hosting move_uploaded_file() puede fallar sin motivo reportado.
            // copy() no depende del registro interno de "archivo subido por HTTP" de PHP.
            $origen = $archivo->getTempName();
            if (is_uploaded_file($origen) && @copy($origen, $destino)) {
                @unlink($origen);
                $movido = true;
            } else {
                log_message('error', sprintf(
                    '[Contratos] copy() de respaldo también falló. origen=%s existe=%d es_subido=%d destino=%s carpeta_escribible=%d',
                    $origen,
                    file_exists($origen) ? 1 : 0,
                    is_uploaded_file($origen) ? 1 : 0,
                    $destino,
                    is_writable(self::UPLOAD_PATH) ? 1 : 0
                ));
            }
        }

        if (!$movido) {
            return redirect()->to('contratos/ver/' . $id)->with('error', 'No se pudo guardar el archivo. Avisale al soporte técnico.');
        }

        $this->archivoModel->insert([
            'id_contrato'      => $id,
            'nombre_original'  => $archivo->getClientName(),
            'nombre_archivo'   => $nombreArchivo,
            'tipo_mime'        => $mime,
            'tamanio'          => $archivo->getSize(),
        ]);

        return redirect()->to('contratos/ver/' . $id)->with('success', 'Archivo subido correctamente.');
    }

    public function eliminarArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/contratos')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (file_exists($ruta)) unlink($ruta);

        $this->archivoModel->delete($idarchivo);
        return redirect()->to('contratos/ver/' . $archivo['id_contrato'])->with('success', 'Archivo eliminado.');
    }

    public function verArchivo($idarchivo)
    {
        $archivo = $this->_getArchivo((int) $idarchivo);
        if (!$archivo) return redirect()->to('/contratos')->with('error', 'Archivo no encontrado.');

        $ruta = self::UPLOAD_PATH . $archivo['nombre_archivo'];
        if (!file_exists($ruta)) {
            return redirect()->to('contratos/ver/' . $archivo['id_contrato'])->with('error', 'Archivo no encontrado en el servidor.');
        }

        return $this->response
            ->setHeader('Content-Type', $archivo['tipo_mime'])
            ->setHeader('Content-Disposition', 'inline; filename="' . $archivo['nombre_original'] . '"')
            ->setBody(file_get_contents($ruta));
    }

    // -------------------------------------------------------
    // Documentación requerida del contrato
    // -------------------------------------------------------

    public function agregarDocumentoRequerido($id)
    {
        $contrato = $this->_getContrato((int) $id);
        if (!$contrato) return redirect()->to('/contratos')->with('error', 'Contrato no encontrado.');

        $id_cuenta = (int) session('id_cuenta');
        $idTipo    = (int) $this->request->getPost('idtipodocumentacion');

        $tipo = $this->tipoDocModel->getVisible($idTipo, $id_cuenta);
        if (!$tipo) {
            return redirect()->to('contratos/ver/' . $id)->with('error', 'Tipo de documentación no encontrado.');
        }

        $idPerfil = null;
        if ($tipo['titular_tipo'] === 'personal' && $this->request->getPost('id_perfil')) {
            $perfil       = $this->perfilModel->getListado($id_cuenta, false);
            $idsValidos   = array_map('intval', array_column($perfil, 'id_perfil'));
            $idPerfilPost = (int) $this->request->getPost('id_perfil');
            if (in_array($idPerfilPost, $idsValidos, true)) {
                $idPerfil = $idPerfilPost;
            }
        }

        $agregado = $this->contratoDocModel->agregar((int) $id, $idTipo, (bool) $this->request->getPost('obligatorio'), $idPerfil);

        return redirect()->to('contratos/ver/' . $id . '#tabDocReq')->with(
            $agregado ? 'success' : 'error',
            $agregado ? 'Ítem agregado a la documentación requerida.' : 'Ese tipo (con ese perfil) ya estaba en la lista.'
        );
    }

    public function quitarDocumentoRequerido($iditem)
    {
        $item = $this->contratoDocModel->find((int) $iditem);
        if (!$item) return redirect()->to('/contratos')->with('error', 'Ítem no encontrado.');

        $contrato = $this->_getContrato((int) $item['id_contrato']);
        if (!$contrato) return redirect()->to('/contratos')->with('error', 'Contrato no encontrado.');

        $this->contratoDocModel->delete($iditem);

        return redirect()->to('contratos/ver/' . $contrato['id_contrato'] . '#tabDocReq')->with('success', 'Ítem quitado de la documentación requerida.');
    }

    public function aplicarPlantilla($id)
    {
        $contrato = $this->_getContrato((int) $id);
        if (!$contrato) return redirect()->to('/contratos')->with('error', 'Contrato no encontrado.');

        $id_cuenta    = (int) session('id_cuenta');
        $idPlantilla  = (int) $this->request->getPost('id_plantilla');

        $plantilla = $this->plantillaModel->getUna($idPlantilla, $id_cuenta);
        if (!$plantilla) {
            return redirect()->to('contratos/ver/' . $id . '#tabDocReq')->with('error', 'Plantilla no encontrada.');
        }

        $items     = $this->plantillaModel->getItems($idPlantilla);
        $agregados = $this->contratoDocModel->aplicarPlantilla((int) $id, $items);

        return redirect()->to('contratos/ver/' . $id . '#tabDocReq')->with('success',
            $agregados > 0
                ? "Se agregaron {$agregados} ítem(s) de la plantilla \"{$plantilla['nombre']}\"."
                : 'La plantilla no tenía ítems nuevos para agregar (ya estaban todos presentes).'
        );
    }

    // -------------------------------------------------------

    private function _idEmpresaDelPost(int $id_cuenta): ?int
    {
        $idEmpresa = (int) $this->request->getPost('id_empresa');
        if (!$idEmpresa) return null;

        $empresa = $this->empresaModel->find($idEmpresa);
        if (!$empresa || (int) $empresa['id_cuenta'] !== $id_cuenta) return null;

        return $idEmpresa;
    }

    private function _reglas(): array
    {
        return [
            'id_cliente'   => 'required|integer',
            'denominacion' => 'required|max_length[150]',
            'fecha_desde'  => 'required|valid_date[Y-m-d]',
            'fecha_hasta'  => 'required|valid_date[Y-m-d]',
            'dias_aviso'   => 'permit_empty|integer|greater_than[0]',
        ];
    }

    private function _getCliente(int $id, int $id_cuenta): ?array
    {
        $cliente = $this->clienteModel->find($id);
        if (!$cliente || (int) $cliente['cuenta_id'] !== $id_cuenta) return null;
        return $cliente;
    }

    /**
     * Busca un contrato por id y valida que su cliente pertenezca a la cuenta
     * activa (evita IDOR). La cuenta del contrato se hereda de clientes.cuenta_id.
     */
    private function _getContrato(int $id): ?array
    {
        $contrato = $this->contratoModel->getUnoConDetalle($id);
        if (!$contrato || (int) $contrato['cuenta_id'] !== (int) session('id_cuenta')) return null;
        return $contrato;
    }

    private function _getArchivo(int $idarchivo): ?array
    {
        $archivo = $this->archivoModel->getConDetalle($idarchivo);
        if (!$archivo || (int) $archivo['cuenta_id'] !== (int) session('id_cuenta')) return null;
        return $archivo;
    }
}
