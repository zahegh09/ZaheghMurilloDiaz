<?php
// Formulario de beneficios. Sirve para crear (si $beneficio es null) y para editar.
$editando = ($beneficio != null);

// Valores que van en cada campo: lo de la base de datos o lo que escribieron si hubo errores
$campos = ['codigo', 'nombre', 'descripcion', 'condiciones', 'cupos', 'valor_estimado', 'fecha_inicio_conv', 'fecha_fin_conv'];
$v = [];
foreach ($campos as $campo) {
    $v[$campo] = isset($datos[$campo]) ? e($datos[$campo]) : '';
}
// El valor se muestra sin decimales (150000.00 queda 150000) para que al guardar no se dañe el número
if (isset($datos['valor_estimado']) && is_numeric($datos['valor_estimado'])) {
    $v['valor_estimado'] = (int)$datos['valor_estimado'];
}
$tipoActual = isset($datos['id_tip_beneficio']) ? (int)$datos['id_tip_beneficio'] : 0;
$estadoActual = isset($datos['id_estado_benef']) ? (int)$datos['id_estado_benef'] : 1;
?>
<div class="encabezado">
    <div>
        <h1><?= $editando ? 'Editar beneficio' : 'Nuevo beneficio' ?></h1>
        <p><?= $editando ? e($beneficio['codigo']) . ' · ' . (int)$beneficio['seleccionados'] . ' seleccionados en la convocatoria actual' : 'Define los cupos, el valor y las fechas de la convocatoria.' ?></p>
    </div>
    <a class="enlace" href="<?= url('beneficio') ?>">Volver a beneficios</a>
</div>

<form class="panel" method="post" action="index.php?c=beneficio&amp;a=guardar" novalidate>
    <?= token() ?>
    <input type="hidden" name="original" value="<?= $editando ? e($beneficio['codigo']) : '' ?>">

    <fieldset>
        <legend>Información del beneficio</legend>
        <div class="rejilla-form">
            <div class="campo">
                <label for="codigo">Código <span class="requerido">*</span></label>
                <input type="text" id="codigo" name="codigo" maxlength="10" value="<?= $v['codigo'] ?>" placeholder="BEN004" <?= $editando ? 'readonly' : 'required' ?>>
            </div>
            <div class="campo">
                <label for="nombre">Nombre <span class="requerido">*</span></label>
                <input type="text" id="nombre" name="nombre" maxlength="100" value="<?= $v['nombre'] ?>" required>
            </div>
            <div class="campo">
                <label for="id_tip_beneficio">Tipo de beneficio</label>
                <select id="id_tip_beneficio" name="id_tip_beneficio">
                    <option value="">Sin tipo</option>
                    <?php foreach ($tipos as $t): ?>
                        <option value="<?= $t['id_tip_beneficio'] ?>" <?= $tipoActual == $t['id_tip_beneficio'] ? 'selected' : '' ?>><?= e($t['nombre_tipo']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo">
                <label for="id_estado_benef">Estado <span class="requerido">*</span></label>
                <select id="id_estado_benef" name="id_estado_benef">
                    <?php foreach ($estados as $es): ?>
                        <option value="<?= $es['id_estado_benef'] ?>" <?= $estadoActual == $es['id_estado_benef'] ? 'selected' : '' ?>><?= e($es['nombre_estado']) ?></option>
                    <?php endforeach; ?>
                </select>
                <small>Disponible y Agotado cambian solos según los cupos. Inactivo cierra el beneficio.</small>
            </div>
            <div class="campo ancho">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion"><?= $v['descripcion'] ?></textarea>
            </div>
            <div class="campo ancho">
                <label for="condiciones">Condiciones</label>
                <textarea id="condiciones" name="condiciones" placeholder="Ej. Aprendiz en formación que viva a más de 2 km del centro."><?= $v['condiciones'] ?></textarea>
            </div>
        </div>
    </fieldset>

    <hr class="separador">

    <fieldset>
        <legend>Cupos, valor y convocatoria</legend>
        <div class="rejilla-form">
            <div class="campo">
                <label for="cupos">Cupos <span class="requerido">*</span></label>
                <input type="number" id="cupos" name="cupos" min="0" step="1" value="<?= $v['cupos'] ?>" required>
            </div>
            <div class="campo">
                <label for="valor_estimado">Valor por aprendiz (COP) <span class="requerido">*</span></label>
                <input type="number" id="valor_estimado" name="valor_estimado" min="0" step="1" value="<?= $v['valor_estimado'] ?>" required>
            </div>
            <div class="campo">
                <label for="fecha_inicio_conv">Inicio de convocatoria <span class="requerido">*</span></label>
                <input type="date" id="fecha_inicio_conv" name="fecha_inicio_conv" value="<?= $v['fecha_inicio_conv'] ?>" required>
            </div>
            <div class="campo">
                <label for="fecha_fin_conv">Fin de convocatoria <span class="requerido">*</span></label>
                <input type="date" id="fecha_fin_conv" name="fecha_fin_conv" value="<?= $v['fecha_fin_conv'] ?>" required>
            </div>
        </div>
        <?php if ($editando): ?>
            <p class="nota"><strong>Abrir una nueva convocatoria:</strong> cambia la fecha de inicio a una fecha nueva y define los cupos.
                Los cupos usados en convocatorias anteriores no se cuentan, y los beneficios ya finalizados no devuelven cupos.</p>
        <?php endif; ?>
    </fieldset>

    <div class="form-acciones" style="margin-top:20px">
        <button class="boton" type="submit"><?= $editando ? 'Guardar cambios' : 'Crear beneficio' ?></button>
        <a class="boton boton-borde" href="<?= url('beneficio') ?>">Cancelar</a>
    </div>
</form>
