<?php

namespace App\Controllers;

use App\Models\PersonalModel;
use App\Models\UsuarioModel;
use App\Models\CuentaUsuarioModel;
use App\Models\PerfilModel;
use App\Models\RosterModel;

class Personal extends BaseController
{
    protected PersonalModel $model;
    protected UsuarioModel $usuarioModel;
    protected CuentaUsuarioModel $cuentaUsuarioModel;
    protected PerfilModel $perfilModel;
    protected RosterModel $rosterModel;

    const MAX_FOTO_MB   = 3;
    // FCPATH (como Contratos/OrdenesServicio), no WRITEPATH: ver nota en Contratos.php.
    const UPLOAD_PATH   = FCPATH . 'uploads/personal/';
    const MIMES_ALLOWED = ['image/jpeg', 'image/png', 'image/jpg'];
    const EXT_ALLOWED   = ['jpg', 'jpeg', 'png'];

    public function __construct()
    {
        $this->model              = new PersonalModel();
        $this->usuarioModel       = new UsuarioModel();
        $this->cuentaUsuarioModel = new CuentaUsuarioModel();
        $this->perfilModel        = new PerfilModel();
        $this->rosterModel        = new RosterModel();
    }

    public function index()
    {
        $id_cuenta = (int) session('id_cuenta');

        $filtros = [];
        if ($this->request->getGet('chofer') === '1') $filtros['solo_choferes'] = true;
        if ($this->request->getGet('usuario') === '1') $filtros['con_usuario'] = true;
        if ($this->request->getGet('usuario') === '0') $filtros['con_usuario'] = false;

        return view('personal/index', [
            'titulo'   => 'Personal',
            'personal' => $this->model->getConUsuario($id_cuenta, $filtros),
        ]);
    }

    public function nuevo()
    {
        $id_cuenta = (int) session('id_cuenta');
        return view('personal/form', [
            'titulo'            => 'Nuevo Personal',
            'persona'           => null,
            'usuarios'          => $this->_usuariosDisponibles($id_cuenta, null),
            'perfiles'          => $this->perfilModel->getListado($id_cuenta, true),
            'perfilesAsignados' => [],
            'rosters'           => $this->rosterModel->getListado($id_cuenta, true),
        ]);
    }

    public function guardar()
    {
        $id_cuenta = (int) session('id_cuenta');
        $dni       = trim((string) $this->request->getPost('dni'));

        if (!$this->validate($this->_reglas()) || $this->_dniDuplicado($id_cuenta, $dni)) {
            if ($this->validator->getErrors() === [] && $dni !== '') {
                $this->validator->setError('dni', 'Ya existe una persona con ese DNI en esta cuenta.');
            }
            return view('personal/form', [
                'titulo'            => 'Nuevo Personal',
                'persona'           => null,
                'usuarios'          => $this->_usuariosDisponibles($id_cuenta, null),
                'perfiles'          => $this->perfilModel->getListado($id_cuenta, true),
                'perfilesAsignados' => [],
                'rosters'           => $this->rosterModel->getListado($id_cuenta, true),
                'validation'        => $this->validator,
            ]);
        }

        $foto = $this->_procesarFoto(null);
        if (!$foto['ok']) {
            return redirect()->back()->withInput()->with('error', $foto['error']);
        }

        $idUsuario = $this->_idUsuarioValido($id_cuenta, $this->request->getPost('id_usuario'), null);

        $idPersonal = $this->model->insert([
            'id_cuenta'  => $id_cuenta,
            'apellido'   => $this->request->getPost('apellido'),
            'nombre'     => $this->request->getPost('nombre'),
            'dni'        => $this->request->getPost('dni'),
            'cuil'       => $this->request->getPost('cuil'),
            'telefono'   => $this->request->getPost('telefono'),
            'email'      => $this->request->getPost('email'),
            'foto'       => $foto['nombre'],
            'es_chofer'  => $this->request->getPost('es_chofer') ? 1 : 0,
            'id_usuario' => $idUsuario,
            'id_roster'  => $this->request->getPost('id_roster') ?: null,
            'cct'        => $this->request->getPost('cct'),
            'cargo'      => $this->request->getPost('cargo'),
            'nacionalidad' => $this->request->getPost('nacionalidad'),
        ]);
        $this->_guardarPerfiles((int) $idPersonal, $id_cuenta);

        return redirect()->to('/personal')->with('success', 'Persona registrada correctamente.');
    }

    public function editar($id)
    {
        $persona = $this->_getPersonal((int) $id);
        if (!$persona) return redirect()->to('/personal')->with('error', 'Registro no encontrado.');

        $id_cuenta = (int) session('id_cuenta');
        return view('personal/form', [
            'titulo'            => 'Editar Personal',
            'persona'           => $persona,
            'usuarios'          => $this->_usuariosDisponibles($id_cuenta, (int) $persona['id_usuario']),
            'perfiles'          => $this->perfilModel->getListado($id_cuenta, true),
            'perfilesAsignados' => $this->_perfilesDePersona((int) $id),
            'rosters'           => $this->rosterModel->getListado($id_cuenta, true),
        ]);
    }

    public function actualizar($id)
    {
        $persona = $this->_getPersonal((int) $id);
        if (!$persona) return redirect()->to('/personal')->with('error', 'Registro no encontrado.');

        $id_cuenta = (int) session('id_cuenta');
        $dni       = trim((string) $this->request->getPost('dni'));

        if (!$this->validate($this->_reglas()) || $this->_dniDuplicado($id_cuenta, $dni, (int) $id)) {
            if ($this->validator->getErrors() === [] && $dni !== '') {
                $this->validator->setError('dni', 'Ya existe una persona con ese DNI en esta cuenta.');
            }
            return view('personal/form', [
                'titulo'            => 'Editar Personal',
                'persona'           => $persona,
                'usuarios'          => $this->_usuariosDisponibles($id_cuenta, (int) $persona['id_usuario']),
                'perfiles'          => $this->perfilModel->getListado($id_cuenta, true),
                'perfilesAsignados' => $this->_perfilesDePersona((int) $id),
                'rosters'           => $this->rosterModel->getListado($id_cuenta, true),
                'validation'        => $this->validator,
            ]);
        }

        $foto = $this->_procesarFoto($persona['foto'] ?? null);
        if (!$foto['ok']) {
            return redirect()->back()->withInput()->with('error', $foto['error']);
        }

        $idUsuario = $this->_idUsuarioValido($id_cuenta, $this->request->getPost('id_usuario'), $persona['id_usuario'] ? (int) $persona['id_usuario'] : null);

        $this->model->update($id, [
            'apellido'   => $this->request->getPost('apellido'),
            'nombre'     => $this->request->getPost('nombre'),
            'dni'        => $this->request->getPost('dni'),
            'cuil'       => $this->request->getPost('cuil'),
            'telefono'   => $this->request->getPost('telefono'),
            'email'      => $this->request->getPost('email'),
            'foto'       => $foto['nombre'],
            'es_chofer'  => $this->request->getPost('es_chofer') ? 1 : 0,
            'id_usuario' => $idUsuario,
            'activo'     => $this->request->getPost('activo') ? 1 : 0,
            'id_roster'  => $this->request->getPost('id_roster') ?: null,
            'cct'        => $this->request->getPost('cct'),
            'cargo'      => $this->request->getPost('cargo'),
            'nacionalidad' => $this->request->getPost('nacionalidad'),
        ]);
        $this->_guardarPerfiles((int) $id, $id_cuenta);

        return redirect()->to('/personal')->with('success', 'Persona actualizada.');
    }

    public function eliminar($id)
    {
        $persona = $this->_getPersonal((int) $id);
        if (!$persona) return redirect()->to('/personal')->with('error', 'Registro no encontrado.');

        $enUso = db_connect()->table('ordenes_servicio')->where('id_chofer', $id)->countAllResults();
        if ($enUso > 0) {
            return redirect()->to('/personal')->with('error', "No se puede eliminar: tiene {$enUso} orden(es) de servicio asociada(s) como chofer.");
        }

        $conDocumentos = db_connect()->table('documentaciones')->where('id_personal', $id)->countAllResults();
        if ($conDocumentos > 0) {
            return redirect()->to('/personal')->with('error', "No se puede eliminar: tiene {$conDocumentos} documento(s) cargado(s). Desactivala en su lugar.");
        }

        if (!empty($persona['foto'])) {
            $ruta = rtrim(self::UPLOAD_PATH, '/') . '/' . $persona['foto'];
            if (file_exists($ruta)) unlink($ruta);
        }

        $this->model->delete($id);
        return redirect()->to('/personal')->with('success', 'Persona eliminada.');
    }

    private function _reglas(): array
    {
        return [
            'apellido' => 'required|max_length[80]',
            'nombre'   => 'required|max_length[80]',
            'dni'      => 'required|max_length[15]',
            'email'    => 'permit_empty|valid_email',
        ];
    }

    /**
     * is_unique no sirve acá: su 2do/3er parámetro son para "ignorar esta fila"
     * (edición), no para acotar el WHERE a la cuenta. Se valida a mano, igual
     * que TiposOrdenServicio::guardar().
     */
    private function _dniDuplicado(int $id_cuenta, string $dni, ?int $idActual = null): bool
    {
        $q = $this->model->where('id_cuenta', $id_cuenta)->where('dni', $dni);
        if ($idActual) {
            $q->where('id_personal !=', $idActual);
        }
        return $q->countAllResults() > 0;
    }

    /**
     * Usuarios de la cuenta que todavía no están vinculados a otra persona
     * (o que están vinculados a la persona que se está editando).
     */
    private function _usuariosDisponibles(int $id_cuenta, ?int $idUsuarioActual): array
    {
        $usuarios = $this->cuentaUsuarioModel->getUsuariosDeCuenta($id_cuenta);
        // findColumn() devuelve los valores tal como vienen del driver (strings),
        // así que hay que castear antes de comparar con in_array(..., true).
        $vinculados = array_map('intval', $this->model->where('id_cuenta', $id_cuenta)
            ->where('id_usuario IS NOT NULL')
            ->findColumn('id_usuario') ?? []);

        return array_values(array_filter($usuarios, function ($u) use ($vinculados, $idUsuarioActual) {
            $id = (int) $u['id_usuario'];
            return $id === $idUsuarioActual || !in_array($id, $vinculados, true);
        }));
    }

    /**
     * Valida que el id_usuario elegido esté entre los disponibles para esta
     * cuenta (sin vincular a otra persona), permitiendo mantener el que ya
     * tenía vinculado esta misma persona ($idUsuarioActual).
     */
    private function _idUsuarioValido(int $id_cuenta, $idUsuarioPost, ?int $idUsuarioActual): ?int
    {
        $idUsuario = (int) $idUsuarioPost;
        if (!$idUsuario) return null;

        $disponibles = array_map('intval', array_column($this->_usuariosDisponibles($id_cuenta, $idUsuarioActual), 'id_usuario'));
        return in_array($idUsuario, $disponibles, true) ? $idUsuario : null;
    }

    private function _getPersonal(int $id): ?array
    {
        $persona = $this->model->find($id);
        if (!$persona || (int) $persona['id_cuenta'] !== (int) session('id_cuenta')) return null;
        return $persona;
    }

    private function _perfilesDePersona(int $id_personal): array
    {
        $filas = db_connect()->table('personal_perfiles')
            ->select('id_perfil')
            ->where('id_personal', $id_personal)
            ->get()->getResultArray();
        return array_map('intval', array_column($filas, 'id_perfil'));
    }

    /**
     * Sincroniza personal_perfiles con lo tildado en el form: borra y vuelve
     * a insertar, filtrando contra los perfiles activos de la propia cuenta
     * (evita que un POST armado a mano asigne un id_perfil de otra cuenta).
     */
    private function _guardarPerfiles(int $id_personal, int $id_cuenta): void
    {
        $enviados  = array_map('intval', (array) $this->request->getPost('perfiles'));
        $validos   = array_map('intval', array_column($this->perfilModel->getListado($id_cuenta, true), 'id_perfil'));
        $aGuardar  = array_values(array_intersect($enviados, $validos));

        $db = db_connect();
        $db->table('personal_perfiles')->where('id_personal', $id_personal)->delete();

        foreach ($aGuardar as $idPerfil) {
            $db->table('personal_perfiles')->insert(['id_personal' => $id_personal, 'id_perfil' => $idPerfil]);
        }
    }

    /**
     * Sube la foto de perfil si se mandó una (campo opcional). Si no se mandó
     * ninguna, devuelve la foto actual sin cambios. Si el move() falla (ver
     * nota de Contratos.php sobre move_uploaded_file en este hosting), cae a
     * copy()+unlink() como respaldo antes de reportar error.
     */
    private function _procesarFoto(?string $fotoActual): array
    {
        $archivo = $this->request->getFile('foto');
        if (!$archivo || $archivo->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'nombre' => $fotoActual];
        }
        if (!$archivo->isValid()) {
            return ['ok' => false, 'error' => 'La foto no se pudo subir. Probá de nuevo.'];
        }

        $mime = $archivo->getMimeType();
        $ext  = strtolower($archivo->getClientExtension());
        if (!in_array($mime, self::MIMES_ALLOWED, true) || !in_array($ext, self::EXT_ALLOWED, true)) {
            return ['ok' => false, 'error' => 'La foto tiene que ser JPG o PNG.'];
        }
        if ($archivo->getSize() > self::MAX_FOTO_MB * 1024 * 1024) {
            return ['ok' => false, 'error' => 'La foto supera el límite de ' . self::MAX_FOTO_MB . ' MB.'];
        }

        if (!is_dir(self::UPLOAD_PATH) && !mkdir(self::UPLOAD_PATH, 0755, true) && !is_dir(self::UPLOAD_PATH)) {
            log_message('error', '[Personal] No se pudo crear la carpeta de uploads: ' . self::UPLOAD_PATH);
            return ['ok' => false, 'error' => 'No se pudo guardar la foto (carpeta de destino). Avisale al soporte técnico.'];
        }

        $nombreArchivo = 'persona_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destino       = rtrim(self::UPLOAD_PATH, '/') . '/' . $nombreArchivo;
        $movido        = false;

        try {
            $archivo->move(self::UPLOAD_PATH, $nombreArchivo);
            $movido = true;
        } catch (\Throwable $e) {
            log_message('error', '[Personal] move() falló: ' . $e->getMessage());
        }

        if (!$movido) {
            $origen = $archivo->getTempName();
            if (is_uploaded_file($origen) && @copy($origen, $destino)) {
                @unlink($origen);
                $movido = true;
            } else {
                log_message('error', sprintf(
                    '[Personal] copy() de respaldo también falló. origen=%s existe=%d es_subido=%d destino=%s carpeta_escribible=%d',
                    $origen,
                    file_exists($origen) ? 1 : 0,
                    is_uploaded_file($origen) ? 1 : 0,
                    $destino,
                    is_writable(self::UPLOAD_PATH) ? 1 : 0
                ));
            }
        }

        if (!$movido) {
            return ['ok' => false, 'error' => 'No se pudo guardar la foto. Avisale al soporte técnico.'];
        }

        if ($fotoActual) {
            $rutaVieja = rtrim(self::UPLOAD_PATH, '/') . '/' . $fotoActual;
            if (file_exists($rutaVieja)) unlink($rutaVieja);
        }

        return ['ok' => true, 'nombre' => $nombreArchivo];
    }
}
