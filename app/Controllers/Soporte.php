<?php

namespace App\Controllers;

use App\Services\EmailService;

class Soporte extends BaseController
{
    public function enviar()
    {
        $rules = [
            'asunto'  => 'required|min_length[3]|max_length[150]',
            'mensaje' => 'required|min_length[10]|max_length[3000]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->with('error', $this->validator->listErrors())->withInput();
        }

        $asunto  = trim($this->request->getPost('asunto'));
        $mensaje = trim($this->request->getPost('mensaje'));

        $nombreUsuario = trim(session('nombre') . ' ' . session('apellido'));
        $emailUsuario  = session('email');
        $cuenta        = session('nombre_cuenta') ?? '—';

        $html = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;background:#f4f6f9;margin:0;padding:20px">
<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08)">
    <div style="background:#1a3a5c;padding:24px 32px">
        <h2 style="color:#fff;margin:0;font-size:1.2rem">Nueva consulta de soporte técnico</h2>
    </div>
    <div style="padding:28px 32px">
        <table style="width:100%;border-collapse:collapse;margin-bottom:20px">
            <tr><td style="padding:4px 0;color:#666;font-size:0.85rem;width:110px">Usuario:</td><td style="padding:4px 0;font-weight:bold">' . esc($nombreUsuario) . '</td></tr>
            <tr><td style="padding:4px 0;color:#666;font-size:0.85rem">Email:</td><td style="padding:4px 0">' . esc($emailUsuario) . '</td></tr>
            <tr><td style="padding:4px 0;color:#666;font-size:0.85rem">Cuenta:</td><td style="padding:4px 0">' . esc($cuenta) . '</td></tr>
            <tr><td style="padding:4px 0;color:#666;font-size:0.85rem">Asunto:</td><td style="padding:4px 0">' . esc($asunto) . '</td></tr>
        </table>
        <div style="border-top:1px solid #eee;padding-top:16px;color:#333;white-space:pre-wrap;line-height:1.5">' . esc($mensaje) . '</div>
    </div>
</div></body></html>';

        $enviado = EmailService::send(
            env('soporte.email', 'soporte@acces.com.ar'),
            '[Soporte] ' . $asunto,
            $html,
            $emailUsuario ?: null
        );

        if ($enviado) {
            return redirect()->back()->with('success', 'Tu consulta fue enviada a soporte. Te responderemos a la brevedad.');
        }

        return redirect()->back()->with('error', 'No se pudo enviar la consulta. Intentá de nuevo o escribinos directamente a soporte@acces.com.ar.');
    }
}
