<?php

namespace App\Controllers;

use App\Models\UsuarioModel;
use App\Models\CuentaModel;
use App\Models\CuentaUsuarioModel;
use Config\Modulos;
use Config\DashboardWidgets;

class Superadmin extends BaseController
{
    protected $usuarioModel;
    protected $cuentaModel;
    protected $cuModel;

    public function __construct()
    {
        $this->usuarioModel = new UsuarioModel();
        $this->cuentaModel  = new CuentaModel();
        $this->cuModel      = new CuentaUsuarioModel();
    }

    public function index()
    {
        $cuentas = $this->cuentaModel->orderBy('created_at', 'DESC')->findAll();

        foreach ($cuentas as &$cuenta) {
            $miembros = $this->cuModel->getUsuariosDeCuenta($cuenta['id_cuenta']);
            $admin    = null;
            foreach ($miembros as $m) {
                if ($m['rol'] === 'administrador') {
                    $admin = $m;
                    break;
                }
            }
            $cuenta['admin']          = $admin;
            $cuenta['total_usuarios'] = count($miembros);
        }
        unset($cuenta);

        return view('superadmin/index', [
            'titulo'  => 'Panel Superadmin',
            'cuentas' => $cuentas,
        ]);
    }

    public function nuevaCuenta()
    {
        return view('superadmin/nueva_cuenta', [
            'titulo'                    => 'Nueva cuenta',
            'modulos'                   => Modulos::$items,
            'modulosDeshabilitados'     => [],
            'widgets'                   => DashboardWidgets::$items,
            'widgetsDeshabilitados'     => [],
        ]);
    }

    public function crearCuenta()
    {
        $rules = [
            'nombre_cuenta' => 'required|min_length[2]|max_length[200]',
            'nombre'        => 'required|min_length[2]|max_length[100]',
            'apellido'      => 'required|min_length[2]|max_length[100]',
            'email'         => 'required|valid_email|is_unique[usuarios.email]',
            'password'      => 'required|min_length[6]',
            'password2'     => 'required|matches[password]',
        ];

        if (!$this->validate($rules)) {
            return view('superadmin/nueva_cuenta', [
                'titulo'                => 'Nueva cuenta',
                'validation'            => $this->validator,
                'modulos'               => Modulos::$items,
                'modulosDeshabilitados' => [],
                'widgets'               => DashboardWidgets::$items,
                'widgetsDeshabilitados' => [],
            ]);
        }

        $email    = $this->request->getPost('email');
        $username = explode('@', $email)[0] . '_' . uniqid();

        $this->usuarioModel->save([
            'nombre'   => $this->request->getPost('nombre'),
            'apellido' => $this->request->getPost('apellido'),
            'email'    => $email,
            'username' => $username,
            'password' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);
        $id_usuario = $this->usuarioModel->getInsertID();

        $nombreCuenta = $this->request->getPost('nombre_cuenta');

        $this->cuentaModel->save([
            'nombre_cuenta'          => $nombreCuenta,
            'modulos_deshabilitados' => json_encode($this->_deshabilitadosDesdePost(Modulos::$items, 'modulos')),
            'widgets_deshabilitados' => json_encode($this->_deshabilitadosDesdePost(DashboardWidgets::$items, 'widgets')),
            'id_usuario_creador'     => $id_usuario,
        ]);
        $id_cuenta = $this->cuentaModel->getInsertID();

        $this->cuModel->save([
            'id_cuenta'  => $id_cuenta,
            'id_usuario' => $id_usuario,
            'rol'        => 'administrador',
        ]);

        return redirect()->to('/superadmin')->with('success', 'Cuenta "' . $nombreCuenta . '" creada correctamente.');
    }

    public function editarModulos($id_cuenta)
    {
        $cuenta = $this->cuentaModel->find($id_cuenta);

        if (!$cuenta) {
            return redirect()->to('/superadmin')->with('error', 'Cuenta no encontrada.');
        }

        return view('superadmin/editar_modulos', [
            'titulo'                => 'Configuración — ' . $cuenta['nombre_cuenta'],
            'cuenta'                => $cuenta,
            'modulos'               => Modulos::$items,
            'modulosDeshabilitados' => json_decode($cuenta['modulos_deshabilitados'] ?? '[]', true) ?? [],
            'widgets'               => DashboardWidgets::$items,
            'widgetsDeshabilitados' => json_decode($cuenta['widgets_deshabilitados'] ?? '[]', true) ?? [],
        ]);
    }

    public function actualizarModulos($id_cuenta)
    {
        $cuenta = $this->cuentaModel->find($id_cuenta);

        if (!$cuenta) {
            return redirect()->to('/superadmin')->with('error', 'Cuenta no encontrada.');
        }

        $this->cuentaModel->update($id_cuenta, [
            'modulos_deshabilitados' => json_encode($this->_deshabilitadosDesdePost(Modulos::$items, 'modulos')),
            'widgets_deshabilitados' => json_encode($this->_deshabilitadosDesdePost(DashboardWidgets::$items, 'widgets')),
        ]);

        return redirect()->to('/superadmin')->with('success', 'Configuración actualizada para "' . $cuenta['nombre_cuenta'] . '".');
    }

    public function toggleActiva($id_cuenta)
    {
        $cuenta = $this->cuentaModel->find($id_cuenta);

        if (!$cuenta) {
            return redirect()->to('/superadmin')->with('error', 'Cuenta no encontrada.');
        }

        $nuevoEstado = $cuenta['activa'] ? 0 : 1;
        $this->cuentaModel->update($id_cuenta, ['activa' => $nuevoEstado]);

        $mensaje = $nuevoEstado
            ? 'Cuenta "' . $cuenta['nombre_cuenta'] . '" reactivada.'
            : 'Cuenta "' . $cuenta['nombre_cuenta'] . '" desactivada. Sus usuarios no podrán loguearse hasta reactivarla.';

        return redirect()->to('/superadmin')->with('success', $mensaje);
    }

    public function editarDatos($id_cuenta)
    {
        $cuenta = $this->cuentaModel->find($id_cuenta);

        if (!$cuenta) {
            return redirect()->to('/superadmin')->with('error', 'Cuenta no encontrada.');
        }

        return view('superadmin/editar_datos', [
            'titulo'   => 'Datos — ' . $cuenta['nombre_cuenta'],
            'cuenta'   => $cuenta,
            'miembros' => $this->cuModel->getUsuariosDeCuenta($id_cuenta),
        ]);
    }

    public function actualizarDatos($id_cuenta)
    {
        $cuenta = $this->cuentaModel->find($id_cuenta);

        if (!$cuenta) {
            return redirect()->to('/superadmin')->with('error', 'Cuenta no encontrada.');
        }

        $rules = [
            'nombre_cuenta' => 'required|min_length[2]|max_length[200]',
        ];

        if (!$this->validate($rules)) {
            return view('superadmin/editar_datos', [
                'titulo'     => 'Datos — ' . $cuenta['nombre_cuenta'],
                'cuenta'     => $cuenta,
                'miembros'   => $this->cuModel->getUsuariosDeCuenta($id_cuenta),
                'validation' => $this->validator,
            ]);
        }

        $this->cuentaModel->update($id_cuenta, [
            'nombre_cuenta' => $this->request->getPost('nombre_cuenta'),
            'telefono'      => $this->request->getPost('telefono'),
            'contacto'      => $this->request->getPost('contacto'),
        ]);

        $nuevoAdmin = $this->request->getPost('nuevo_admin');

        if ($nuevoAdmin) {
            $miembros = $this->cuModel->getUsuariosDeCuenta($id_cuenta);
            $esMiembro = false;
            foreach ($miembros as $m) {
                if ((int)$m['id_usuario'] === (int)$nuevoAdmin) {
                    $esMiembro = true;
                    break;
                }
            }

            if ($esMiembro) {
                foreach ($miembros as $m) {
                    $nuevoRol = ((int)$m['id_usuario'] === (int)$nuevoAdmin) ? 'administrador' : (($m['rol'] === 'administrador') ? 'colaborador' : $m['rol']);
                    if ($nuevoRol !== $m['rol']) {
                        $this->cuModel->update($m['id'], ['rol' => $nuevoRol]);
                    }
                }
            }
        }

        return redirect()->to('/superadmin')->with('success', 'Datos actualizados para "' . $this->request->getPost('nombre_cuenta') . '".');
    }

    public function probarAlertas($id_cuenta)
    {
        $cuenta = $this->cuentaModel->find($id_cuenta);

        if (!$cuenta) {
            return redirect()->to('/superadmin')->with('error', 'Cuenta no encontrada.');
        }

        \App\Commands\EnviarAlertas::$ultimoLog = [];
        command('alertas:vencimientos --cuenta=' . (int) $id_cuenta);
        $salida = implode("\n", \App\Commands\EnviarAlertas::$ultimoLog);

        return view('superadmin/probar_alertas', [
            'titulo' => 'Prueba de alertas — ' . $cuenta['nombre_cuenta'],
            'cuenta' => $cuenta,
            'salida' => $salida,
        ]);
    }

    public function confirmarEliminar($id_cuenta)
    {
        $cuenta = $this->cuentaModel->find($id_cuenta);

        if (!$cuenta) {
            return redirect()->to('/superadmin')->with('error', 'Cuenta no encontrada.');
        }

        return view('superadmin/eliminar_confirmar', [
            'titulo'         => 'Eliminar — ' . $cuenta['nombre_cuenta'],
            'cuenta'         => $cuenta,
            'total_usuarios' => count($this->cuModel->getUsuariosDeCuenta($id_cuenta)),
        ]);
    }

    public function eliminarCuenta($id_cuenta)
    {
        $cuenta = $this->cuentaModel->find($id_cuenta);

        if (!$cuenta) {
            return redirect()->to('/superadmin')->with('error', 'Cuenta no encontrada.');
        }

        $confirmacion = $this->request->getPost('confirmar_nombre');

        if ($confirmacion !== $cuenta['nombre_cuenta']) {
            return redirect()->to('/superadmin/eliminar/' . $id_cuenta)
                ->with('error', 'El nombre no coincide. No se eliminó la cuenta.');
        }

        $this->cuentaModel->delete($id_cuenta);

        return redirect()->to('/superadmin')->with('success', 'Cuenta "' . $cuenta['nombre_cuenta'] . '" eliminada definitivamente.');
    }

    private function _deshabilitadosDesdePost(array $registro, string $campoPost): array
    {
        $habilitados = $this->request->getPost($campoPost) ?? [];
        return array_values(array_diff(array_keys($registro), $habilitados));
    }
}
