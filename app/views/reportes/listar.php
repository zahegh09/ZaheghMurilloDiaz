<?php // Reportes: una tarjeta por beneficio con cuántos se postularon, cuántos se beneficiaron y cuántos no ?>
<div class="encabezado">
    <div>
        <h1>Reportes de beneficios</h1>
        <p>Resumen de la convocatoria actual. Entra a un beneficio para ver quiénes se postularon.</p>
    </div>
</div>

<?php if (empty($beneficios)): ?>
    <div class="panel vacio"><strong>No hay beneficios</strong>Crea beneficios para ver sus reportes.</div>
<?php else: ?>
    <div class="tarjetas">
        <?php foreach ($beneficios as $b): $r = $b['resumen']; ?>
            <article class="tarjeta">
                <div class="tarjeta-cabeza">
                    <div class="tarjeta-ilustracion"><img src="<?= imagenBeneficio($b['nombre_tipo']) ?>" alt="" width="132" height="96"></div>
                    <h2><?= e($b['nombre']) ?></h2>
                </div>
                <div class="tarjeta-cuerpo">
                    <div class="filas-resumen">
                        <div><span>Cupos</span><strong><?= (int)$b['cupos'] ?></strong></div>
                        <div><span>Postulados</span><strong><?= $r['postulados'] ?></strong></div>
                        <div class="ok"><span>Beneficiados</span><strong><?= $r['beneficiados'] ?></strong></div>
                        <div class="mal"><span>No beneficiados</span><strong><?= $r['no'] ?></strong></div>
                        <?php if ($r['pendientes'] > 0): ?><div><span>Pendientes por evaluar</span><strong><?= $r['pendientes'] ?></strong></div><?php endif; ?>
                    </div>
                    <div class="tarjeta-pie">
                        <a class="boton" href="<?= url('reporte', 'detalle', ['codigo' => $b['codigo']]) ?>">Ver reporte</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
