<?php

namespace App\Commands;

use App\Models\UsuarioModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SuperadminCreate extends BaseCommand
{
    protected $group       = 'Acces';
    protected $name        = 'superadmin:create';
    protected $description = 'Crea un usuario superadmin (acceso al panel de creación de cuentas)';

    public function run(array $params) // phpcs:ignore
    {
        $usuarioModel = new UsuarioModel();

        $nombre   = CLI::prompt('Nombre');
        $apellido = CLI::prompt('Apellido');
        $email    = CLI::prompt('Email', null, 'required|valid_email');
        $password = CLI::prompt('Password', null, 'required|min_length[6]');

        if ($usuarioModel->findByEmail($email)) {
            CLI::error("Ya existe un usuario con el email {$email}.");
            return;
        }

        $username = explode('@', $email)[0] . '_' . uniqid();

        $usuarioModel->save([
            'nombre'        => $nombre,
            'apellido'      => $apellido,
            'email'         => $email,
            'username'      => $username,
            'password'      => password_hash($password, PASSWORD_DEFAULT),
            'es_superadmin' => 1,
        ]);

        CLI::write("Superadmin creado correctamente ({$email}).", 'green');
    }
}
