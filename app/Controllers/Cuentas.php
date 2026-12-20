<?php

namespace App\Controllers;

use App\Models\CuentaModel;
use App\Models\CuentaUsuarioModel;
use App\Models\InvitacionModel;
use App\Services\EmailService;

class Cuentas extends BaseController
{
    protected $cuentaModel;
    protected $cuModel;
    protected $invModel;

    public function __construct()
    {
        $this->cuentaModel = new CuentaModel();
        $this->cuModel     = new CuentaUsuarioModel();
        $this->invModel    = new InvitacionModel();
    }

    // Atajo: redirige a la gestión de usuarios de la (única) cuenta.
    public function index()
    {
        $id_cuenta = session('id_cuenta');
        if (!$id_cuenta) {
            return redirect()->to('/')->with('error', 'No tenés una cuenta activa.');
        }
        return redirect()->to('/cuentas/usuarios/' . $id_cuenta);
    }

    public function usuarios($id_cuenta)
    {
        $id_usuario = session('id_usuario');

        if (!$this->cuModel->esMiembro($id_usuario, $id_cuenta)) {
            return redirect()->to('/cuentas')->with('error', 'Sin acceso.');
        }

        $cuenta = $this->cuentaModel->find($id_cuenta);
        $rol    = $this->cuModel->getRolEnCuenta($id_usuario, $id_cuenta);

        if ($rol === 'conductor') {
            return redirect()->to('/circuitos')->with('error', 'No tenés permisos para acceder a esa sección.');
        }

        return view('cuentas/usuarios', [
            'titulo'      => 'Usuarios — ' . $cuenta['nombre_cuenta'],
            'cuenta'      => $cuenta,
            'usuarios'    => $this->cuModel->getUsuariosDeCuenta($id_cuenta),
            'invitaciones'=> $this->invModel->getPendientesDeCuenta($id_cuenta),
            'es_admin'    => $rol === 'administrador',
            'mi_id'       => $id_usuario,
        ]);
    }

    public function invitar($id_cuenta)
    {
        $id_usuario = session('id_usuario');
        $rol_actual = $this->cuModel->getRolEnCuenta($id_usuario, $id_cuenta);

        if ($rol_actual !== 'administrador') {
            return redirect()->to('/cuentas/usuarios/' . $id_cuenta)->with('error', 'Solo los administradores pueden enviar invitaciones.');
        }

        $rules = [
            'nombre'   => 'required|min_length[2]',
            'apellido' => 'required|min_length[2]',
            'email'    => 'required|valid_email',
            'rol'      => 'required|in_list[administrador,colaborador,conductor,encargado_taller]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->to('/cuentas/usuarios/' . $id_cuenta)->with('error', $this->validator->listErrors());
        }

        $token = bin2hex(random_bytes(32));

        $this->invModel->save([
            'id_cuenta' => $id_cuenta,
            'nombre'    => $this->request->getPost('nombre'),
            'apellido'  => $this->request->getPost('apellido'),
            'email'     => $this->request->getPost('email'),
            'rol'       => $this->request->getPost('rol'),
            'token'     => $token,
            'estado'    => 'pendiente',
        ]);

        $link        = base_url('auth/invitacion/' . $token);
        $nombre_inv  = $this->request->getPost('nombre');
        $email_inv   = $this->request->getPost('email');
        $nombre_cuenta = session('nombre_cuenta');
        $remitente     = session('nombre') . ' ' . session('apellido');

        $html = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;background:#f4f6f9;margin:0;padding:20px">
<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08)">
    <div style="background:#1a3a5c;padding:28px 32px;text-align:center">
        <h2 style="color:#fff;margin:0;font-size:1.4rem">Logística · Gestión de Vehículos</h2>
    </div>
    <div style="padding:32px">
        <p style="font-size:1rem;color:#333">Hola <strong>' . esc($nombre_inv) . '</strong>,</p>
        <p style="color:#555"><strong>' . esc($remitente) . '</strong> te invitó a unirte a la cuenta <strong>' . esc($nombre_cuenta) . '</strong> en Logística.</p>
        <div style="text-align:center;margin:32px 0">
            <a href="' . $link . '" style="background:#1a3a5c;color:#fff;padding:14px 32px;border-radius:6px;text-decoration:none;font-weight:bold;font-size:1rem">Aceptar invitación</a>
        </div>
        <p style="color:#888;font-size:0.85rem">Si el botón no funciona, copiá este enlace:<br>
        <a href="' . $link . '" style="color:#1a3a5c">' . $link . '</a></p>
        <p style="color:#aaa;font-size:0.78rem;margin-top:24px">Este enlace es válido por 7 días.</p>
    </div>
</div></body></html>';

        $emailEnviado = EmailService::send($email_inv, 'Invitación para unirte a ' . $nombre_cuenta . ' en Logística', $html);

        if ($emailEnviado) {
            return redirect()->to('/cuentas/usuarios/' . $id_cuenta)
                ->with('success', 'Invitación enviada por email a ' . $email_inv . '.');
        }

        return redirect()->to('/cuentas/usuarios/' . $id_cuenta)
            ->with('warning', 'Invitación creada pero no se pudo enviar el email. Enviá este enlace manualmente: ' . $link);
    }

    public function cambiarRol($id)
    {
        $id_usuario = session('id_usuario');

        // El registro cu tiene id_cuenta implícito — necesitamos validar
        $cu = (new CuentaUsuarioModel())->find($id);
        if (!$cu) {
            return redirect()->to('/cuentas')->with('error', 'Registro no encontrado.');
        }

        $rol_actual = $this->cuModel->getRolEnCuenta($id_usuario, $cu['id_cuenta']);
        if ($rol_actual !== 'administrador') {
            return redirect()->to('/cuentas/usuarios/' . $cu['id_cuenta'])->with('error', 'Sin permisos.');
        }

        // No se puede cambiar el propio rol
        if ($cu['id_usuario'] == $id_usuario) {
            return redirect()->to('/cuentas/usuarios/' . $cu['id_cuenta'])->with('error', 'No podés cambiar tu propio rol.');
        }

        $nuevo_rol = $this->request->getPost('rol');
        if (!in_array($nuevo_rol, ['administrador', 'colaborador', 'conductor', 'encargado_taller'])) {
            return redirect()->to('/cuentas/usuarios/' . $cu['id_cuenta'])->with('error', 'Rol inválido.');
        }

        $this->cuModel->update($id, ['rol' => $nuevo_rol]);

        return redirect()->to('/cuentas/usuarios/' . $cu['id_cuenta'])->with('success', 'Rol actualizado.');
    }

    public function quitarUsuario($id)
    {
        $id_usuario = session('id_usuario');
        $cu         = (new CuentaUsuarioModel())->find($id);

        if (!$cu) {
            return redirect()->to('/cuentas')->with('error', 'Registro no encontrado.');
        }

        $rol_actual = $this->cuModel->getRolEnCuenta($id_usuario, $cu['id_cuenta']);
        if ($rol_actual !== 'administrador') {
            return redirect()->to('/cuentas/usuarios/' . $cu['id_cuenta'])->with('error', 'Sin permisos.');
        }

        if ($cu['id_usuario'] == $id_usuario) {
            return redirect()->to('/cuentas/usuarios/' . $cu['id_cuenta'])->with('error', 'No podés quitarte a ti mismo.');
        }

        $this->cuModel->delete($id);
        return redirect()->to('/cuentas/usuarios/' . $cu['id_cuenta'])->with('success', 'Usuario removido de la cuenta.');
    }

    public function reenviarInvitacion($id)
    {
        $id_usuario = session('id_usuario');
        $inv        = $this->invModel->find($id);

        if (!$inv) {
            return redirect()->to('/cuentas')->with('error', 'Invitación no encontrada.');
        }

        $rol_actual = $this->cuModel->getRolEnCuenta($id_usuario, $inv['id_cuenta']);
        if ($rol_actual !== 'administrador') {
            return redirect()->to('/cuentas/usuarios/' . $inv['id_cuenta'])->with('error', 'Sin permisos.');
        }

        $link          = base_url('auth/invitacion/' . $inv['token']);
        $nombre_cuenta = session('nombre_cuenta');

        $html = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;background:#f4f6f9;margin:0;padding:20px">
<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08)">
    <div style="background:#1a3a5c;padding:28px 32px;text-align:center">
        <h2 style="color:#fff;margin:0;font-size:1.4rem">Logística · Gestión de Vehículos</h2>
    </div>
    <div style="padding:32px">
        <p style="font-size:1rem;color:#333">Hola <strong>' . esc($inv['nombre']) . '</strong>,</p>
        <p style="color:#555">Te enviamos nuevamente el enlace para unirte a la cuenta <strong>' . esc($nombre_cuenta) . '</strong> en Logística.</p>
        <div style="text-align:center;margin:32px 0">
            <a href="' . $link . '" style="background:#1a3a5c;color:#fff;padding:14px 32px;border-radius:6px;text-decoration:none;font-weight:bold;font-size:1rem">Aceptar invitación</a>
        </div>
        <p style="color:#888;font-size:0.85rem">Si el botón no funciona, copiá este enlace:<br>
        <a href="' . $link . '" style="color:#1a3a5c">' . $link . '</a></p>
    </div>
</div></body></html>';

        $emailEnviado = EmailService::send($inv['email'], 'Invitación para unirte a ' . $nombre_cuenta . ' en Logística', $html);

        if ($emailEnviado) {
            return redirect()->to('/cuentas/usuarios/' . $inv['id_cuenta'])
                ->with('success', 'Email reenviado a ' . $inv['email'] . '.');
        }

        return redirect()->to('/cuentas/usuarios/' . $inv['id_cuenta'])
            ->with('warning', 'No se pudo enviar el email. Revisá los logs. Enlace manual: ' . $link);
    }

    public function cancelarInvitacion($id)
    {
        $id_usuario = session('id_usuario');
        $inv        = $this->invModel->find($id);

        if (!$inv) {
            return redirect()->to('/cuentas')->with('error', 'Invitación no encontrada.');
        }

        $rol_actual = $this->cuModel->getRolEnCuenta($id_usuario, $inv['id_cuenta']);
        if ($rol_actual !== 'administrador') {
            return redirect()->to('/cuentas/usuarios/' . $inv['id_cuenta'])->with('error', 'Sin permisos.');
        }

        $this->invModel->delete($id);
        return redirect()->to('/cuentas/usuarios/' . $inv['id_cuenta'])->with('success', 'Invitación cancelada.');
    }
}
