<?php
require_once APP_PATH . '/models/Usuario.php';
require_once APP_PATH . '/models/Beneficio.php';
require_once APP_PATH . '/models/Postulacion.php';
require_once APP_PATH . '/models/Asignacion.php';

// Postulación del APRENDIZ desde el index. El aprendiz NO inicia sesión:
// ve los beneficios, le da "Postularme" y escribe su cédula.
// Si ya se postuló a ese beneficio le avisamos; si no, le abrimos el formulario para subir el PDF.
class SolicitudController extends Controlador
{
    // El PDF puede pesar máximo 5 MB (5 * 1024 * 1024)
    const TAMANO_MAXIMO = 5242880;

    // Página principal (index.php): los beneficios con convocatoria abierta
    public function registrar()
    {
        $asignaciones = new Asignacion();
        $asignaciones->finalizarVencidas();

        // Si la cédula tuvo un error, guardamos el código del beneficio para dejar abierto su campo
        $abierto = null;
        if (isset($_SESSION['cedula_error'])) {
            $abierto = $_SESSION['cedula_error'];
            unset($_SESSION['cedula_error']);
        }

        $modelo = new Beneficio();
        $this->vista('solicitudes/registrar', [
            'beneficios' => $modelo->abiertos(),
            'abierto'    => $abierto,
        ], 'inicio');
    }

    // Recibe la cédula que escribieron en la tarjeta y decide si abre el formulario
    public function validar()
    {
        if (!$this->esPost()) {
            $this->redirigir('solicitud', 'registrar');
        }
        $this->validarToken();

        $documento = $this->texto('documento');
        $codigo = $this->texto('codigo');

        // El beneficio tiene que existir
        $modeloBeneficio = new Beneficio();
        $beneficio = $modeloBeneficio->buscar($codigo);
        if (!$beneficio) {
            $this->volverAlIndex('El beneficio no existe.', '', 'error');
        }
        // La cédula: solo números, de 5 a 10
        if (!preg_match('/^[0-9]{5,10}$/', $documento)) {
            $this->volverAlIndex('Escribe tu número de cédula sin puntos ni espacios (de 5 a 10 dígitos).', $codigo, 'error');
        }
        // Tiene que ser un aprendiz que esté en la base de datos
        $modeloUsuario = new Usuario();
        $aprendiz = $modeloUsuario->buscarAprendiz((int)$documento);
        if (!$aprendiz) {
            $this->volverAlIndex('No encontramos un aprendiz con la cédula ' . $documento . '. Solicita tu registro a Bienestar al Aprendiz.', $codigo, 'error');
        }

        // Las demás reglas (ya postulado, estado, beneficio activo, convocatoria abierta)
        $rechazo = $this->revisarReglas($aprendiz, $beneficio);
        if ($rechazo != null) {
            $this->volverAlIndex($rechazo['mensaje'], $codigo, $rechazo['tipo']);
        }

        // Todo bien: guardamos quién es y a qué beneficio, solo mientras llena el formulario.
        // Esto NO es un inicio de sesión.
        $_SESSION['postulacion'] = ['documento' => (int)$documento, 'codigo' => $codigo];
        $this->redirigir('solicitud', 'postular');
    }

    // Muestra el formulario para subir el PDF (GET) y lo recibe cuando lo envían (POST)
    public function postular()
    {
        // Si no han pasado por la cédula, los devolvemos al index
        if (!isset($_SESSION['postulacion'])) {
            $this->flash('aviso', 'Elige un beneficio y escribe tu cédula para postularte.');
            $this->redirigir('solicitud', 'registrar');
        }
        $datos = $_SESSION['postulacion'];

        $modeloUsuario = new Usuario();
        $modeloBeneficio = new Beneficio();
        $aprendiz = $modeloUsuario->buscarAprendiz($datos['documento']);
        $beneficio = $modeloBeneficio->buscar($datos['codigo']);

        // Volvemos a revisar las reglas por si algo cambió mientras llenaba el formulario
        if (!$aprendiz || !$beneficio) {
            $rechazo = ['mensaje' => 'La postulación ya no es válida.', 'tipo' => 'error'];
        } else {
            $rechazo = $this->revisarReglas($aprendiz, $beneficio);
        }
        if ($rechazo != null) {
            unset($_SESSION['postulacion']);
            $this->volverAlIndex($rechazo['mensaje'], $datos['codigo'], $rechazo['tipo']);
        }

        // Si enviaron el formulario, guardamos el PDF y la postulación
        if ($this->esPost()) {
            $this->validarToken();
            $archivo = $this->guardarSoporte($aprendiz['documento'], $beneficio['codigo']);
            if ($archivo == null) {
                // El PDF tuvo algún problema: volvemos al formulario (el mensaje ya quedó guardado)
                $this->redirigir('solicitud', 'postular');
            }
            $modeloPostulacion = new Postulacion();
            $modeloPostulacion->crear($aprendiz['documento'], $beneficio['codigo'], $archivo);
            unset($_SESSION['postulacion']);
            $this->flash('exito', $aprendiz['nombre'] . ', tu postulación a ' . $beneficio['nombre'] . ' fue enviada. Bienestar la revisará pronto.');
            $this->redirigir('solicitud', 'registrar');
        }

        $this->vista('solicitudes/postular', ['aprendiz' => $aprendiz, 'beneficio' => $beneficio], 'inicio');
    }

    // Botón Cancelar del formulario: borra lo que se estaba llenando y vuelve al index
    public function cancelar()
    {
        unset($_SESSION['postulacion']);
        $this->redirigir('solicitud', 'registrar');
    }

    /* ---------------- funciones de apoyo ---------------- */

    // Reglas para poder postularse. Devuelve null si puede, o un arreglo con el mensaje y el tipo de aviso.
    private function revisarReglas($aprendiz, $beneficio)
    {
        // La convocatoria tiene que estar abierta y el beneficio no puede estar Inactivo
        if ($beneficio['id_estado_benef'] == Beneficio::INACTIVO || !$beneficio['convocatoria_abierta']) {
            return ['mensaje' => 'La convocatoria de ' . $beneficio['nombre'] . ' no está abierta.', 'tipo' => 'error'];
        }
        // No se puede postular dos veces al mismo beneficio en la misma convocatoria
        $modeloPostulacion = new Postulacion();
        $previa = $modeloPostulacion->yaPostulado($aprendiz['documento'], $beneficio['codigo'], $beneficio['fecha_inicio_conv']);
        if ($previa) {
            return [
                'mensaje' => $aprendiz['nombre'] . ', ya estás postulado a ' . $beneficio['nombre'] . ' desde el '
                    . fecha($previa['fecha_inicio']) . '. Estado de tu postulación: ' . $previa['nombre_estado'] . '.',
                'tipo' => 'aviso',
            ];
        }
        // Solo los aprendices En formación (no retirados, aplazados ni certificados)
        if ($aprendiz['id_estado_aprendiz'] != Usuario::EN_FORMACION) {
            $estado = $aprendiz['estado_aprendiz'] ? $aprendiz['estado_aprendiz'] : 'sin estado';
            return ['mensaje' => 'Tu estado es "' . $estado . '". Solo los aprendices En formación pueden postularse.', 'tipo' => 'error'];
        }
        // Solo puede tener un beneficio activo a la vez
        if ($aprendiz['beneficio_activo']) {
            return ['mensaje' => 'Ya tienes activo el beneficio ' . $aprendiz['beneficio_activo'] . '. Solo puedes tener uno a la vez.', 'tipo' => 'error'];
        }
        return null;
    }

    // Vuelve al index con el mensaje y deja abierto el campo de cédula de ese beneficio
    private function volverAlIndex($mensaje, $codigo, $tipo)
    {
        $this->flash($tipo, $mensaje);
        $_SESSION['cedula_error'] = $codigo;
        $this->redirigir('solicitud', 'registrar');
    }

    // Revisa y guarda el PDF de soporte. Solo un PDF de máximo 5 MB.
    // Devuelve el nombre con el que se guardó, o null si algo estaba mal.
    private function guardarSoporte($documento, $codigo)
    {
        if (!isset($_FILES['soporte']) || $_FILES['soporte']['error'] == UPLOAD_ERR_NO_FILE) {
            $this->flash('error', 'Adjunta el archivo de soporte en PDF.');
            return null;
        }
        $f = $_FILES['soporte'];

        // Muy pesado (PHP o el formulario lo cortaron, o pasa de 5 MB)
        if ($f['error'] == UPLOAD_ERR_INI_SIZE || $f['error'] == UPLOAD_ERR_FORM_SIZE || $f['size'] > self::TAMANO_MAXIMO) {
            $this->flash('error', 'El archivo supera 5 MB. Comprime el PDF e inténtalo de nuevo.');
            return null;
        }
        // Cualquier otro error al subir
        if ($f['error'] != UPLOAD_ERR_OK) {
            $this->flash('error', 'No se pudo subir el archivo. Inténtalo de nuevo.');
            return null;
        }
        // Que de verdad sea un PDF: revisamos el contenido del archivo y la extensión.
        // (Solo cambiarle el nombre a .pdf a un archivo no sirve para engañar al sistema)
        $info = new finfo(FILEINFO_MIME_TYPE);
        $tipo = $info->file($f['tmp_name']);
        $extension = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if ($tipo != 'application/pdf' || $extension != 'pdf') {
            $this->flash('error', 'El soporte debe ser un archivo PDF.');
            return null;
        }

        // Carpeta donde se guardan los soportes (si no existe la creamos)
        $carpeta = BASE_PATH . '/uploads/postulaciones';
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0775, true);
        }
        // Nombre del archivo: documento_beneficio_fecha.pdf, así nunca se repite
        $nombre = $documento . '_' . $codigo . '_' . date('Ymd_His') . '.pdf';
        if (!move_uploaded_file($f['tmp_name'], $carpeta . '/' . $nombre)) {
            $this->flash('error', 'No se pudo guardar el archivo en el servidor.');
            return null;
        }
        return $nombre;
    }
}
