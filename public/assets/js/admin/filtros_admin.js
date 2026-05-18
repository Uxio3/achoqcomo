/*
 * Módulo: filtros_admin
 * Propósito:
 * - Registrar listeners de búsquedas, filtros y botones reset.
 * - Conectar paginación AJAX con recarga de tablas.
 * Alcance:
 * - Solo orquesta eventos de UI; delega la carga real en tablas_admin.
 */

// Registra todos los listeners de filtros del panel admin.
// Se usa al iniciar el dashboard para que cada input/select dispare recarga AJAX.
// Hay varios `if` porque algunas secciones pueden no existir según la vista activa.
function inicializarManejadoresFiltros() {
    // Debounce reduce peticiones al escribir rápido en buscadores.
    const debounceLiquidaciones = debounce(function () {
        cargarLiquidaciones(1);
    }, 350);

    const debounceUsuarios = debounce(function () {
        cargarUsuarios(1);
    }, 350);

    // Cacheamos referencias para no consultar el DOM en cada evento.
    const inputLiquidacion = document.getElementById('buscarLiquidacionInput');
    const inputPeriodoLiquidacion = document.getElementById('periodoLiquidacionInput');
    const inputEstadoLiquidacion = document.getElementById('estadoLiquidacionInput');
    const inputUsuario = document.getElementById('buscarUsuarioInput');
    const selectEstadoUsuario = document.getElementById('filtroUsuario');
    const selectRolUsuario = document.getElementById('filtroRolUsuario');
    const btnBuscarLiq = document.getElementById('btnBuscarLiquidaciones');
    const btnResetLiq = document.getElementById('btnResetLiquidaciones');
    const btnBuscarUsr = document.getElementById('btnBuscarUsuarios');
    const btnResetUsr = document.getElementById('btnResetUsuarios');

    // Cada guard clause evita errores cuando ese control no está en el DOM.
    if (inputLiquidacion) {
        inputLiquidacion.addEventListener('input', debounceLiquidaciones);
    }
    if (inputPeriodoLiquidacion) {
        inputPeriodoLiquidacion.addEventListener('change', function () {
            // Al cambiar un filtro, siempre volvemos a la primera página.
            cargarLiquidaciones(1);
        });
    }
    if (inputEstadoLiquidacion) {
        inputEstadoLiquidacion.addEventListener('change', function () {
            cargarLiquidaciones(1);
        });
    }
    if (inputUsuario) {
        inputUsuario.addEventListener('input', debounceUsuarios);
    }
    if (selectEstadoUsuario) {
        selectEstadoUsuario.addEventListener('change', function () {
            cargarUsuarios(1);
        });
    }
    if (selectRolUsuario) {
        selectRolUsuario.addEventListener('change', function () {
            cargarUsuarios(1);
        });
    }
    if (btnBuscarLiq) {
        btnBuscarLiq.addEventListener('click', function () {
            // Botón de búsqueda manual como alternativa al input con debounce.
            cargarLiquidaciones(1);
        });
    }
    if (btnBuscarUsr) {
        btnBuscarUsr.addEventListener('click', function () {
            cargarUsuarios(1);
        });
    }
    // Reset de filtros: limpia campos y vuelve a la página 1.
    if (btnResetLiq) {
        btnResetLiq.addEventListener('click', function () {
            if (inputLiquidacion) inputLiquidacion.value = '';
            if (inputPeriodoLiquidacion) inputPeriodoLiquidacion.value = '';
            if (inputEstadoLiquidacion) inputEstadoLiquidacion.value = 'todos';
            cargarLiquidaciones(1);
        });
    }
    if (btnResetUsr) {
        btnResetUsr.addEventListener('click', function () {
            // Restauramos valores por defecto de filtros de usuarios.
            if (inputUsuario) inputUsuario.value = '';
            if (selectEstadoUsuario) selectEstadoUsuario.value = 'todos';
            if (selectRolUsuario) selectRolUsuario.value = 'todos';
            cargarUsuarios(1);
        });
    }

    // Delegación: la paginación se pinta por AJAX, por eso se captura en document.
    document.addEventListener('click', function (event) {
        const enlacePaginacion = event.target.closest('.js-admin-ajax-page');
        if (!enlacePaginacion) return;

        // Evita salto de página y mantiene navegación AJAX.
        event.preventDefault();
        if (enlacePaginacion.parentElement && enlacePaginacion.parentElement.classList.contains('disabled')) return;

        const pagina = Number(enlacePaginacion.dataset.page || 1);
        const callback = enlacePaginacion.dataset.callback || '';

        // Compatibilidad con nombres antiguos y nuevos de callbacks.
        if (callback === 'loadLiquidaciones') cargarLiquidaciones(pagina);
        if (callback === 'loadUsuarios') cargarUsuarios(pagina);
        if (callback === 'cargarLiquidaciones') cargarLiquidaciones(pagina);
        if (callback === 'cargarUsuarios') cargarUsuarios(pagina);
    });
}
