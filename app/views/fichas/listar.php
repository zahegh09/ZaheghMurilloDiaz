<?php // Vista de FICHAS: arriba se sube el archivo CSV y abajo se ven las fichas guardadas ?>
<div class="encabezado">
    <div>
        <h1>Fichas</h1>
        <p>Las fichas solo se registran cargando un archivo plano (.csv o .txt).</p>
    </div>
</div>

<div class="carga">
    <form class="panel" method="post" enctype="multipart/form-data" action="index.php?c=ficha&amp;a=cargar">
        <?= token() ?>
        <h2>Cargar CSV de fichas</h2>
        <div class="campo">
            <span class="etiqueta">Archivo .csv o .txt <span class="requerido">*</span></span>
            <label class="archivo" data-archivo data-max="2097152" data-error="archivo-error">
                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 16V4m0 0L7 9m5-5l5 5M5 20h14" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span class="archivo-nombre">Seleccionar archivo</span>
                <input type="file" name="archivo" accept=".csv,.txt,text/csv,text/plain" required aria-describedby="archivo-error">
            </label>
            <small id="archivo-error" class="requerido" role="alert"></small>
        </div>
        <div class="form-acciones">
            <button class="boton" type="submit">Cargar fichas</button>
        </div>
    </form>
</div>

<?php // Resumen de la última carga: cuántas se guardaron, cuántas no y por qué ?>
<?php if ($resumen): ?>
    <section class="panel resumen-carga" style="margin-bottom:18px" aria-live="polite">
        <h2>Resumen de la carga: <?= e($resumen['archivo']) ?></h2>
        <div class="contadores" style="margin:0">
            <div class="contador-caja ok"><strong><?= (int)$resumen['guardados'] ?></strong><span>Fichas guardadas</span></div>
            <div class="contador-caja mal"><strong><?= (int)$resumen['rechazados'] ?></strong><span>Registros rechazados</span></div>
        </div>
        <?php if (count($resumen['errores']) > 0): ?>
            <ul><?php foreach ($resumen['errores'] as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
    </section>
<?php endif; ?>

<form class="filtros" method="get" action="index.php">
    <input type="hidden" name="c" value="ficha">
    <input type="hidden" name="a" value="listar">
    <div class="filtros-fila">
        <div class="campo">
            <label for="q">Número de ficha o programa</label>
            <input type="search" id="q" name="q" value="<?= e($q) ?>">
        </div>
        <button class="boton" type="submit">Buscar</button>
    </div>
</form>

<div class="tabla-panel">
    <?php if (empty($fichas)): ?>
        <div class="vacio">
            <strong><?= $q ? 'No hay fichas con ese criterio' : 'Aún no hay fichas' ?></strong>
            <?= $q ? 'Prueba con otra búsqueda.' : 'Carga el archivo CSV para registrarlas.' ?>
        </div>
    <?php else: ?>
        <table>
            <thead><tr><th>Ficha</th><th>Programa</th><th>Nivel</th><th>Jornada</th><th>Ambiente</th><th>Aprendices</th></tr></thead>
            <tbody>
            <?php foreach ($fichas as $f): ?>
                <tr>
                    <td class="num"><strong><?= e($f['numero_ficha']) ?></strong></td>
                    <td><?= e($f['nombre_programa']) ?></td>
                    <td><?= e($f['nivel_forma'] ? $f['nivel_forma'] : '—') ?></td>
                    <td><?= e($f['nombre_jornada'] ? $f['nombre_jornada'] : '—') ?></td>
                    <td><?= e($f['nombre_ambiente'] ? $f['nombre_ambiente'] : '—') ?><?php if ($f['ubicacion']): ?><br><span class="texto-suave"><?= e($f['ubicacion']) ?></span><?php endif; ?></td>
                    <!-- Al darle clic al número se ven los aprendices de esa ficha -->
                    <td class="num"><a href="<?= url('usuario', 'listar', ['ficha' => $f['numero_ficha']]) ?>"><?= (int)$f['aprendices'] ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
