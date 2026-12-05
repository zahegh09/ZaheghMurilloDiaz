<?php
require_once APP_PATH . '/models/Postulacion.php';
require_once APP_PATH . '/models/Beneficio.php';
require_once APP_PATH . '/models/Usuario.php';
require_once APP_PATH . '/models/Asignacion.php';

// POSTULACIONES que ve Bienestar:
// - listar: las vigentes (pendientes) para aprobar o negar.
// - historial: las que ya se aprobaron o se negaron.
class PostulacionController extends Controlador
{
    // Postulaciones vigentes (pendientes). Es la página que se abre al iniciar sesión.
    public function listar()
    {
        $this->soloBienestar();
        $asignaciones = new Asignacion();
        $asignaciones->finalizarVencidas();

        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
        $beneficio = isset($_GET['beneficio']) ? $_GET['beneficio'] : '';

        $modelo = new Postulacion();
        $modeloBeneficio = new Beneficio();
        $this->vista('postulaciones/listar', [
            'modo'          => 'vigentes',
            'postulaciones' => $modelo->listar([Postulacion::PENDIENTE], $q, $beneficio),
            'beneficios'    => $modeloBeneficio->listar(),
            'q'             => $q,
            'beneficio'     => $beneficio,
            'estado'        => '',
            'activo'        => 'vigentes',
        ]);
    }

    // Aprobados y negados. Se puede filtrar para ver solo aprobados o solo negados.
    public function historial()
    {
        $this->soloBienestar();
        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
        $beneficio = isset($_GET['beneficio']) ? $_GET['beneficio'] : '';
        $estado = isset($_GET['estado']) ? $_GET['estado'] : '';

        // Qué estados mostrar según el filtro escogido
        if ($estado == 'aprobada') {
            $estados = [Postulacion::APROBADA];
        } elseif ($estado == 'negada') {
            $estados = [Postulacion::NEGADA];
        } else {
            $estados = [Postulacion::APROBADA, Postulacion::NEGADA];
        }

        $modelo = new Postulacion();
        $modeloBeneficio = new Beneficio();
        $this->vista('postulaciones/listar', [
            'modo'          => 'historial',
            'postulaciones' => $modelo->listar($estados, $q, $beneficio),
            'beneficios'    => $modeloBeneficio->listar(),
            'q'             => $q,
            'beneficio'     => $beneficio,
            'estado'        => $estado,
            'activo'        => 'evaluadas',
        ]);
    }

    // Página para revisar una postulación (datos del aprendiz, PDF y botones aprobar / negar)
    public function evaluar()
    {
        $this->soloBienestar();
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $modelo = new Postulacion();
        $p = $modelo->buscar($id);
        if (!$p) {
            $this->flash('error', 'La postulación no existe.');
            $this->redirigir('postulacion');
        }

        $modeloBeneficio = new Beneficio();
        $asignaciones = new Asignacion();

        // En el menú se marca "vigentes" si está pendiente o "aprobados y negados" si ya se revisó
        $menu = 'evaluadas';
        if ($p['id_estado_postulacion'] == Postulacion::PENDIENTE) {
            $menu = 'vigentes';
        }

        $this->vista('postulaciones/formulario', [
            'p'         => $p,
            'beneficio' => $modeloBeneficio->buscar($p['codigo_beneficio']),
            'activa'    => $asignaciones->activaDe($p['documento']),
            'activo'    => $menu,
        ]);
    }

    // Aprobar = entregarle el beneficio al aprendiz. Las validaciones están en Asignacion::asignar
    public function aprobar()
    {
        $sesion = $this->soloBienestar();
        if (!$this->esPost()) {
            $this->redirigir('postulacion');
        }
        $this->validarToken();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $modelo = new Postulacion();
        $p = $modelo->buscar($id);
        if (!$p) {
            $this->redirigir('postulacion');
        }

        // Fecha hasta la que tiene el beneficio (opcional)
        $fechaFin = $this->texto('fecha_fin');
        if ($fechaFin == '') {
            $fechaFin = null;
        }

        $asignaciones = new Asignacion();
        $error = $asignaciones->asignar($p['documento'], $p['codigo_beneficio'], $sesion['documento'], $id, $fechaFin, $this->texto('observacion'));

        if ($error != '') {
            // Alguna regla no se cumplió: volvemos a la postulación con el motivo
            $this->flash('error', 'No se pudo aprobar. ' . $error);
            $this->redirigir('postulacion', 'evaluar', ['id' => $id]);
        }
        $this->flash('exito', 'Postulación aprobada: ' . $p['aprendiz'] . ' ahora tiene ' . $p['beneficio'] . ' activo.');
        $this->redirigir('postulacion');
    }

    // Negar la postulación. El motivo es obligatorio.
    public function negar()
    {
        $sesion = $this->soloBienestar();
        if (!$this->esPost()) {
            $this->redirigir('postulacion');
        }
        $this->validarToken();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $observacion = $this->texto('observacion');
        if ($observacion == '') {
            $this->flash('error', 'Escribe el motivo por el que se niega la postulación.');
            $this->redirigir('postulacion', 'evaluar', ['id' => $id]);
        }
        // La columna guarda máximo 255 caracteres
        $observacion = mb_substr($observacion, 0, 255);

        $modelo = new Postulacion();
        $cambio = $modelo->registrarDecision($id, Postulacion::NEGADA, $sesion['documento'], $observacion);
        if ($cambio) {
            $this->flash('exito', 'Postulación negada.');
        } else {
            // Si no cambió es porque ya no estaba pendiente
            $this->flash('error', 'La postulación ya había sido evaluada o cancelada.');
        }
        $this->redirigir('postulacion');
    }

    // Muestra el PDF de soporte. Solo Bienestar lo puede ver (la carpeta uploads está bloqueada).
    public function archivo()
    {
        $this->soloBienestar();
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $modelo = new Postulacion();
        $p = $modelo->buscar($id);

        // basename deja solo el nombre del archivo, así nadie puede pedir archivos de otras carpetas
        $ruta = '';
        if ($p) {
            $ruta = BASE_PATH . '/uploads/postulaciones/' . basename($p['archivo_adjunto']);
        }
        if (!$p || !is_file($ruta)) {
            http_response_code(404);
            echo 'Archivo no encontrado';
            exit;
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($ruta) . '"');
        header('Content-Length: ' . filesize($ruta));
        readfile($ruta);
        exit;
    }
}
