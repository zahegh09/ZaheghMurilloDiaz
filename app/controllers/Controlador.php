<?php
// Controlador base. Aquí están las funciones que usan todos los controladores
// para no repetir el mismo código en cada uno (mostrar vistas, redirigir, mensajes, etc).
class Controlador
{
    // Muestra una vista con su encabezado y su pie de página.
    // $datos son las variables que la vista necesita, por ejemplo la lista de beneficios.
    // $layout dice qué encabezado usar: 'bienestar' (con menú), 'inicio' (index) o 'publico' (login).
    protected function vista($vista, $datos = [], $layout = 'bienestar')
    {
        // extract convierte cada dato en una variable, ej: ['beneficios' => ...] queda como $beneficios
        extract($datos);
        $flash = $this->tomarMensaje();
        $usuarioSesion = isset($_SESSION['bienestar']) ? $_SESSION['bienestar'] : null;

        require APP_PATH . '/views/layouts/header.php';
        require APP_PATH . '/views/' . $vista . '.php';
        require APP_PATH . '/views/layouts/footer.php';
    }

    // Manda al usuario a otra página y corta el código ahí mismo.
    protected function redirigir($c, $a = 'listar', $extra = [])
    {
        // El index se abre con la dirección limpia "index.php"
        if ($c == 'solicitud' && $a == 'registrar' && empty($extra)) {
            header('Location: index.php');
            exit;
        }
        $parametros = ['c' => $c, 'a' => $a];
        foreach ($extra as $nombre => $valor) {
            $parametros[$nombre] = $valor;
        }
        header('Location: index.php?' . http_build_query($parametros));
        exit;
    }

    // Guarda un mensaje para mostrarlo en la siguiente página (el aviso que sale abajo a la derecha).
    // $tipo puede ser 'exito', 'error' o 'aviso'. $detalle es una lista de errores opcional.
    protected function flash($tipo, $mensaje, $detalle = [])
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje, 'detalle' => $detalle];
    }

    // Saca el mensaje guardado y lo borra para que no salga dos veces
    private function tomarMensaje()
    {
        $mensaje = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
        unset($_SESSION['flash']);
        return $mensaje;
    }

    // Esta función se pone al inicio de cada página de Bienestar.
    // Si no ha iniciado sesión lo manda al index. Si sí, devuelve sus datos (documento y nombre).
    protected function soloBienestar()
    {
        // Esto evita que al cerrar sesión y darle "Atrás" el navegador muestre la página guardada
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');

        if (empty($_SESSION['bienestar'])) {
            $this->flash('aviso', 'Esa sección es solo para Bienestar. Usa “Ingresar como Bienestar” para iniciar sesión.');
            $this->redirigir('solicitud', 'registrar');
        }
        return $_SESSION['bienestar'];
    }

    // Dice si el formulario se envió (POST) o si solo están abriendo la página (GET)
    protected function esPost()
    {
        return $_SERVER['REQUEST_METHOD'] == 'POST';
    }

    // Revisa el token escondido del formulario. Sirve para que otra página no pueda
    // enviar formularios a nuestro sistema haciéndose pasar por el usuario.
    protected function validarToken()
    {
        $tokenFormulario = isset($_POST['token']) ? $_POST['token'] : '';
        $tokenSesion = isset($_SESSION['token']) ? $_SESSION['token'] : '';
        if ($tokenSesion == '' || !hash_equals($tokenSesion, $tokenFormulario)) {
            $this->flash('error', 'La sesión del formulario expiró. Intenta de nuevo.');
            $volver = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
            header('Location: ' . $volver);
            exit;
        }
    }

    // Trae un campo del formulario ya sin espacios al inicio y al final
    protected function texto($campo)
    {
        if (!isset($_POST[$campo])) {
            return '';
        }
        return trim((string)$_POST[$campo]);
    }

    // La llama index.php cuando la base de datos da un error: mostramos un aviso y volvemos atrás
    public function errorBaseDatos()
    {
        $this->flash('error', 'Ocurrió un error con la base de datos. Revisa los datos e intenta de nuevo.');
        $volver = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
        header('Location: ' . $volver);
        exit;
    }
}

/* ---------- Funciones de ayuda que se usan en las vistas ---------- */

// Limpia un texto antes de mostrarlo en la página.
// Así si alguien escribe código HTML o JavaScript en un campo, se ve como texto y no se ejecuta.
function e($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

// Crea el campo escondido con el token que se pone en todos los formularios POST
function token()
{
    if (empty($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="token" value="' . $_SESSION['token'] . '">';
}

// Muestra un valor como plata: 150000 queda $150.000
function dinero($valor)
{
    return '$' . number_format((float)$valor, 0, ',', '.');
}

// Muestra una fecha como dd/mm/aaaa (y la hora si se pide)
function fecha($valor, $hora = false)
{
    if (!$valor) {
        return '—';
    }
    if ($hora) {
        return date('d/m/Y h:i a', strtotime($valor));
    }
    return date('d/m/Y', strtotime($valor));
}

// Arma un enlace del sistema, ej: url('beneficio', 'editar', ['codigo' => 'BEN001'])
function url($c, $a = 'listar', $extra = [])
{
    $parametros = ['c' => $c, 'a' => $a];
    foreach ($extra as $nombre => $valor) {
        $parametros[$nombre] = $valor;
    }
    return 'index.php?' . e(http_build_query($parametros));
}

// Dibujo que sale en la tarjeta según el tipo de beneficio
function imagenBeneficio($tipo)
{
    if ($tipo == 'Transporte') {
        return 'img/transporte.svg';
    } elseif ($tipo == 'Alimentación') {
        return 'img/alimentacion.svg';
    } elseif ($tipo == 'Tecnológico') {
        return 'img/tecnologico.svg';
    }
    return 'img/sostenimiento.svg';
}

// Pinta la etiqueta de color de un estado (verde, rojo, azul o gris)
function etiquetaEstado($estado)
{
    if (!$estado) {
        return '<span class="etiqueta-estado estado-neutro">Sin estado</span>';
    }
    return '<span class="etiqueta-estado estado-' . claseEstado($estado) . '">' . e($estado) . '</span>';
}

// Según el estado escogemos el color de la etiqueta
function claseEstado($estado)
{
    if ($estado == 'En formación' || $estado == 'Aprobada' || $estado == 'Activa' || $estado == 'Disponible') {
        return 'ok';      // verde
    }
    if ($estado == 'Retirado' || $estado == 'Negada' || $estado == 'Agotado') {
        return 'mal';     // rojo
    }
    if ($estado == 'Pendiente') {
        return 'info';    // azul
    }
    return 'neutro';      // gris
}
