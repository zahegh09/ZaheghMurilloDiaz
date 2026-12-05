<?php
// Encabezado que se repite en todas las páginas.
// $layout dice cuál mostrar: 'bienestar' (con el menú), 'inicio' (el index) o 'publico' (el login).
// $activo dice qué opción del menú se pinta como seleccionada.
if (!isset($activo)) {
    $activo = '';
}
// Opciones del menú de Bienestar: clave => [texto, enlace]
$menuBienestar = [
    'usuarios'   => ['Aprendices', url('usuario', 'listar')],
    'fichas'     => ['Fichas', url('ficha', 'listar')],
    'beneficios' => ['Beneficios', url('beneficio', 'listar')],
    'vigentes'   => ['Postulaciones vigentes', url('postulacion', 'listar')],
    'evaluadas'  => ['Aprobados y negados', url('postulacion', 'historial')],
    'reportes'   => ['Reportes', url('reporte', 'listar')],
];
// El menú solo sale cuando Bienestar inició sesión
$menu = [];
if ($layout == 'bienestar') {
    $menu = $menuBienestar;
}
?>
<!DOCTYPE html>
<html lang="es" class="no-js">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Beneficios SENA · Bienestar al Aprendiz</title>
    <link rel="icon" href="img/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Schibsted+Grotesk:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body class="layout-<?= e($layout) ?>">
<a class="saltar" href="#contenido">Saltar al contenido</a>

<header class="barra <?= $layout == 'publico' ? 'barra-alta' : '' ?>">
    <div class="barra-interior">
        <a class="marca" href="<?= $layout == 'bienestar' ? url('postulacion', 'listar') : 'index.php' ?>">Beneficios SENA</a>

        <?php if ($menu): ?>
            <button class="menu-boton" type="button" aria-expanded="false" aria-controls="menu-principal">
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <span class="sr">Menú</span>
            </button>
            <nav class="menu" id="menu-principal" aria-label="Principal">
                <?php foreach ($menu as $clave => [$texto, $enlace]): ?>
                    <a href="<?= $enlace ?>" class="<?= $clave == $activo ? 'activo' : '' ?>" <?= $clave == $activo ? 'aria-current="page"' : '' ?>><?= e($texto) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="sesion">
                <span class="sesion-rol" title="<?= e($usuarioSesion['nombre'] ?? '') ?>">Bienestar</span>
                <a href="<?= url('auth', 'salir') ?>">Cerrar sesión</a>
            </div>
        <?php elseif ($layout == 'inicio'): ?>
            <div class="sesion">
                <?php if ($usuarioSesion): ?>
                    <a href="<?= url('postulacion', 'listar') ?>">Ir al panel de Bienestar</a>
                <?php else: ?>
                    <a href="<?= url('auth', 'login') ?>">Ingresar como Bienestar</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</header>

<?php if (!empty($flash)): ?>
    <div class="aviso aviso-<?= e($flash['tipo']) ?> t-toast" role="<?= $flash['tipo'] == 'error' ? 'alert' : 'status' ?>" data-toast>
        <div class="aviso-texto">
            <strong><?= e($flash['mensaje']) ?></strong>
            <?php if (!empty($flash['detalle'])): ?>
                <ul><?php foreach ($flash['detalle'] as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul>
            <?php endif; ?>
        </div>
        <button type="button" class="aviso-cerrar" aria-label="Cerrar mensaje" data-cerrar-toast>
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </button>
    </div>
<?php endif; ?>

<main id="contenido" class="<?= $layout == 'publico' ? 'principal-dividido' : 'principal' ?>">
