<?php
require_once APP_PATH . '/models/Usuario.php';

// Inicio y cierre de sesión. Solo el personal de Bienestar inicia sesión.
class AuthController extends Controlador
{
    public function login()
    {
        // Si ya inició sesión no tiene que volver a hacerlo: lo mandamos a sus postulaciones
        if (!empty($_SESSION['bienestar'])) {
            $this->redirigir('postulacion', 'listar');
        }

        if ($this->esPost()) {
            $this->validarToken();
            $documento = $this->texto('documento');
            $clave = isset($_POST['contrasena']) ? (string)$_POST['contrasena'] : '';

            // Buscamos al usuario solo si el documento son números
            $usuario = null;
            if (ctype_digit($documento)) {
                $modelo = new Usuario();
                $usuario = $modelo->buscarParaLogin((int)$documento);
            }

            // password_verify compara la clave escrita con la encriptada que está en la base de datos.
            // No decimos cuál de los dos está mal para no darle pistas a alguien que quiera adivinar.
            if (!$usuario || !password_verify($clave, $usuario['contrasena'])) {
                $this->flash('error', 'Documento o contraseña incorrectos.');
                $this->redirigir('auth', 'login');
            }

            // Cambiamos el id de la sesión al entrar (más seguro) y guardamos quién es
            session_regenerate_id(true);
            $_SESSION['bienestar'] = ['documento' => (int)$usuario['documento'], 'nombre' => $usuario['nombre']];
            $this->redirigir('postulacion', 'listar');
        }

        $this->vista('auth/login', [], 'publico');
    }

    // Cerrar sesión: borramos todo lo de la sesión y volvemos al index
    public function salir()
    {
        $_SESSION = [];
        session_destroy();
        session_start();
        $this->flash('exito', 'Cerraste sesión.');
        $this->redirigir('solicitud', 'registrar');
    }
}
