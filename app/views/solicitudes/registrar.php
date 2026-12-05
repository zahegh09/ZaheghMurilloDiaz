<?php
// INDEX: aquí el aprendiz ve los beneficios con convocatoria abierta.
// Le da "Postularme", escribe su cédula y si todo está bien se abre el formulario para subir el PDF.
?>
<div class="encabezado">
    <div>
        <h1>Beneficios disponibles</h1>
        <p>Elige el apoyo al que quieres postularte. Solo necesitas tu número de cédula.</p>
    </div>
</div>

<?php if (empty($beneficios)): ?>
    <div class="panel vacio">
        <strong>No hay convocatorias abiertas</strong>
        Bienestar al Aprendiz publicará nuevas convocatorias pronto.
    </div>
<?php else: ?>
    <div class="tarjetas">
        <?php foreach ($beneficios as $b):
            // Porcentaje de cupos ya entregados, para llenar la barrita (máximo 100%)
            $porcentaje = 100;
            if ($b['cupos'] > 0) {
                $porcentaje = round($b['seleccionados'] * 100 / $b['cupos']);
                if ($porcentaje > 100) {
                    $porcentaje = 100;
                }
            }
            // id único del campo de cédula de esta tarjeta, ej: cedula-BEN001
            $id = 'cedula-' . preg_replace('/[^A-Za-z0-9]/', '', $b['codigo']);
            // Si la cédula tuvo un error en esta tarjeta, el campo se deja abierto
            $abrir = ($abierto == $b['codigo']); ?>
            <article class="tarjeta">
                <div class="tarjeta-cabeza">
                    <div class="tarjeta-ilustracion"><img src="<?= imagenBeneficio($b['nombre_tipo']) ?>" alt="" width="132" height="96"></div>
                    <div class="tarjeta-codigo">
                        <span><?= e($b['codigo']) ?></span>
                        <?php if ((int)$b['id_estado_benef'] == Beneficio::AGOTADO): ?><span class="etiqueta-oscura mal">Cupos agotados</span><?php endif; ?>
                    </div>
                    <h2><?= e($b['nombre']) ?></h2>
                </div>
                <div class="tarjeta-cuerpo">
                    <p class="descripcion"><?= e($b['descripcion']) ?></p>
                    <div class="valor"><?= dinero($b['valor_estimado']) ?></div>
                    <div class="cifras">
                        <div class="cifra"><span>Seleccionados</span><strong><?= (int)$b['seleccionados'] ?> de <?= (int)$b['cupos'] ?></strong></div>
                        <div class="cifra"><span>Postulados</span><strong><?= (int)$b['postulados'] ?></strong></div>
                    </div>
                    <div class="barra-cupos <?= $b['disponibles'] == 0 ? 'llena' : '' ?>" role="img" aria-label="<?= $porcentaje ?>% de cupos asignados"><span style="width: <?= $porcentaje ?>%"></span></div>
                    <?php if ($b['condiciones']): ?><p class="texto-suave"><?= e($b['condiciones']) ?></p><?php endif; ?>
                    <p class="conv">Convocatoria hasta el <strong><?= fecha($b['fecha_fin_conv']) ?></strong></p>

                    <div class="tarjeta-pie">
                        <button class="boton" type="button" data-postular aria-expanded="<?= $abrir ? 'true' : 'false' ?>" aria-controls="<?= $id ?>" <?= $abrir ? 'hidden' : '' ?>>Postularme</button>
                        <form class="cedula" id="<?= $id ?>" method="post" action="index.php?c=solicitud&amp;a=validar" data-cedula <?= $abrir ? 'data-abierto' : '' ?>>
                            <?= token() ?>
                            <input type="hidden" name="codigo" value="<?= e($b['codigo']) ?>">
                            <label for="<?= $id ?>-doc">Número de cédula</label>
                            <div class="cedula-fila">
                                <input type="text" id="<?= $id ?>-doc" name="documento" inputmode="numeric" pattern="\d{5,10}"
                                       maxlength="10" autocomplete="off" required placeholder="Ej. 1001234567" <?= $abrir ? 'autofocus' : '' ?>>
                                <button class="boton" type="submit">Continuar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
