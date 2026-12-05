<?php // Formulario de postulación: solo se abre si la cédula es válida y no se ha postulado a ese beneficio ?>
<div class="encabezado">
    <div>
        <h1>Formulario de postulación</h1>
        <p><?= e($beneficio['nombre']) ?>: revisa tus datos y adjunta el documento de soporte.</p>
    </div>
</div>

<div class="dos-columnas">
    <aside class="perfil">
        <h2><?= e($aprendiz['nombre']) ?></h2>
        <dl>
            <div><dt>Documento</dt><dd class="num"><?= e($aprendiz['documento']) ?></dd></div>
            <div><dt>Programa</dt><dd><?= e($aprendiz['nombre_programa'] ?? '—') ?></dd></div>
            <div><dt>Ficha</dt><dd class="num"><?= e($aprendiz['numero_ficha'] ?? '—') ?></dd></div>
            <div><dt>Estado</dt><dd><?= e($aprendiz['estado_aprendiz'] ?? '—') ?></dd></div>
            <div><dt>Correo</dt><dd><?= e($aprendiz['correo'] ?? 'Sin registrar') ?></dd></div>
        </dl>
    </aside>

    <form class="panel" method="post" enctype="multipart/form-data" action="index.php?c=solicitud&amp;a=postular">
        <?= token() ?>
        <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
        <h2>Documentos requeridos</h2>

        <div class="documento-requerido">
            <div>
                <label class="etiqueta" for="soporte">Archivo de soporte (un solo PDF) <span class="requerido">*</span></label>
                <p>Debe incluir en un solo archivo: documento de identidad por ambas caras, certificado de matrícula,
                   recibo de servicio público y foto del aprendiz. PDF, máximo 5 MB.</p>
            </div>
            <div>
                <div class="archivo" data-archivo data-max="5242880" data-error="soporte-error">
                    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 16V4m0 0L7 9m5-5l5 5M5 20h14" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span class="archivo-nombre">Seleccionar archivo</span>
                    <input type="file" id="soporte" name="soporte" accept="application/pdf,.pdf" required aria-describedby="soporte-error">
                </div>
                <small id="soporte-error" class="requerido" role="alert"></small>
            </div>
        </div>

        <?php if ((int)$beneficio['id_estado_benef'] == Beneficio::AGOTADO): ?>
            <p class="nota" style="margin-bottom:16px"><strong>Los cupos están completos.</strong> Puedes postularte igual: quedarás en lista por si se abren cupos.</p>
        <?php endif; ?>

        <div class="form-acciones">
            <button type="submit" class="boton">Enviar postulación</button>
            <a class="boton boton-borde" href="<?= url('solicitud', 'cancelar') ?>">Cancelar</a>
        </div>
    </form>
</div>
