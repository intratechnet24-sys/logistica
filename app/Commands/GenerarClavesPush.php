<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Comando de uso único: genera el par de claves VAPID para Web Push y las
 * imprime listas para pegar en .env. No hace falta volver a correrlo salvo
 * que se quieran rotar las claves (eso invalida todas las suscripciones activas).
 */
class GenerarClavesPush extends BaseCommand
{
    protected $group       = 'Acces';
    protected $name        = 'push:generar-claves';
    protected $description = 'Genera el par de claves VAPID para notificaciones push y las imprime para pegar en .env';

    public function run(array $params) // phpcs:ignore
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($key === false) {
            CLI::error('No se pudo generar el par de claves EC (¿ext-openssl habilitado?).');
            return;
        }

        openssl_pkey_export($key, $privatePem);
        $details = openssl_pkey_get_details($key);

        $x = str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
        $publicRaw = "\x04" . $x . $y;

        $publicB64  = rtrim(strtr(base64_encode($publicRaw), '+/', '-_'), '=');
        // La clave privada se guarda en base64 plano (sin comillas ni \n escapados):
        // el parser de .env de CodeIgniter no maneja bien los backslashes sueltos
        // dentro de valores con comillas, así que este formato es más robusto.
        $privateB64 = base64_encode($privatePem);

        CLI::write('Pegá estas 3 líneas en tu .env (no las subas a git):', 'yellow');
        CLI::newLine();
        CLI::write('webpush.vapidPublicKey  = ' . $publicB64, 'green');
        CLI::write('webpush.vapidPrivateKey = ' . $privateB64, 'green');
        CLI::write('webpush.vapidSubject    = mailto:hola@acces.com.ar', 'green');
    }
}
