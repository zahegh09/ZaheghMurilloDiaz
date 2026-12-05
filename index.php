<?php
/**
 * Controlador frontal (único punto de entrada).
 * URL: index.php?c=controlador&a=accion
 * Sin parámetros (o con cualquier ingreso nuevo) abre el index: beneficios disponibles para postularse.
 */
declare(strict_types=1);

session_start();
date_default_timezone_set('America/Bogota');

define('BASE_PATH', __DIR__);
define('APP_PATH', __DIR__ . '/app');

require_once APP_PATH . '/config/database.php';
require_once APP_PATH . '/controllers/Controlador.php';

// Controladores permitidos: nombre en la URL => clase
$rutas = [
    'solicitud'   => 'SolicitudController',
    'auth'        => 'AuthController',
    'usuario'     => 'UsuarioController',
    'ficha'       => 'FichaController',
    'beneficio'   => 'BeneficioController',
    'postulacion' => 'PostulacionController',
    'reporte'     => 'ReporteController',
];

$c = $_GET['c'] ?? 'solicitud';
$a = $_GET['a'] ?? 'registrar';

if (!isset($rutas[$c]) || !preg_match('/^[a-zA-Z]+$/', $a)) {
    http_response_code(404);
    exit('Página no encontrada');
}

$clase = $rutas[$c];
require_once APP_PATH . '/controllers/' . $clase . '.php';
$controlador = new $clase();

// Solo se ejecutan métodos públicos de la clase (los auxiliares son protected)
if (!is_callable([$controlador, $a])) {
    http_response_code(404);
    exit('Acción no encontrada');
}

try {
    $controlador->$a();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $controlador->_errorBD($e);
}
