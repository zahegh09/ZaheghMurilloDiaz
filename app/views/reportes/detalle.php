<?php
// Reporte de un beneficio: los aprendices que se postularon en esta convocatoria y su resultado.
// Enlace para descargar el CSV con los mismos filtros que se están viendo
$enlaceCsv = ['codigo' => $beneficio['codigo']];
if ($resultado != '') {
    $enlaceCsv['resultado'] = $resultado;
}
if ($q != '') {
    $enlaceCsv['q'] = $q;
}
$filtrosResultado = ['' => 'Todos', 'beneficiado' => 'Beneficiados', 'no' => 'No beneficiados', 'pendiente' => 'Pendientes'];
?>
<div class="encabezado">
    <div>
        <h1>Reporte de <?= e($beneficio['nombre']) ?></h1>
        <p>Aprendices que se postularon desde el <?= fecha($beneficio['fecha_inicio_conv']) ?> y su resultado.</p>
    </div>
    <div class="encabezado-acciones">
        <a class="enlace" href="<?= url('reporte') ?>">Volver a todos los beneficios</a>
        <a class="boton" href="<?= url('reporte', 'descargar', $enlaceCsv) ?>">Descargar CSV</a>
    </div>
</div>

<div class="pildoras" style="margin-bottom:18px">
    <?php foreach ($beneficios as $b): ?>
        <a class="pildora <?= $b['codigo'] == $beneficio['codigo'] ? 'activo' : '' ?>" href="<?= url('reporte', 'detalle', ['codigo' => $b['codigo']]) ?>"><?= e($b['nombre']) ?></a>
    <?php endforeach; ?>
</div>

<div class="contadores">
    <div class="contador-caja"><strong><?= $resumen['postulados'] ?></strong><span>Postulados</span></div>
    <div class="contador-caja ok"><strong><?= $resumen['beneficiados'] ?></strong><span>Beneficiados</span></div>
    <div class="contador-caja mal"><strong><?= $resumen['no'] ?></strong><span>No beneficiados</span></div>
</div>

<form class="filtros" method="get" action="index.php">
    <input type="hidden" name="c" value="reporte">
    <input type="hidden" name="a" value="detalle">
    <input type="hidden" name="codigo" value="<?= e($beneficio['codigo']) ?>">
    <?php if ($resultado != ''): ?><input type="hidden" name="resultado" value="<?= e($resultado) ?>"><?php endif; ?>
    <div class="filtros-fila">
        <div class="campo">
            <label for="q">Documento o nombre</label>
            <input type="search" id="q" name="q" value="<?= e($q) ?>">
        </div>
        <div class="pildoras" style="margin:0">
            <?php foreach ($filtrosResultado as $valor => $texto):
                $enlace = ['codigo' => $beneficio['codigo']];
                if ($valor != '') { $enlace['resultado'] = $valor; }
                if ($q != '') { $enlace['q'] = $q; } ?>
                <a class="pildora <?= $resultado == $valor ? 'activo' : '' ?>" href="<?= url('reporte', 'detalle', $enlace) ?>"><?= $texto ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</form>

<div class="tabla-panel">
    <?php if (empty($filas)): ?>
        <div class="vacio"><strong>Sin postulaciones</strong>No hay aprendices con este filtro.</div>
    <?php else: ?>
        <table>
            <thead><tr><th>Documento</th><th>Nombre</th><th>Programa</th><th>Ficha</th><th>Postulación</th><th>Resultado</th></tr></thead>
            <tbody>
            <?php foreach ($filas as $f):
                // Color de la etiqueta según el resultado
                $color = 'info';
                if ($f['resultado'] == 'Beneficiado') { $color = 'ok'; }
                if ($f['resultado'] == 'No beneficiado') { $color = 'mal'; } ?>
                <tr>
                    <td class="num"><?= e($f['documento']) ?></td>
                    <td><?= e($f['aprendiz']) ?></td>
                    <td><?= e($f['nombre_programa'] ?? '—') ?></td>
                    <td class="num"><?= e($f['numero_ficha'] ?? '—') ?></td>
                    <td class="num"><?= fecha($f['fecha_inicio']) ?></td>
                    <td><span class="etiqueta-estado estado-<?= $color ?>"><?= $f['resultado'] ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
