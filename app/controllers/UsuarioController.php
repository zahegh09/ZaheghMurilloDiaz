<?php
require_once APP_PATH . '/models/Usuario.php';
require_once APP_PATH . '/models/Catalogo.php';
require_once APP_PATH . '/models/Asignacion.php';

// Vista de APRENDICES: Bienestar los consulta, los edita y los elimina.
// Los aprendices ya vienen guardados en la base de datos, por eso no hay botón de agregar.
class UsuarioController extends Controlador
{
    // Cuántos aprendices se muestran por página
    const POR_PAGINA = 10;

    public function listar()
    {
        $this->soloBienestar();
        // Antes de mostrar, cerramos los beneficios que ya se vencieron
        $asignaciones = new Asignacion();
        $asignaciones->finalizarVencidas();

        // Filtros que llegan por la URL (búsqueda, ficha, con o sin beneficio)
        $filtros = [];
        $filtros['q'] = isset($_GET['q']) ? trim($_GET['q']) : '';
        // De la ficha dejamos solo los números
        $filtros['ficha'] = isset($_GET['ficha']) ? preg_replace('/[^0-9]/', '', $_GET['ficha']) : '';
        $filtros['beneficio'] = '';
        if (isset($_GET['beneficio']) && ($_GET['beneficio'] == 'con' || $_GET['beneficio'] == 'sin')) {
            $filtros['beneficio'] = $_GET['beneficio'];
        }
        // Esta vista solo muestra aprendices
        $filtros['rol'] = Usuario::ROL_APRENDIZ;

        // Cuentas para la paginación
        $modelo = new Usuario();
        $total = $modelo->contar($filtros);
        $paginas = (int)ceil($total / self::POR_PAGINA);
        if ($paginas < 1) {
            $paginas = 1;
        }
        $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
        if ($pagina < 1) {
            $pagina = 1;
        }
        if ($pagina > $paginas) {
            $pagina = $paginas;
        }

        // "Mostrando del X al Y"
        $desde = 0;
        if ($total > 0) {
            $desde = ($pagina - 1) * self::POR_PAGINA + 1;
        }
        $hasta = $pagina * self::POR_PAGINA;
        if ($hasta > $total) {
            $hasta = $total;
        }

        $this->vista('usuarios/listar', [
            'usuarios' => $modelo->listar($filtros, $pagina, self::POR_PAGINA),
            'filtros'  => $filtros,
            'total'    => $total,
            'pagina'   => $pagina,
            'paginas'  => $paginas,
            'desde'    => $desde,
            'hasta'    => $hasta,
            'activo'   => 'usuarios',
        ]);
    }

    // Abre el formulario para editar un aprendiz
    public function editar()
    {
        $this->soloBienestar();
        $documento = isset($_GET['documento']) ? (int)$_GET['documento'] : 0;
        $modelo = new Usuario();
        $usuario = $modelo->buscar($documento);
        if (!$usuario) {
            $this->flash('error', 'El usuario no existe.');
            $this->redirigir('usuario');
        }

        // Si el formulario tuvo errores, mostramos lo que la persona había escrito ("viejo")
        $datos = $usuario;
        if (isset($_SESSION['viejo'])) {
            $datos = $_SESSION['viejo'];
            unset($_SESSION['viejo']);
        }

        $catalogo = new Catalogo();
        $this->vista('usuarios/formulario', [
            'usuario'  => $usuario,
            'datos'    => $datos,
            'roles'    => $catalogo->roles(),
            'tiposDoc' => $catalogo->tiposDocumento(),
            'estados'  => $catalogo->estadosAprendiz(),
            'fichas'   => $catalogo->fichas(),
            'activo'   => 'usuarios',
        ]);
    }

    // Recibe el formulario de editar, valida los datos y guarda
    public function guardar()
    {
        $this->soloBienestar();
        if (!$this->esPost()) {
            $this->redirigir('usuario');
        }
        $this->validarToken();

        // Documento del usuario que se está editando (viene escondido en el formulario)
        $original = isset($_POST['original']) ? (int)$_POST['original'] : 0;
        if ($original == 0) {
            $this->redirigir('usuario');
        }

        // Datos del formulario. Los campos opcionales vacíos se guardan como null.
        $d = [];
        $d['documento'] = $original;
        $d['id_tipo_doc'] = (int)$this->texto('id_tipo_doc');
        if ($d['id_tipo_doc'] == 0) {
            $d['id_tipo_doc'] = null;
        }
        $d['nombre'] = $this->texto('nombre');
        $d['correo'] = mb_strtolower($this->texto('correo'));
        if ($d['correo'] == '') {
            $d['correo'] = null;
        }
        $d['tel_apre'] = $this->texto('tel_apre');
        if ($d['tel_apre'] == '') {
            $d['tel_apre'] = null;
        }
        $d['contrasena'] = isset($_POST['contrasena']) ? (string)$_POST['contrasena'] : '';
        $d['id_rol'] = (int)$this->texto('id_rol');
        $d['id_estado_aprendiz'] = (int)$this->texto('id_estado_aprendiz');
        if ($d['id_estado_aprendiz'] == 0) {
            $d['id_estado_aprendiz'] = null;
        }
        $d['numero_ficha'] = (int)$this->texto('numero_ficha');
        if ($d['numero_ficha'] == 0) {
            $d['numero_ficha'] = null;
        }

        // Validaciones. Cada error se agrega a la lista y al final se muestran todos juntos.
        $errores = [];
        $modelo = new Usuario();

        // El nombre es obligatorio y máximo 100 letras (lo que deja la tabla)
        if ($d['nombre'] == '' || mb_strlen($d['nombre']) > 100) {
            $errores[] = 'Escribe el nombre completo (máximo 100 caracteres).';
        }
        // El correo es opcional, pero si lo escriben debe ser un correo de verdad y no repetido
        if ($d['correo'] != null) {
            if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
                $errores[] = 'El correo no es válido.';
            } elseif ($modelo->correoEnUso($d['correo'], $original)) {
                $errores[] = 'Ese correo ya pertenece a otro usuario.';
            }
        }
        // El teléfono es opcional: solo números (y + ( ) - o espacios), de 7 a 20 caracteres
        if ($d['tel_apre'] != null && !preg_match('/^[0-9 +()-]{7,20}$/', $d['tel_apre'])) {
            $errores[] = 'El teléfono solo puede tener números (7 a 20 caracteres).';
        }
        // El rol solo puede ser Aprendiz (1) o Bienestar (2)
        if ($d['id_rol'] != Usuario::ROL_APRENDIZ && $d['id_rol'] != Usuario::ROL_BIENESTAR) {
            $errores[] = 'Selecciona un rol.';
        }
        if ($d['id_rol'] == Usuario::ROL_APRENDIZ) {
            // Un aprendiz sí o sí necesita ficha y estado
            if ($d['numero_ficha'] == null) {
                $errores[] = 'Selecciona la ficha del aprendiz. Si no aparece, cárgala primero en Fichas con el CSV.';
            }
            if ($d['id_estado_aprendiz'] == null) {
                $errores[] = 'Selecciona el estado del aprendiz.';
            }
        } else {
            // El personal de Bienestar no tiene ficha ni estado de aprendiz
            $d['numero_ficha'] = null;
            $d['id_estado_aprendiz'] = null;
        }
        // La contraseña nueva es opcional, pero si la escriben debe tener mínimo 6 caracteres
        if ($d['contrasena'] != '' && strlen($d['contrasena']) < 6) {
            $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
        }

        // Si hubo errores, devolvemos al formulario con lo que habían escrito
        if (count($errores) > 0) {
            $_SESSION['viejo'] = $d;
            $this->flash('error', 'Revisa los datos del formulario.', $errores);
            $this->redirigir('usuario', 'editar', ['documento' => $original]);
        }

        $modelo->actualizar($original, $d);
        $this->flash('exito', 'Usuario actualizado.');
        $this->redirigir('usuario');
    }

    // Elimina un aprendiz, pero solo si no tiene historial
    public function eliminar()
    {
        $sesion = $this->soloBienestar();
        if (!$this->esPost()) {
            $this->redirigir('usuario');
        }
        $this->validarToken();

        $documento = isset($_POST['documento']) ? (int)$_POST['documento'] : 0;
        $modelo = new Usuario();

        if ($documento == $sesion['documento']) {
            // No se puede borrar uno mismo, porque se quedaría sin poder entrar
            $this->flash('error', 'No puedes eliminar tu propio usuario.');
        } elseif ($modelo->tieneHistorial($documento)) {
            // Si ya se postuló o tuvo beneficios no se borra, solo se le cambia el estado
            $this->flash('error', 'Este usuario tiene postulaciones o beneficios en su historial. Cambia su estado en lugar de eliminarlo.');
        } else {
            $modelo->eliminar($documento);
            $this->flash('exito', 'Usuario eliminado.');
        }
        $this->redirigir('usuario');
    }
}
