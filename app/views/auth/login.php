<?php // Login: solo el personal de Bienestar entra con su documento y contraseña ?>
<section class="portada">
    <h1>Tu apoyo para seguir en formación</h1>
    <p>Gestiona aprendices, fichas, beneficios y postulaciones desde un solo lugar.</p>
    <div class="portada-ilustracion">
        <img src="img/aprendiz.svg" alt="" width="420" height="340">
    </div>
    <div class="chips" aria-label="Tipos de beneficio">
        <span>Transporte</span><span>Alimentación</span><span>Kit tecnológico</span><span>Sostenimiento</span>
    </div>
</section>

<section class="acceso">
    <div class="acceso-caja">
        <h2>Iniciar sesión</h2>
        <p>Acceso para el personal de Bienestar al Aprendiz.</p>
        <form method="post" action="index.php?c=auth&amp;a=login">
            <?= token() ?>
            <div class="campo">
                <label for="documento">Documento</label>
                <input type="text" id="documento" name="documento" inputmode="numeric" autocomplete="username" required autofocus>
            </div>
            <div class="campo">
                <label for="contrasena">Contraseña</label>
                <input type="password" id="contrasena" name="contrasena" autocomplete="current-password" required>
            </div>
            <button type="submit" class="boton boton-grande">Ingresar como Bienestar</button>
        </form>
        <div class="o-bien">o bien</div>
        <a class="boton boton-borde boton-grande" href="index.php">Ver beneficios disponibles</a>
    </div>
</section>
