<?php
// Aquí Bienestar revisa una postulación: ve los datos del aprendiz, el PDF y decide si aprueba o niega.
$pendiente = ($p['id_estado_postulacion'] == Postulacion::PENDIENTE);

// Antes de mostrar el botón Aprobar revisamos si hay algo que no deje aprobar.
// Esto es solo para avisar; las validaciones de verdad se hacen otra vez al guardar (Asignacion::asignar).
$bloqueos = [];
if ($p['id_estado_aprendiz'] != Usuario::EN_FORMACION) {
    $estadoAprendiz = $p['estado_aprendiz'] ? $p['estado_aprendiz'] : 'sin estado';
    $bloqueos[] = 'El aprendiz está "' . $estadoAprendiz . '". Solo se aprueba a aprendices En formación.';
}
if ($beneficio['disponibles'] <= 0) {
    $bloqueos[] = 'No quedan cupos en ' . $beneficio['nombre'] . '. Amplía los cupos en Beneficios o niega la postulación.';
}
if ($beneficio['id_estado_benef'] == Beneficio::INACTIVO) {
    $bloqueos[] = 'El beneficio está inactivo.';
}
?>
<div class="encabezado">
    <div>
        <h1>Postulación #<?= (int)$p['id_postulacion'] ?></h1>
        <p><?= e($p['aprendiz']) ?> se postuló a <?= e($p['beneficio']) ?> el <?= fecha($p['fecha_inicio']) ?>.</p>
    </div>
    <div class="encabezado-acciones">
        <?= etiquetaEstado($p['nombre_estado']) ?>
        <a class="enlace" href="<?= url('postulacion', $pendiente ? 'listar' : 'historial') ?>">Volver a postulaciones</a>
    </div>
</div>

<div class="dos-columnas">
    <aside class="perfil">
        <h2><?= e($p['aprendiz']) ?></h2>
        <dl>
            <div><dt>Documento</dt><dd class="num"><?= e($p['documento']) ?></dd></div>
            <div><dt>Programa</dt><dd><?= e($p['nombre_programa'] ?? '—') ?></dd></div>
            <div><dt>Ficha</dt><dd class="num"><?= e($p['numero_ficha'] ?? '—') ?></dd></div>
            <div><dt>Estado</dt><dd><?= e($p['estado_aprendiz'] ?? '—') ?></dd></div>
            <div><dt>Correo</dt><dd><?= e($p['correo'] ?? 'Sin registrar') ?></dd></div>
            <div><dt>Beneficio activo</dt><dd><?= $activa ? e($activa['beneficio']) . ' desde ' . fecha($activa['fecha_inicio']) : 'Ninguno' ?></dd></div>
        </dl>
    </aside>

    <div>
        <section class="panel">
            <h2><?= e($beneficio['nombre']) ?></h2>
            <dl class="datos-lista">
                <div><dt>Valor</dt><dd class="num"><?= dinero($beneficio['valor_estimado']) ?></dd></div>
                <div><dt>Cupos disponibles</dt><dd class="num"><?= $beneficio['disponibles'] ?> de <?= (int)$beneficio['cupos'] ?></dd></div>
                <div><dt>Convocatoria</dt><dd class="num"><?= fecha($beneficio['fecha_inicio_conv']) ?> al <?= fecha($beneficio['fecha_fin_conv']) ?></dd></div>
                <div><dt>Condiciones</dt><dd><?= e($beneficio['condiciones'] ?? '—') ?></dd></div>
            </dl>
        </section>

        <section class="panel">
            <div class="seguimiento-cabeza" style="margin-bottom:12px">
                <h2>Soporte adjunto</h2>
                <a class="boton boton-borde boton-chico" target="_blank" rel="noopener" href="<?= url('postulacion', 'archivo', ['id' => $p['id_postulacion']]) ?>">Abrir PDF en otra pestaña</a>
            </div>
            <iframe class="pdf-visor" src="<?= url('postulacion', 'archivo', ['id' => $p['id_postulacion']]) ?>" title="Soporte PDF de <?= e($p['aprendiz']) ?>"></iframe>
        </section>

        <?php if (!$pendiente): ?>
            <!-- Si ya fue revisada solo mostramos qué se decidió -->
            <section class="panel">
                <h2>Decisión</h2>
                <dl class="datos-lista">
                    <div><dt>Resultado</dt><dd><?= e($p['nombre_estado']) ?></dd></div>
                    <div><dt>Evaluó</dt><dd><?= e($p['evaluador'] ?? '—') ?></dd></div>
                    <div><dt>Fecha</dt><dd class="num"><?= fecha($p['fecha_evaluacion'], true) ?></dd></div>
                    <div><dt>Observación</dt><dd><?= e($p['observacion'] ?? '—') ?></dd></div>
                </dl>
            </section>
        <?php else: ?>
            <?php if (count($bloqueos) > 0): ?>
                <div class="nota mal" style="margin-top:18px">
                    <strong>No se puede aprobar:</strong>
                    <ul style="margin:6px 0 0;padding-left:18px"><?php foreach ($bloqueos as $b): ?><li><?= e($b) ?></li><?php endforeach; ?></ul>
                </div>
            <?php elseif ($activa): ?>
                <p class="nota" style="margin-top:18px"><strong>Atención:</strong> al aprobar, el beneficio activo <?= e($activa['beneficio']) ?> se finalizará hoy y quedará en el historial (solo se puede tener un beneficio activo).</p>
            <?php endif; ?>

            <!-- Si está pendiente salen los dos formularios: aprobar y negar -->
            <div class="decision" style="margin-top:18px">
                <form class="panel" method="post" action="index.php?c=postulacion&amp;a=aprobar">
                    <?= token() ?>
                    <input type="hidden" name="id" value="<?= (int)$p['id_postulacion'] ?>">
                    <h2>Aprobar y asignar</h2>
                    <div class="campo">
                        <label for="fecha_fin">Activo hasta <small>(opcional)</small></label>
                        <input type="date" id="fecha_fin" name="fecha_fin" min="<?= date('Y-m-d') ?>">
                        <small>Al llegar esta fecha el beneficio se finaliza solo.</small>
                    </div>
                    <div class="campo">
                        <label for="obs_aprobar">Observación</label>
                        <textarea id="obs_aprobar" name="observacion" maxlength="255" placeholder="Ej. Documentos completos"></textarea>
                    </div>
                    <button class="boton boton-exito boton-bloque" type="submit" <?= count($bloqueos) > 0 ? 'disabled' : '' ?>>Aprobar postulación</button>
                </form>

                <form class="panel" method="post" action="index.php?c=postulacion&amp;a=negar" data-confirmar="¿Negar la postulación de <?= e($p['aprendiz']) ?>?">
                    <?= token() ?>
                    <input type="hidden" name="id" value="<?= (int)$p['id_postulacion'] ?>">
                    <h2>Negar</h2>
                    <div class="campo">
                        <label for="obs_negar">Motivo <span class="requerido">*</span></label>
                        <textarea id="obs_negar" name="observacion" maxlength="255" required placeholder="Ej. El soporte no incluye el certificado de matrícula"></textarea>
                        <small>El motivo queda guardado y se ve en Aprobados y negados.</small>
                    </div>
                    <button class="boton boton-peligro boton-bloque" type="submit">Negar postulación</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>
