<?php
require_once APP_PATH . '/models/Beneficio.php';
require_once APP_PATH . '/models/Catalogo.php';
require_once APP_PATH . '/models/Asignacion.php';

// Vista de BENEFICIOS: Bienestar crea, edita, elimina y abre convocatorias de los beneficios.
class BeneficioController extends Controlador
{
    public function listar()
    {
        $this->soloBienestar();
        // Cerramos los beneficios entregados que ya se vencieron para que los cupos salgan bien
        $asignaciones = new Asignacion();
        $asignaciones->finalizarVencidas();

        $modelo = new Beneficio();
        $this->vista('beneficios/listar', [
            'beneficios' => $modelo->listar(),
            'activo'     => 'beneficios',
        ]);
    }

    // Formulario vacío para crear un beneficio nuevo
    public function crear()
    {
        $this->soloBienestar();
        // Valores que salen por defecto: Disponible y una convocatoria de hoy a un mes
        $datos = [
            'id_estado_benef'   => Beneficio::DISPONIBLE,
            'fecha_inicio_conv' => date('Y-m-d'),
            'fecha_fin_conv'    => date('Y-m-d', strtotime('+1 month')),
        ];
        // Si hubo errores, mostramos lo que habían escrito
        if (isset($_SESSION['viejo'])) {
            $datos = $_SESSION['viejo'];
            unset($_SESSION['viejo']);
        }
        $this->mostrarFormulario(null, $datos);
    }

    // Formulario lleno con los datos del beneficio para editarlo
    public function editar()
    {
        $this->soloBienestar();
        $codigo = isset($_GET['codigo']) ? $_GET['codigo'] : '';
        $modelo = new Beneficio();
        $beneficio = $modelo->buscar($codigo);
        if (!$beneficio) {
            $this->flash('error', 'El beneficio no existe.');
            $this->redirigir('beneficio');
        }
        $datos = $beneficio;
        if (isset($_SESSION['viejo'])) {
            $datos = $_SESSION['viejo'];
            unset($_SESSION['viejo']);
        }
        $this->mostrarFormulario($beneficio, $datos);
    }

    // El mismo formulario sirve para crear y editar. Si $beneficio es null es porque se está creando.
    private function mostrarFormulario($beneficio, $datos)
    {
        $catalogo = new Catalogo();
        $this->vista('beneficios/formulario', [
            'beneficio' => $beneficio,
            'datos'     => $datos,
            'tipos'     => $catalogo->tiposBeneficio(),
            'estados'   => $catalogo->estadosBeneficio(),
            'activo'    => 'beneficios',
        ]);
    }

    // Recibe el formulario (de crear o de editar), valida y guarda
    public function guardar()
    {
        $this->soloBienestar();
        if (!$this->esPost()) {
            $this->redirigir('beneficio');
        }
        $this->validarToken();

        $modelo = new Beneficio();
        // Si viene "original" es porque se está editando ese beneficio; si viene vacío se está creando
        $original = $this->texto('original');

        $d = [];
        $d['codigo'] = strtoupper($this->texto('codigo'));
        $d['nombre'] = $this->texto('nombre');
        $d['descripcion'] = $this->texto('descripcion');
        if ($d['descripcion'] == '') {
            $d['descripcion'] = null;
        }
        $d['id_tip_beneficio'] = (int)$this->texto('id_tip_beneficio');
        if ($d['id_tip_beneficio'] == 0) {
            $d['id_tip_beneficio'] = null;
        }
        $d['id_estado_benef'] = (int)$this->texto('id_estado_benef');
        $d['cupos'] = $this->texto('cupos');
        // Al valor le quitamos el signo $, los espacios y los puntos de miles: "$150.000" queda "150000".
        // Si viene con decimales normales (ej: 150000.00) se deja igual para no dañar el número.
        $valor = str_replace(['$', ' '], '', $this->texto('valor_estimado'));
        if (!preg_match('/^[0-9]+\.[0-9]{1,2}$/', $valor)) {
            $valor = str_replace(['.', ','], '', $valor);
        }
        $d['valor_estimado'] = $valor;
        $d['condiciones'] = $this->texto('condiciones');
        if ($d['condiciones'] == '') {
            $d['condiciones'] = null;
        }
        $d['fecha_inicio_conv'] = $this->texto('fecha_inicio_conv');
        $d['fecha_fin_conv'] = $this->texto('fecha_fin_conv');

        // Validaciones
        $errores = [];

        // El código solo se valida al crear (al editar no se puede cambiar)
        if ($original == '') {
            if (!preg_match('/^[A-Z0-9]{3,10}$/', $d['codigo'])) {
                $errores[] = 'El código debe tener de 3 a 10 letras o números, por ejemplo BEN004.';
            } elseif ($modelo->existe($d['codigo'])) {
                $errores[] = 'Ya existe un beneficio con el código ' . $d['codigo'] . '.';
            }
        }
        // Nombre obligatorio, máximo 100 letras
        if ($d['nombre'] == '' || mb_strlen($d['nombre']) > 100) {
            $errores[] = 'Escribe el nombre del beneficio (máximo 100 caracteres).';
        }
        // Cupos: solo números enteros (0 o más)
        if (!ctype_digit($d['cupos']) || (int)$d['cupos'] > 100000) {
            $errores[] = 'Los cupos deben ser un número entero mayor o igual a 0.';
        }
        // Valor: un número positivo que quepa en la columna de la tabla
        if (!is_numeric($d['valor_estimado']) || (float)$d['valor_estimado'] < 0 || (float)$d['valor_estimado'] >= 10000000000) {
            $errores[] = 'El valor debe ser un número positivo.';
        }
        // Estado: 1, 2 o 3
        if ($d['id_estado_benef'] != Beneficio::DISPONIBLE && $d['id_estado_benef'] != Beneficio::AGOTADO && $d['id_estado_benef'] != Beneficio::INACTIVO) {
            $errores[] = 'Selecciona el estado del beneficio.';
        }
        // Las fechas deben venir en formato aaaa-mm-dd y la de fin no puede ser antes de la de inicio
        $inicio = DateTime::createFromFormat('Y-m-d', $d['fecha_inicio_conv']);
        $fin = DateTime::createFromFormat('Y-m-d', $d['fecha_fin_conv']);
        if (!$inicio || !$fin) {
            $errores[] = 'Indica las fechas de inicio y fin de la convocatoria.';
        } elseif ($fin < $inicio) {
            $errores[] = 'La fecha de fin de la convocatoria no puede ser anterior a la de inicio.';
        }
        // Al editar: si sigue siendo la misma convocatoria, no se pueden poner menos cupos
        // de los aprendices que ya fueron seleccionados
        if ($original != '' && count($errores) == 0) {
            $actual = $modelo->buscar($original);
            if ($actual && $d['fecha_inicio_conv'] == $actual['fecha_inicio_conv'] && (int)$d['cupos'] < (int)$actual['seleccionados']) {
                $errores[] = 'Ya hay ' . $actual['seleccionados'] . ' aprendices seleccionados; los cupos no pueden ser menos. Para una nueva convocatoria cambia la fecha de inicio.';
            }
        }

        // Si hay errores volvemos al formulario con lo que escribieron
        if (count($errores) > 0) {
            $_SESSION['viejo'] = $d;
            $this->flash('error', 'Revisa los datos del beneficio.', $errores);
            if ($original != '') {
                $this->redirigir('beneficio', 'editar', ['codigo' => $original]);
            }
            $this->redirigir('beneficio', 'crear');
        }

        $d['cupos'] = (int)$d['cupos'];
        if ($original != '') {
            $modelo->actualizar($original, $d);
            $this->flash('exito', 'Beneficio actualizado.');
        } else {
            $modelo->crear($d);
            $this->flash('exito', 'Beneficio ' . $d['codigo'] . ' creado.');
        }
        $this->redirigir('beneficio');
    }

    // Elimina el beneficio solo si nadie se ha postulado ni lo ha recibido
    public function eliminar()
    {
        $this->soloBienestar();
        if (!$this->esPost()) {
            $this->redirigir('beneficio');
        }
        $this->validarToken();

        $codigo = $this->texto('codigo');
        $modelo = new Beneficio();
        if ($modelo->tieneMovimientos($codigo)) {
            // Si ya tiene historial no se borra; se pone Inactivo para cerrarlo
            $this->flash('error', 'El beneficio tiene postulaciones o asignaciones. Márcalo como Inactivo para cerrarlo sin perder el historial.');
        } else {
            $modelo->eliminar($codigo);
            $this->flash('exito', 'Beneficio eliminado.');
        }
        $this->redirigir('beneficio');
    }
}
