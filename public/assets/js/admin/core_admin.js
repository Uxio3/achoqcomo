/*
 * Módulo: core_admin
 * Propósito:
 * - Exponer utilidades compartidas para todo el dashboard admin.
 * - Centralizar toast, helpers de formato/escape y navegación por secciones.
 * Alcance:
 * - No ejecuta carga de datos; solo soporte común para otros módulos.
 */

// Tipos de formulario que usa el submit AJAX global.
const FORM_TYPE = {
    USUARIO: 'usuario',
    USUARIO_ROL: 'usuario-rol',
    LIQUIDACION: 'liquidacion',
    PEDIDO_CONFLICTO: 'pedido',
    ASIGNACION_PEDIDO: 'asignacion-pedido',
    ESTADO_PEDIDO_RESUMEN: 'estado-pedido-resumen',
    INCIDENCIA: 'incidencia',
    SERVICIO_GLOBAL: 'servicio-global',
};

// Referencias del toast reutilizable del panel admin.
const toastElemento = document.getElementById('adminActionToast');
const toastContenido = document.getElementById('adminActionToastBody');
let instanciaToast = null;

// Muestra un toast Bootstrap reutilizable para éxito/error.
// Se usa desde acciones, filtros y feedback de ajustes.
function mostrarToast(type, message) {
    // Si no existe la infraestructura del toast, salimos sin romper la ejecución.
    if (!toastElemento || !toastContenido) return;
    if (typeof bootstrap === 'undefined') return;

    // Bootstrap se carga en footer.php; inicializamos aquí para evitar carrera de carga.
    if (!instanciaToast) {
        instanciaToast = bootstrap.Toast.getOrCreateInstance(toastElemento);
    }

    // Limpiamos estilos previos para evitar mezclar colores de estados anteriores.
    toastElemento.classList.remove('text-bg-success', 'text-bg-danger');
    toastElemento.classList.add(type === 'success' ? 'text-bg-success' : 'text-bg-danger');
    toastContenido.textContent = message;
    instanciaToast.show();
}

// Mantiene sincronizado el contador en header y sidebar.
function sincronizarBadgesConflictosAdmin(count) {
    // Normalizamos el contador por si viene como string desde el backend.
    const n = Number(count);

    // Evitamos pintar valores no válidos.
    if (Number.isNaN(n) || n < 0) return;

    // Se actualizan todos los badges porque hay uno en header y otro en sidebar.
    document.querySelectorAll('.js-admin-conflictos-count').forEach(function (el) {
        el.textContent = String(n);

        // Si no hay conflictos, ocultamos el badge para no ensuciar la UI.
        el.classList.toggle('d-none', n <= 0);
    });
}

// Construye un mensaje de éxito más útil según el tipo de cambio en conflictos.
function construirMensajeToastExitoAdmin(data) {
    const base = data.message || 'Acción guardada correctamente.';
    const c = data.pedidos_conflicto_count;

    // Caso especial: entró un pedido nuevo en la cola de revisión/conflicto.
    if (data.conflicto_alerta === 'entrada_revision' && typeof c === 'number') {
        return 'Nuevo pedido en conflicto (revisión). Total en cola: ' + c;
    }

    // Caso especial: salió un pedido de la cola y mostramos el total actualizado.
    if (data.conflicto_alerta === 'salida_conflicto' && typeof c === 'number') {
        return base + ' Pedidos en conflicto ahora: ' + c;
    }
    return base;
}

// Evita llamadas repetidas al escribir en buscadores.
function debounce(fn, wait) {
    let temporizador = null;

    return function (...argumentos) {
        // Reinicia la espera cada vez que llega un nuevo evento.
        clearTimeout(temporizador);
        temporizador = setTimeout(function () {
            fn.apply(null, argumentos);
        }, wait);
    };
}

// Escapa HTML antes de pintar contenido dinámico.
function escapeHtml(text) {
    return String(text)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function formatMoney(value) {
    // Si viene null/undefined, se interpreta como 0 para evitar NaN en UI.
    const valorNumerico = Number(value || 0);
    return (
        // Mostramos siempre dos decimales en formato español.
        valorNumerico.toLocaleString('es-ES', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }) + ' €'
    );
}

// Elementos de navegación lateral del dashboard.
const enlacesNavegacionAdmin = document.querySelectorAll('.js-admin-nav-link');
const seccionesAdmin = document.querySelectorAll('.js-admin-section');

function mostrarSoloSeccion(sectionId) {
    // Solo queda visible la sección seleccionada.
    seccionesAdmin.forEach(function (seccion) {
        const seccionActiva = seccion.id === sectionId;
        seccion.classList.toggle('d-none', !seccionActiva);
    });

    // También marcamos como activo el enlace de navegación correspondiente.
    enlacesNavegacionAdmin.forEach(function (enlace) {
        const idObjetivo = enlace.dataset.section || '';
        enlace.classList.toggle('active', idObjetivo === sectionId);
    });
}

// Inicializa navegación interna:
// 1) lee la sección activa enviada por PHP, 2) muestra solo esa sección,
// 3) al hacer click en sidebar, actualiza DOM y query param `?seccion`.
function inicializarNavegacion() {
    // Si no existe menú o secciones, no hay nada que inicializar.
    if (!enlacesNavegacionAdmin.length || !seccionesAdmin.length) return;

    // PHP deja un valor inicial para mantener sección activa en recargas.
    const seccionServidor =
        typeof window.ADMIN_ACTIVE_SECTION === 'string' ? window.ADMIN_ACTIVE_SECTION : 'resumen';

    // Validamos que la sección enviada exista realmente en DOM.
    const existeSeccion = Array.from(seccionesAdmin).some(function (seccion) {
        return seccion.id === seccionServidor;
    });

    mostrarSoloSeccion(existeSeccion ? seccionServidor : 'resumen');

    enlacesNavegacionAdmin.forEach(function (enlace) {
        enlace.addEventListener('click', function (event) {
            // Evita navegación real porque es un cambio de vista interno.
            event.preventDefault();

            const sectionId = enlace.dataset.section || 'resumen';
            mostrarSoloSeccion(sectionId);

            // Guardamos la sección en la URL para compartir/recargar con contexto.
            const url = new URL(window.location.href);
            url.searchParams.set('seccion', sectionId);
            window.history.replaceState({}, '', url.toString());
        });
    });
}
