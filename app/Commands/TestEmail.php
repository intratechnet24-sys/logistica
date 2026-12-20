<?php

namespace App\Commands;

use App\Services\EmailService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class TestEmail extends BaseCommand
{
    protected $group       = 'Acces';
    protected $name        = 'test:email';
    protected $description = 'Envía un email de prueba via EmailService para verificar que el hosting puede conectar al SMTP';
    protected $usage        = 'test:email <email_destino>';

    public function run(array $params) // phpcs:ignore
    {
        $to = $params[0] ?? CLI::getOption('to');

        if (empty($to)) {
            CLI::error('Uso: php spark test:email <email_destino>');
            return;
        }

        CLI::write('Probando conexión SMTP...', 'yellow');
        CLI::write('Host:     ' . env('email.SMTPHost', '(no definido)'));
        CLI::write('Usuario:  ' . env('email.SMTPUser', '(no definido)'));
        CLI::write('Puerto:   ' . env('email.SMTPPort', '(no definido)'));
        CLI::write('Destino:  ' . $to);
        CLI::newLine();

        $ok = EmailService::send(
            $to,
            'Prueba de envío — Acces',
            '<p>Este es un email de prueba para verificar que este servidor puede enviar correos vía SMTP.</p>'
            . '<p>Hora del servidor: ' . date('Y-m-d H:i:s') . '</p>'
        );

        if ($ok) {
            CLI::write('✓ Enviado correctamente.', 'green');
        } else {
            CLI::error('✗ Falló el envío. Revisá writable/logs/log-' . date('Y-m-d') . '.log para el detalle del error SMTP (timeout = puerto bloqueado, auth error = credenciales).');
        }
    }
}
