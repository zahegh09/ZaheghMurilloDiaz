<?php
// Formulario para editar un aprendiz (o alguien de Bienestar).
// $datos tiene lo que se muestra en los campos: lo de la base de datos o lo que escribieron si hubo errores.
$rolActual = isset($datos['id_rol']) ? (int)$datos['id_rol'] : Usuario::ROL_APRENDIZ;
$tipoDocActual = isset($datos['id_tipo_doc']) ? (int)$datos['id_tipo_doc'] : 0;
$estadoActual = isset($datos['id_estado_aprendiz']) ? (int)$datos['id_estado_aprendiz'] : 1;
$fichaActual = isset($datos['numero_ficha']) ? (int)$datos['numero_ficha'] : 0;
?>
<div class="encabezado">
    <div>
        <h1>Editar usuario</h1>
        <p><?= e($usuario['nombre']) ?> · <?= e($usuario['documento']) ?></p>
    </div>
    <a class="enlace" href="<?= url('usuario', 'listar') ?>">Volver al listado</a>
</div>

<form class="panel" method="post" action="index.php?c=usuario&amp;a=guardar" novalidate>
    <?= token() ?>
    <!-- Documento del usuario que estamos editando -->
    <input type="hidden" name="original" value="<?= (int)$usuario['documento'] ?>">

    <fieldset>
        <legend>Datos personales</legend>
        <div class="rejilla-form">
            <div class="campo">
                <label for="id_tipo_doc">Tipo de documento</label>
                <select id="id_tipo_doc" name="id_tipo_doc">
                    <option value="">Sin especificar</option>
                    <?php foreach ($tiposDoc as $t): ?>
                        <option value="<?= $t['id_tipo_doc'] ?>" <?= $tipoDocActual == $t['id_tipo_doc'] ? 'selected' : '' ?>><?= e($t['nombre_tipo']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo">
                <label for="documento">Número de documento</label>
                <input type="text" id="documento" name="documento" value="<?= e($usuario['documento']) ?>" readonly>
                <small>El documento identifica al usuario y no se puede cambiar.</small>
            </div>
            <div class="campo ancho">
                <label for="nombre">Nombre completo <span class="requerido">*</span></label>
                <input type="text" id="nombre" name="nombre" maxlength="100" value="<?= e(isset($datos['nombre']) ? $datos['nombre'] : '') ?>" required>
            </div>
            <div class="campo">
                <label for="correo">Correo</label>
                <input type="email" id="correo" name="correo" maxlength="100" value="<?= e(isset($datos['correo']) ? $datos['correo'] : '') ?>">
            </div>
            <div class="campo">
                <label for="tel_apre">Teléfono</label>
                <input type="tel" id="tel_apre" name="tel_apre" maxlength="20" value="<?= e(isset($datos['tel_apre']) ? $datos['tel_apre'] : '') ?>">
            </div>
        </div>
    </fieldset>

    <hr class="separador">

    <fieldset>
        <legend>Rol y formación</legend>
        <div class="rejilla-form">
            <div class="campo">
                <label for="id_rol">Rol <span class="requerido">*</span></label>
                <select id="id_rol" name="id_rol" data-rol>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['id_rol'] ?>" <?= $rolActual == $r['id_rol'] ? 'selected' : '' ?>><?= e($r['nombre_rol']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!-- Estos dos campos solo se muestran si el rol es Aprendiz -->
            <div class="campo" data-solo-aprendiz>
                <label for="id_estado_aprendiz">Estado del aprendiz <span class="requerido">*</span></label>
                <select id="id_estado_aprendiz" name="id_estado_aprendiz">
                    <?php foreach ($estados as $es): ?>
                        <option value="<?= $es['id_estado_aprendiz'] ?>" <?= $estadoActual == $es['id_estado_aprendiz'] ? 'selected' : '' ?>><?= e($es['nombre_estado']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo ancho" data-solo-aprendiz>
                <label for="numero_ficha">Ficha <span class="requerido">*</span></label>
                <select id="numero_ficha" name="numero_ficha">
                    <option value="">Selecciona la ficha</option>
                    <?php foreach ($fichas as $f): ?>
                        <option value="<?= $f['numero_ficha'] ?>" <?= $fichaActual == $f['numero_ficha'] ? 'selected' : '' ?>><?= e($f['numero_ficha'] . ' · ' . $f['nombre_programa']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($fichas)): ?><small>No hay fichas. Cárgalas primero en <a href="<?= url('ficha', 'listar') ?>">Fichas</a> con el archivo CSV.</small><?php endif; ?>
            </div>
            <div class="campo ancho">
                <label for="contrasena">Nueva contraseña <small>(opcional)</small></label>
                <input type="password" id="contrasena" name="contrasena" minlength="6" autocomplete="new-password">
                <small>Déjala vacía para no cambiarla. Solo la usa el personal de Bienestar para ingresar.</small>
            </div>
        </div>
    </fieldset>

    <div class="form-acciones">
        <button class="boton" type="submit">Guardar cambios</button>
        <a class="boton boton-borde" href="<?= url('usuario', 'listar') ?>">Cancelar</a>
    </div>
</form>
