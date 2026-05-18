/*
 * Módulo: inicio_admin
 * Propósito:
 * - Actuar como punto de entrada del dashboard en navegador.
 * - Inicializar módulos en orden cuando el DOM está listo.
 * Alcance:
 * - No contiene lógica de negocio; solo secuencia de arranque.
 */

// Punto de entrada: arranca todos los módulos del dashboard admin.
document.addEventListener('DOMContentLoaded', function () {
    // Muestra/oculta secciones según la navegación interna.
    inicializarNavegacion();
    // Activa envíos AJAX y sincronización visual de acciones.
    inicializarManejadoresAccion();
    // Conecta filtros, buscadores y paginación dinámica.
    inicializarManejadoresFiltros();
    // Prepara comportamiento de edición del formulario de ajustes.
    inicializarBloqueoAjustes();
    // Si hay resultado previo de guardado, muestra toast correspondiente.
    mostrarToastFeedbackAjustes();
});
