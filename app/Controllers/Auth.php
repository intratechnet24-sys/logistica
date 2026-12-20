<?php

namespace App\Controllers;

use App\Models\UsuarioModel;
use App\Models\CuentaUsuarioModel;
use App\Models\InvitacionModel;
use App\Models\PasswordResetModel;
use App\Models\Stock\AlmacenEncargadoModel;
use App\Models\Stock\ComprasRolModel;
use App\Services\EmailService;

class Auth extends BaseController
{
    protected $usuarioModel;
    protected $cuModel;
    protected $invModel;

    public function __construct()
    {
        $this->usuarioModel = new UsuarioModel();
        $this->cuModel      = new CuentaUsuarioModel();
        $this->invModel     = new InvitacionModel();
    }

    public function login()
    {
        if (session()->get('autenticado')) {
            return redirect()->to('/');
        }
        // Registrar visita para métricas de conversión
        try {
            db_connect()->table('visitas_login')->insert([
                'ip'         => $this->request->getIPAddress(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) { /* tabla puede no existir aún en dev */ }

        return view('auth/login', ['titulo' => 'Iniciar Sesión']);
    }

    public function procesarLogin()
    {
        $email    = trim($this->request->getPost('email'));
        $password = $this->request->getPost('password');

        if (empty($email) || empty($password)) {
            return view('auth/login', [
                'titulo' => 'Iniciar Sesión',
                'error'  => 'Completá email y contraseña.',
            ]);
        }

        $usuario = $this->usuarioModel->findByEmail($email);

        if (!$usuario || !password_verify($password, $usuario['password'])) {
            return view('auth/login', [
                'titulo' => 'Iniciar Sesión',
                'error'  => 'Email o contraseña incorrectos.',
            ]);
        }

        if (!empty($usuario['es_superadmin'])) {
            $this->_iniciarSesion($usuario, null);
            session()->set('es_superadmin', true);
            return redirect()->to('/superadmin')->with('success', '¡Bienvenido, ' . $usuario['nombre'] . '!');
        }

        $cuentaActiva = $this->_cuentaDelUsuario((int)$usuario['id_usuario']);

        if ($cuentaActiva && !$cuentaActiva['activa']) {
            return view('auth/login', [
                'titulo' => 'Iniciar Sesión',
                'error'  => 'Esta cuenta fue desactivada. Contactá al administrador.',
            ]);
        }

        $this->_iniciarSesion($usuario, $cuentaActiva);

        return redirect()->to('/')->with('success', '¡Bienvenido, ' . $usuario['nombre'] . '!');
    }

    public function invitacion($token)
    {
        $inv = $this->invModel->findByToken($token);

        if (!$inv) {
            return view('auth/login', [
                'titulo' => 'Iniciar Sesión',
                'error'  => 'La invitación no existe, ya fue utilizada o expiró.',
            ]);
        }

        return view('auth/invitacion', [
            'titulo'     => 'Aceptar Invitación',
            'invitacion' => $inv,
        ]);
    }

    public function completarRegistro()
    {
        $token = $this->request->getPost('token');
        $inv   = $this->invModel->findByToken($token);

        if (!$inv) {
            return redirect()->to('/auth/login')->with('error', 'Invitación inválida o expirada.');
        }

        $rules = [
            'password'  => 'required|min_length[6]',
            'password2' => 'required|matches[password]',
        ];

        if (!$this->validate($rules)) {
            return view('auth/invitacion', [
                'titulo'     => 'Aceptar Invitación',
                'invitacion' => $inv,
                'validation' => $this->validator,
            ]);
        }

        $existente = $this->usuarioModel->findByEmail($inv['email']);

        if ($existente) {
            $id_usuario = $existente['id_usuario'];
        } else {
            $username = explode('@', $inv['email'])[0] . '_' . uniqid();
            $this->usuarioModel->save([
                'nombre'   => $inv['nombre'],
                'apellido' => $inv['apellido'],
                'email'    => $inv['email'],
                'username' => $username,
                'password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            ]);
            $id_usuario = $this->usuarioModel->getInsertID();
        }

        if (!$this->cuModel->esMiembro($id_usuario, $inv['id_cuenta'])) {
            $this->cuModel->save([
                'id_cuenta'  => $inv['id_cuenta'],
                'id_usuario' => $id_usuario,
                'rol'        => $inv['rol'],
            ]);
        }

        $this->invModel->update($inv['id_invitacion'], ['estado' => 'aceptada']);

        $usuario      = $this->usuarioModel->find($id_usuario);
        $cuentaActiva = $this->_cuentaDelUsuario((int)$id_usuario);

        if ($cuentaActiva && !$cuentaActiva['activa']) {
            return redirect()->to('/auth/login')->with('error', 'Esta cuenta fue desactivada. Contactá al administrador.');
        }

        $this->_iniciarSesion($usuario, $cuentaActiva);

        return redirect()->to('/')->with('success', '¡Bienvenido a ' . $inv['nombre_cuenta'] . '!');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/auth/login')->with('success', 'Sesión cerrada correctamente.');
    }

    // -------------------------------------------------------
    // Recuperar contraseña
    // -------------------------------------------------------

    public function olvidePassword()
    {
        if (session()->get('autenticado')) {
            return redirect()->to('/');
        }
        return view('auth/olvide_password', ['titulo' => 'Recuperar Contraseña']);
    }

    public function enviarReset()
    {
        $email = trim((string) $this->request->getPost('email'));
        if (empty($email)) {
            return view('auth/olvide_password', ['titulo' => 'Recuperar Contraseña', 'error' => 'Ingresá tu email.']);
        }

        // No se revela si el email existe o no (evita enumeración de usuarios):
        // el mensaje es el mismo en los dos casos, solo cambia si se manda el mail.
        $usuario = $this->usuarioModel->findByEmail($email);

        if ($usuario) {
            $resetModel = new PasswordResetModel();
            $resetModel->invalidarPendientesDeUsuario((int) $usuario['id_usuario']);

            $token = bin2hex(random_bytes(32));
            $resetModel->save([
                'id_usuario' => $usuario['id_usuario'],
                'token'      => $token,
                'estado'     => 'pendiente',
            ]);

            $link = base_url('auth/resetear-password/' . $token);
            $html = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;background:#f4f6f9;margin:0;padding:20px">
<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08)">
    <div style="background:#1a3a5c;padding:28px 32px;text-align:center">
        <h2 style="color:#fff;margin:0;font-size:1.4rem">Logística · Gestión de Vehículos</h2>
    </div>
    <div style="padding:32px">
        <p style="font-size:1rem;color:#333">Hola <strong>' . esc($usuario['nombre']) . '</strong>,</p>
        <p style="color:#555">Pediste restablecer tu contraseña. Hacé clic en el botón para elegir una nueva:</p>
        <div style="text-align:center;margin:32px 0">
            <a href="' . $link . '" style="background:#1a3a5c;color:#fff;padding:14px 32px;border-radius:6px;text-decoration:none;font-weight:bold;font-size:1rem">Restablecer contraseña</a>
        </div>
        <p style="color:#888;font-size:0.85rem">Si el botón no funciona, copiá este enlace:<br>
        <a href="' . $link . '" style="color:#1a3a5c">' . $link . '</a></p>
        <p style="color:#aaa;font-size:0.78rem;margin-top:24px">Este enlace es válido por 1 hora. Si no pediste este cambio, ignorá este email — tu contraseña actual sigue funcionando.</p>
    </div>
</div></body></html>';

            EmailService::send($usuario['email'], 'Restablecer tu contraseña — Logística', $html);
        }

        return view('auth/olvide_password', [
            'titulo'  => 'Recuperar Contraseña',
            'enviado' => true,
        ]);
    }

    public function resetearPassword($token)
    {
        $reset = (new PasswordResetModel())->findByToken($token);
        if (!$reset) {
            return view('auth/login', [
                'titulo' => 'Iniciar Sesión',
                'error'  => 'El enlace para restablecer la contraseña no existe, ya fue usado o expiró.',
            ]);
        }

        return view('auth/resetear_password', ['titulo' => 'Restablecer Contraseña', 'token' => $token]);
    }

    public function guardarPassword()
    {
        $token      = (string) $this->request->getPost('token');
        $resetModel = new PasswordResetModel();
        $reset      = $resetModel->findByToken($token);

        if (!$reset) {
            return redirect()->to('/auth/login')->with('error', 'El enlace para restablecer la contraseña no existe, ya fue usado o expiró.');
        }

        $rules = [
            'password'  => 'required|min_length[6]',
            'password2' => 'required|matches[password]',
        ];

        if (!$this->validate($rules)) {
            return view('auth/resetear_password', [
                'titulo'     => 'Restablecer Contraseña',
                'token'      => $token,
                'validation' => $this->validator,
            ]);
        }

        $this->usuarioModel->update($reset['id_usuario'], [
            'password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);
        $resetModel->update($reset['id_reset'], ['estado' => 'usado']);

        return redirect()->to('/auth/login')->with('success', 'Contraseña actualizada. Ya podés iniciar sesión.');
    }

    public function googleRedirect()
    {
        if (session()->get('autenticado')) {
            return redirect()->to('/');
        }

        $state = bin2hex(random_bytes(16));
        session()->set('google_oauth_state', $state);

        $params = http_build_query([
            'client_id'     => env('google.clientId'),
            'redirect_uri'  => env('google.redirectUri'),
            'response_type' => 'code',
            'scope'         => 'email profile',
            'state'         => $state,
        ]);

        return redirect()->to('https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    }

    public function googleCallback()
    {
        $code  = $this->request->getGet('code');
        $state = $this->request->getGet('state');

        if (!$code || $state !== session()->get('google_oauth_state')) {
            return redirect()->to('/auth/login')->with('error', 'Autenticación cancelada o inválida.');
        }

        $tokenData = $this->_httpPost('https://oauth2.googleapis.com/token', [
            'code'          => $code,
            'client_id'     => env('google.clientId'),
            'client_secret' => env('google.clientSecret'),
            'redirect_uri'  => env('google.redirectUri'),
            'grant_type'    => 'authorization_code',
        ]);

        if (empty($tokenData['access_token'])) {
            return redirect()->to('/auth/login')->with('error', 'Error al conectar con Google. Intentá de nuevo.');
        }

        $userInfo = $this->_httpGet('https://www.googleapis.com/oauth2/v2/userinfo', $tokenData['access_token']);

        if (empty($userInfo['id'])) {
            return redirect()->to('/auth/login')->with('error', 'No se pudo obtener la información de tu cuenta de Google.');
        }

        $googleId = $userInfo['id'];
        $email    = $userInfo['email'] ?? '';

        $usuario = $this->usuarioModel->findByGoogleId($googleId);

        if (!$usuario) {
            $usuario = $this->usuarioModel->findByEmail($email);

            if (!$usuario) {
                return redirect()->to('/auth/login')
                    ->with('error', 'No existe una cuenta asociada a ese email. Contactá al administrador.');
            }

            // Vincular google_id a la cuenta existente
            $this->usuarioModel->update($usuario['id_usuario'], ['google_id' => $googleId]);
            $usuario = $this->usuarioModel->find($usuario['id_usuario']);
        }

        if (!empty($usuario['es_superadmin'])) {
            $this->_iniciarSesion($usuario, null);
            session()->set('es_superadmin', true);
            return redirect()->to('/superadmin')->with('success', '¡Bienvenido, ' . $usuario['nombre'] . '!');
        }

        $cuentaActiva = $this->_cuentaDelUsuario((int)$usuario['id_usuario']);

        if (!$cuentaActiva) {
            return redirect()->to('/auth/login')
                ->with('error', 'No existe una cuenta asociada a ese email. Contactá al administrador.');
        }

        if (!$cuentaActiva['activa']) {
            return redirect()->to('/auth/login')->with('error', 'Esta cuenta fue desactivada. Contactá al administrador.');
        }

        $this->_iniciarSesion($usuario, $cuentaActiva);

        return redirect()->to('/')->with('success', '¡Bienvenido, ' . $usuario['nombre'] . '!');
    }

    private function _httpPost(string $url, array $data): array
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true) ?? [];
    }

    private function _httpGet(string $url, string $accessToken): array
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true) ?? [];
    }

    private function _cuentaDelUsuario(int $id_usuario): ?array
    {
        return $this->cuModel->getCuentaDeUsuario($id_usuario);
    }

    private function _iniciarSesion(array $usuario, ?array $cuentaActiva)
    {
        // Registrar último acceso
        $this->usuarioModel->update($usuario['id_usuario'], [
            'ultimo_acceso' => date('Y-m-d H:i:s'),
        ]);

        $rolActivo = $cuentaActiva['rol'] ?? null;

        $esEncargadoAlmacen = false;
        $esRolCompras       = false;
        if ($rolActivo && $rolActivo !== 'administrador' && !empty($cuentaActiva['id_cuenta'])) {
            $esEncargadoAlmacen = (new AlmacenEncargadoModel())
                ->esEncargadoDeAlgunAlmacen((int) $usuario['id_usuario'], (int) $cuentaActiva['id_cuenta']);
            $esRolCompras = (new ComprasRolModel())
                ->tieneAlgunRol((int) $usuario['id_usuario'], (int) $cuentaActiva['id_cuenta']);
        }

        session()->set([
            'autenticado'   => true,
            'is_conductor'  => $rolActivo === 'conductor',
            'id_usuario'    => $usuario['id_usuario'],
            'nombre'        => $usuario['nombre'],
            'apellido'      => $usuario['apellido'],
            'email'         => $usuario['email'],
            'foto'          => $usuario['foto'],
            'id_cuenta'     => $cuentaActiva['id_cuenta']     ?? null,
            'nombre_cuenta' => $cuentaActiva['nombre_cuenta'] ?? 'Sin cuenta',
            'rol_activo'    => $rolActivo,
            'es_encargado_almacen'   => $esEncargadoAlmacen,
            'es_rol_compras'         => $esRolCompras,
            'modulos_deshabilitados' => json_decode($cuentaActiva['modulos_deshabilitados'] ?? '[]', true) ?? [],
            'widgets_deshabilitados' => json_decode($cuentaActiva['widgets_deshabilitados'] ?? '[]', true) ?? [],
        ]);
    }
}
