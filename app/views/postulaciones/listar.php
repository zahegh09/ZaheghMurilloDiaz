<?php
// Esta misma vista sirve para las dos pantallas de postulaciones:
// - Postulaciones vigentes ($modo = 'vigentes'): las pendientes, para aprobar o negar.
// - Aprobados y negados ($modo = 'historial'): las que ya se revisaron.
$esHistorial = ($modo == 'historial');
$accion = $esHistorial ? 'historial' : 'listar';

// Enlaces de los filtros Aprobados / Negados sin perder la búsqueda
$filtrosHistorial = ['' => 'Aprobados y negados', 'aprobada' => 'Aprobados', 'negada' => 'Negados'];
?>
<div class="encabezado">
    <div>
        <h1><?= $esHistorial ? 'Postulaciones aprobadas y negadas' : 'Postulaciones vigentes' ?></h1>
        <p><?= $esHistorial ? 'Todas las postulaciones aprobadas o negadas, con quién y cuándo se decidió.' : 'Revisa el soporte de cada aprendiz y aprueba o niega. Se atienden por orden de llegada.' ?></p>
    </div>
</div>

<form class="filtros" method="get" action="index.php">
    <input type="hidden" name="c" value="postulacion">
    <input type="hidden" name="a" value="<?= $accion ?>">
    <?php if ($esHistorial && $estado != ''): ?><input type="hidden" name="estado" value="<?= e($estado) ?>"><?php endif; ?>
    <div class="filtros-fila">
        <div class="campo">
            <label for="q">Documento o nombre</label>
            <input type="search" id="q" name="q" value="<?= e($q) ?>">
        </div>
        <div class="campo">
            <label for="beneficio">Beneficio</label>
            <select id="beneficio" name="beneficio">
                <option value="">Todos los beneficios</option>
                <?php foreach ($beneficios as $b): ?>
                    <option value="<?= e($b['codigo']) ?>" <?= $beneficio == $b['codigo'] ? 'selected' : '' ?>><?= e($b['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="boton" type="submit">Buscar</button>
    </div>
    <?php if ($esHistorial): ?>
        <div class="pildoras">
            <?php foreach ($filtrosHistorial as $valor => $texto):
                $enlace = [];
                if ($valor != '') { $enlace['estado'] = $valor; }
                if ($q != '') { $enlace['q'] = $q; }
                if ($beneficio != '') { $enlace['beneficio'] = $beneficio; } ?>
                <a class="pildora <?= $estado == $valor ? 'activo' : '' ?>" href="<?= url('postulacion', 'historial', $enlace) ?>"><?= $texto ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</form>

<?php // En vigentes mostramos arriba cuántos cupos quedan y cuántas faltan por revisar de cada beneficio ?>
<?php if (!$esHistorial): ?>
    <div class="tarjetas" style="margin-top:18px">
        <?php foreach ($beneficios as $b): if ($b['id_estado_benef'] == Beneficio::INACTIVO) { continue; } ?>
            <div class="panel" style="padding:16px 18px">
                <div class="tarjeta-codigo" style="color:var(--texto-2)"><span><?= e($b['nombre']) ?></span><?= etiquetaEstado($b['nombre_estado']) ?></div>
                <div class="cifras" style="margin-top:10px">
                    <div class="cifra"><span>Cupos disponibles</span><strong><?= $b['disponibles'] ?> de <?= (int)$b['cupos'] ?></strong></div>
                    <div class="cifra"><span>Por evaluar</span><strong><?= (int)$b['pendientes'] ?></strong></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="tabla-panel" style="margin-top:18px">
    <?php if (empty($postulaciones)): ?>
        <div class="vacio">
            <strong><?= $esHistorial ? 'No hay postulaciones evaluadas' : 'No hay postulaciones pendientes' ?></strong>
            <?= ($q || $beneficio) ? 'Prueba con otros filtros.' : ($esHistorial ? 'Cuando apruebes o niegues una postulación aparecerá aquí.' : 'Las nuevas postulaciones de los aprendices aparecerán aquí.') ?>
        </div>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>#</th>
                <th>Aprendiz</th>
                <th>Programa y ficha</th>
                <th>Beneficio</th>
                <th>Postulación</th>
                <?php if ($esHistorial): ?>
                    <th>Resultado</th><th>Evaluó</th><th>Observación</th>
                <?php else: ?>
                    <th>Estado aprendiz</th><th>Acción</th>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($postulaciones as $p): ?>
                <tr>
                    <td class="num"><?= (int)$p['id_postulacion'] ?></td>
                    <td class="celda-persona"><strong><?= e($p['aprendiz']) ?></strong><span><?= e($p['documento']) ?></span></td>
                    <td><?= e($p['nombre_programa'] ?? '—') ?><br><span class="texto-suave num"><?= e($p['numero_ficha'] ?? '') ?></span></td>
                    <td><?= e($p['beneficio']) ?></td>
                    <td class="num"><?= fecha($p['fecha_inicio']) ?></td>
                    <?php if ($esHistorial): ?>
                        <td><?= etiquetaEstado($p['nombre_estado']) ?></td>
                        <td><?= e($p['evaluador'] ?? '—') ?><br><span class="texto-suave num"><?= fecha($p['fecha_evaluacion'], true) ?></span></td>
                        <td class="texto-suave"><?= e($p['observacion'] ?? '') ?></td>
                    <?php else: ?>
                        <td><?= etiquetaEstado($p['estado_aprendiz']) ?></td>
                        <td><a class="boton boton-borde boton-chico" href="<?= url('postulacion', 'evaluar', ['id' => $p['id_postulacion']]) ?>">Revisar</a></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
