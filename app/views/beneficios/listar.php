<?php // Vista de BENEFICIOS: una tarjeta por cada beneficio con sus cupos, valor y convocatoria ?>
<div class="encabezado">
    <div>
        <h1>Beneficios</h1>
        <p>Cupos y valor de cada apoyo que otorga el SENA.</p>
    </div>
    <a class="boton boton-grande" href="<?= url('beneficio', 'crear') ?>">Nuevo beneficio</a>
</div>

<?php if (empty($beneficios)): ?>
    <div class="panel vacio"><strong>No hay beneficios registrados</strong>Crea el primero con el botón de arriba.</div>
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
            $estado = (int)$b['id_estado_benef']; ?>
            <article class="tarjeta">
                <div class="tarjeta-cabeza">
                    <div class="tarjeta-ilustracion"><img src="<?= imagenBeneficio($b['nombre_tipo']) ?>" alt="" width="132" height="96"></div>
                    <div class="tarjeta-codigo">
                        <span><?= e($b['codigo']) ?><?= $b['nombre_tipo'] ? ' · ' . e($b['nombre_tipo']) : '' ?></span>
                        <span class="etiqueta-oscura <?= $estado != Beneficio::DISPONIBLE ? 'mal' : '' ?>"><?= e($b['nombre_estado']) ?></span>
                    </div>
                    <h2><?= e($b['nombre']) ?></h2>
                </div>
                <div class="tarjeta-cuerpo">
                    <p class="descripcion"><?= e($b['descripcion'] ? $b['descripcion'] : 'Sin descripción') ?></p>
                    <div class="valor"><?= dinero($b['valor_estimado']) ?></div>
                    <div class="cifras">
                        <div class="cifra"><span>Seleccionados</span><strong><?= (int)$b['seleccionados'] ?> de <?= (int)$b['cupos'] ?></strong></div>
                        <div class="cifra"><span>Postulados</span><strong><?= (int)$b['postulados'] ?></strong></div>
                    </div>
                    <div class="barra-cupos <?= $b['disponibles'] == 0 ? 'llena' : '' ?>" role="img" aria-label="<?= $porcentaje ?>% de cupos asignados"><span style="width: <?= $porcentaje ?>%"></span></div>
                    <p class="conv">
                        Convocatoria <?= $b['convocatoria_abierta'] ? '<strong>abierta</strong>' : 'cerrada' ?>:
                        <span class="num"><?= fecha($b['fecha_inicio_conv']) ?> al <?= fecha($b['fecha_fin_conv']) ?></span>
                    </p>
                    <div class="tarjeta-pie">
                        <a class="boton boton-borde" href="<?= url('beneficio', 'editar', ['codigo' => $b['codigo']]) ?>">Editar</a>
                        <form method="post" action="index.php?c=beneficio&amp;a=eliminar" data-confirmar="¿Eliminar el beneficio <?= e($b['nombre']) ?>?">
                            <?= token() ?>
                            <input type="hidden" name="codigo" value="<?= e($b['codigo']) ?>">
                            <button class="enlace" type="submit" style="color:var(--mal-texto);width:100%;padding:6px">Eliminar</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
