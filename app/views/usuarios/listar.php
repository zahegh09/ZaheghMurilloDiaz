<?php
// Lista de aprendices con buscador, filtro por beneficio y páginas.
// $base guarda los filtros que ya escogieron para no perderlos al cambiar de página o de filtro.
$base = [];
if ($filtros['q'] != '') {
    $base['q'] = $filtros['q'];
}
if ($filtros['ficha'] != '') {
    $base['ficha'] = $filtros['ficha'];
}
$conBeneficio = $base;
$conBeneficio['beneficio'] = 'con';
$sinBeneficio = $base;
$sinBeneficio['beneficio'] = 'sin';
?>
<div class="encabezado">
    <div>
        <h1>Aprendices</h1>
        <p>Consulta su estado y beneficio actual.</p>
    </div>
</div>

<form class="filtros" method="get" action="index.php">
    <input type="hidden" name="c" value="usuario">
    <input type="hidden" name="a" value="listar">
    <?php if ($filtros['beneficio'] != ''): ?><input type="hidden" name="beneficio" value="<?= e($filtros['beneficio']) ?>"><?php endif; ?>
    <div class="filtros-fila">
        <div class="campo">
            <label for="q">Documento o nombre</label>
            <input type="search" id="q" name="q" value="<?= e($filtros['q']) ?>">
        </div>
        <div class="campo">
            <label for="ficha">Ficha</label>
            <input type="text" id="ficha" name="ficha" inputmode="numeric" maxlength="7" value="<?= e($filtros['ficha']) ?>">
        </div>
        <button class="boton" type="submit">Buscar</button>
    </div>
    <div class="pildoras" aria-label="Filtrar por beneficio">
        <a class="pildora <?= $filtros['beneficio'] == '' ? 'activo' : '' ?>" href="<?= url('usuario', 'listar', $base) ?>">Todos</a>
        <a class="pildora <?= $filtros['beneficio'] == 'con' ? 'activo' : '' ?>" href="<?= url('usuario', 'listar', $conBeneficio) ?>">Beneficiados</a>
        <a class="pildora <?= $filtros['beneficio'] == 'sin' ? 'activo' : '' ?>" href="<?= url('usuario', 'listar', $sinBeneficio) ?>">No beneficiados</a>
    </div>
</form>

<div class="tabla-panel">
    <?php if (empty($usuarios)): ?>
        <div class="vacio">
            <strong>No hay resultados</strong>
            <?= ($filtros['q'] != '' || $filtros['ficha'] != '' || $filtros['beneficio'] != '') ? 'Prueba con otros filtros.' : 'Aún no hay aprendices registrados.' ?>
        </div>
    <?php else: ?>
        <table>
            <thead>
            <tr><th>Aprendiz</th><th>Programa</th><th>Ficha</th><th>Estado</th><th>Beneficio</th><th>Acción</th></tr>
            </thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td class="celda-persona">
                        <strong><?= e($u['nombre']) ?></strong>
                        <span><?= e($u['tipo_documento'] ? $u['tipo_documento'] . ' ' : '') ?><?= e($u['documento']) ?></span>
                    </td>
                    <td><?= e($u['nombre_programa'] ? $u['nombre_programa'] : '—') ?></td>
                    <td class="num"><?= e($u['numero_ficha'] ? $u['numero_ficha'] : '—') ?></td>
                    <td><?= etiquetaEstado($u['estado_aprendiz']) ?></td>
                    <td>
                        <?php if ($u['beneficio_activo']): ?>
                            <?= e($u['beneficio_activo']) ?>
                        <?php else: ?>
                            <span class="texto-suave">Sin beneficio</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="acciones-celda">
                            <a class="boton boton-borde boton-chico" href="<?= url('usuario', 'editar', ['documento' => $u['documento']]) ?>">Editar</a>
                            <!-- data-confirmar hace que salga la pregunta "¿Eliminar...?" antes de borrar -->
                            <form method="post" action="index.php?c=usuario&amp;a=eliminar" data-confirmar="¿Eliminar a <?= e($u['nombre']) ?>? Esta acción no se puede deshacer.">
                                <?= token() ?>
                                <input type="hidden" name="documento" value="<?= (int)$u['documento'] ?>">
                                <button class="boton boton-peligro boton-chico" type="submit">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if ($total > 0): ?>
    <?php
    // Filtros que se mandan en los enlaces de las páginas
    $enlace = $base;
    if ($filtros['beneficio'] != '') {
        $enlace['beneficio'] = $filtros['beneficio'];
    }
    ?>
    <div class="paginacion">
        <span>Mostrando <?= $desde ?> a <?= $hasta ?> de <?= $total ?> aprendices</span>
        <?php if ($paginas > 1): ?>
            <nav aria-label="Paginación">
                <?php if ($pagina > 1): $enlace['pagina'] = $pagina - 1; ?>
                    <a href="<?= url('usuario', 'listar', $enlace) ?>">Anterior</a>
                <?php else: ?>
                    <span class="inactivo">Anterior</span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $paginas; $i++): $enlace['pagina'] = $i; ?>
                    <?php if ($i == $pagina): ?>
                        <span class="actual" aria-current="page"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= url('usuario', 'listar', $enlace) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($pagina < $paginas): $enlace['pagina'] = $pagina + 1; ?>
                    <a href="<?= url('usuario', 'listar', $enlace) ?>">Siguiente</a>
                <?php else: ?>
                    <span class="inactivo">Siguiente</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
<?php endif; ?>
