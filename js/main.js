// JavaScript del sistema: solo cositas para que la página sea más cómoda de usar.
// Si el JavaScript no carga, el sistema igual funciona (todo se valida también en PHP).

// Quitamos la clase "no-js" para que el CSS sepa que JavaScript sí está funcionando
document.documentElement.classList.remove('no-js');

// ---------- Avisos (los mensajes que salen abajo a la derecha) ----------
var avisos = document.querySelectorAll('[data-toast]');
for (var i = 0; i < avisos.length; i++) {
    prepararAviso(avisos[i]);
}

function prepararAviso(aviso) {
    // Le ponemos la clase is-open un momentico después para que se vea la animación de entrada
    setTimeout(function () {
        aviso.classList.add('is-open');
    }, 30);

    function cerrar() {
        aviso.classList.remove('is-open');
        // Esperamos a que termine la animación y lo quitamos de la página
        setTimeout(function () {
            aviso.remove();
        }, 400);
    }

    // Botón X para cerrarlo
    var botonCerrar = aviso.querySelector('[data-cerrar-toast]');
    if (botonCerrar) {
        botonCerrar.addEventListener('click', cerrar);
    }

    // Los avisos buenos se cierran solos a los 6 segundos.
    // Los errores (o los que tienen lista de errores) se quedan hasta que la persona los cierre.
    var esError = aviso.classList.contains('aviso-error');
    var tieneLista = aviso.querySelector('ul') != null;
    if (!esError && !tieneLista) {
        setTimeout(cerrar, 6000);
    }
}

// ---------- Menú en celular ----------
var botonMenu = document.querySelector('.menu-boton');
if (botonMenu) {
    botonMenu.addEventListener('click', function () {
        var barra = document.querySelector('.barra');
        barra.classList.toggle('abierta');
        if (barra.classList.contains('abierta')) {
            botonMenu.setAttribute('aria-expanded', 'true');
        } else {
            botonMenu.setAttribute('aria-expanded', 'false');
        }
    });
}

// ---------- Preguntar antes de eliminar o negar ----------
// Los formularios con data-confirmar muestran la pregunta; si le dan Cancelar no se envía.
var formulariosConfirmar = document.querySelectorAll('form[data-confirmar]');
for (var i = 0; i < formulariosConfirmar.length; i++) {
    formulariosConfirmar[i].addEventListener('submit', function (evento) {
        var pregunta = this.getAttribute('data-confirmar');
        if (!confirm(pregunta)) {
            evento.preventDefault();
        }
    });
}

// ---------- Selector de archivo (PDF del aprendiz y CSV de fichas) ----------
// Muestra el nombre del archivo escogido y avisa si pesa más de lo permitido
var zonasArchivo = document.querySelectorAll('[data-archivo]');
for (var i = 0; i < zonasArchivo.length; i++) {
    prepararArchivo(zonasArchivo[i]);
}

function prepararArchivo(zona) {
    var input = zona.querySelector('input[type="file"]');
    var nombre = zona.querySelector('.archivo-nombre');
    var textoOriginal = nombre.textContent;
    var maximo = parseInt(zona.getAttribute('data-max'), 10);
    var mensajeError = document.getElementById(zona.getAttribute('data-error'));

    input.addEventListener('change', function () {
        var archivo = input.files[0];
        if (mensajeError) {
            mensajeError.textContent = '';
        }

        // Si quitaron el archivo, dejamos el texto como estaba
        if (!archivo) {
            nombre.textContent = textoOriginal;
            zona.classList.remove('lleno');
            return;
        }

        // Si pesa más del máximo, lo quitamos y mostramos cuánto pesa
        if (maximo && archivo.size > maximo) {
            var pesoMb = (archivo.size / 1048576).toFixed(1);
            var maximoMb = maximo / 1048576;
            if (mensajeError) {
                mensajeError.textContent = 'El archivo pesa ' + pesoMb + ' MB y el máximo es ' + maximoMb + ' MB.';
            }
            input.value = '';
            nombre.textContent = textoOriginal;
            zona.classList.remove('lleno');
            return;
        }

        nombre.textContent = archivo.name;
        zona.classList.add('lleno');
    });
}

// ---------- Index: botón "Postularme" ----------
// Al darle clic se esconde el botón y aparece el campo para escribir la cédula
var formulariosCedula = document.querySelectorAll('[data-cedula]');
for (var i = 0; i < formulariosCedula.length; i++) {
    prepararCedula(formulariosCedula[i]);
}

function prepararCedula(formulario) {
    var boton = document.querySelector('[aria-controls="' + formulario.id + '"]');
    var campo = formulario.querySelector('input[name="documento"]');

    function abrir() {
        formulario.classList.add('abierta');
        if (boton) {
            boton.hidden = true;
            boton.setAttribute('aria-expanded', 'true');
        }
        campo.focus();
    }

    // Si la cédula tuvo un error, el campo de esa tarjeta ya sale abierto
    if (formulario.hasAttribute('data-abierto')) {
        abrir();
    }
    if (boton) {
        boton.addEventListener('click', abrir);
    }

    // En la cédula solo se pueden escribir números
    campo.addEventListener('input', function () {
        campo.value = campo.value.replace(/[^0-9]/g, '');
    });
}

// ---------- Editar usuario: ficha y estado solo para aprendices ----------
var selectRol = document.querySelector('[data-rol]');
if (selectRol) {
    function mostrarCamposAprendiz() {
        var campos = document.querySelectorAll('[data-solo-aprendiz]');
        for (var i = 0; i < campos.length; i++) {
            // El rol 1 es Aprendiz. Si es otro rol escondemos la ficha y el estado.
            campos[i].hidden = (selectRol.value != '1');
        }
    }
    selectRol.addEventListener('change', mostrarCamposAprendiz);
    mostrarCamposAprendiz();
}

// ---------- Evitar que un formulario se envíe dos veces ----------
// Cuando se envía, desactivamos el botón para que no le den doble clic
var formularios = document.querySelectorAll('form');
for (var i = 0; i < formularios.length; i++) {
    formularios[i].addEventListener('submit', function (evento) {
        if (evento.defaultPrevented) {
            return;
        }
        if (this.method.toLowerCase() != 'post') {
            return;
        }
        var boton = evento.submitter;
        if (!boton) {
            boton = this.querySelector('[type="submit"]');
        }
        if (boton) {
            // Se desactiva un instante después para que el valor del botón sí alcance a enviarse
            setTimeout(function () {
                boton.disabled = true;
            }, 0);
        }
    });
}
