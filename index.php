<?php
// Este es el único archivo que se abre en el navegador. Todo pasa por aquí.
// La URL dice qué controlador y qué acción usar, por ejemplo: index.php?c=beneficio&a=listar
// Si no viene nada en la URL se abre el index con los beneficios para que el aprendiz se postule.

session_start();
date_default_timezone_set('America/Bogota');

// Rutas de las carpetas para no escribirlas completas en cada require
define('BASE_PATH', __DIR__);
define('APP_PATH', __DIR__ . '/app');

require_once APP_PATH . '/config/database.php';
require_once APP_PATH . '/controllers/Controlador.php';

// Lista de controladores que se pueden usar. Si en la URL ponen otro, sale "Página no encontrada".
$rutas = [
    'solicitud'   => 'SolicitudController',
    'auth'        => 'AuthController',
    'usuario'     => 'UsuarioController',
    'ficha'       => 'FichaController',
    'beneficio'   => 'BeneficioController',
    'postulacion' => 'PostulacionController',
    'reporte'     => 'ReporteController',
];

// Si no mandan c o a, usamos el index del aprendiz
$c = isset($_GET['c']) ? $_GET['c'] : 'solicitud';
$a = isset($_GET['a']) ? $_GET['a'] : 'registrar';

// La acción solo puede tener letras, así nadie mete cosas raras en la URL
if (!isset($rutas[$c]) || !preg_match('/^[a-zA-Z]+$/', $a)) {
    http_response_code(404);
    echo 'Página no encontrada';
    exit;
}

$clase = $rutas[$c];
require_once APP_PATH . '/controllers/' . $clase . '.php';
$controlador = new $clase();

// Revisamos que la acción exista y sea pública (las funciones privadas no se pueden llamar desde la URL)
if (!is_callable([$controlador, $a])) {
    http_response_code(404);
    echo 'Acción no encontrada';
    exit;
}

// Ejecutamos la acción. Si la base de datos falla, mostramos un mensaje y no la pantalla de error de PHP.
try {
    $controlador->$a();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $controlador->errorBaseDatos();
}
