/*
 * Módulo: ajustes_admin
 * Propósito:
 * - Controlar la UX del formulario de ajustes del sitio.
 * - Gestionar bloqueo/edición por campo y feedback tras guardar.
 * Alcance:
 * - No guarda datos directamente; prepara el formulario para su envío.
 */

// Bloquea campos y habilita edición campo a campo.
function inicializarBloqueoAjustes() {
    const formularioAjustes = document.getElementById('form-ajustes-sitio');
    if (!formularioAjustes) return;

    // Seleccionamos solo campos editables reales (sin hidden ni submit).
    const camposEditables = formularioAjustes.querySelectorAll(
        'input:not([type="hidden"]):not([type="submit"]), textarea, select'
    );

    camposEditables.forEach(function (campo) {
        // Los file inputs se gestionan distinto y no se bloquean aquí.
        if (campo.type === 'file') return;

        // Estado inicial: campos bloqueados hasta pulsar "Editar".
        campo.disabled = true;

        // Creamos un contenedor para ubicar input y botón de edición juntos.
        const contenedorCampo = document.createElement('div');
        contenedorCampo.className = 'd-flex flex-column gap-2';
        campo.parentNode.insertBefore(contenedorCampo, campo);
        contenedorCampo.appendChild(campo);

        if (campo.tagName === 'TEXTAREA') {
            campo.classList.add('flex-grow-1');
        }

        const botonEditar = document.createElement('button');
        botonEditar.type = 'button';
        botonEditar.className = 'btn btn-sm btn-outline-primary admin-btn-fit';
        botonEditar.textContent = 'Editar';

        botonEditar.addEventListener('click', function () {
            // Habilita edición solo del campo concreto.
            campo.disabled = false;
            campo.focus();
            botonEditar.textContent = 'Editando';
            botonEditar.className = 'btn btn-sm btn-success admin-btn-fit';
        });

        contenedorCampo.appendChild(botonEditar);
    });

    formularioAjustes.addEventListener('submit', function (event) {
        // Doble confirmación para prevenir cambios globales accidentales.
        const confirmarGuardado = window.confirm('¿Confirmas guardar los ajustes del sitio?');
        if (!confirmarGuardado) {
            event.preventDefault();
            return;
        }

        // Antes de enviar, reactivamos campos para que viajen en POST.
        camposEditables.forEach(function (campo) {
            if (campo.type !== 'file') {
                campo.disabled = false;
            }
        });
    });
}

// Muestra mensaje según ?msg al volver de guardar ajustes.
function mostrarToastFeedbackAjustes() {
    // Leemos resultado de guardado desde query param.
    const urlActual = new URL(window.location.href);
    const msg = urlActual.searchParams.get('msg') || '';
    if (!msg) return;

    if (msg === 'save_ok') {
        mostrarToast('success', 'Ajustes guardados correctamente.');
        return;
    }

    // Mapeo de códigos backend a mensajes legibles para usuario.
    const errorMessages = {
        save_error: 'No se pudieron guardar los ajustes.',
        logo_error: 'No se pudo actualizar el logo.',
        logo_tipo_invalido: 'Formato de logo no permitido.',
        metodo_no_permitido: 'Método no permitido.',
    };

    if (errorMessages[msg]) {
        mostrarToast('danger', errorMessages[msg]);
    }
}
