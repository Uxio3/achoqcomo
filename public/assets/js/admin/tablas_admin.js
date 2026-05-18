/*
 * Módulo: tablas_admin
 * Propósito:
 * - Cargar datos de tablas por AJAX y renderizarlos en la vista.
 * - Gestionar paginación de liquidaciones/usuarios y refresh de conflictos.
 * Alcance:
 * - Se centra en pintado y fetch de tablas; no maneja submits de acciones.
 */

// Etiquetas de mes para mostrar liquidaciones.
const adminMeses = [
    '',
    'Enero',
    'Febrero',
    'Marzo',
    'Abril',
    'Mayo',
    'Junio',
    'Julio',
    'Agosto',
    'Septiembre',
    'Octubre',
    'Noviembre',
    'Diciembre',
];

// Dibuja paginación simple reutilizable.
function renderizarPaginacion(containerId, currentPage, totalPages, callbackName) {
    const contenedor = document.getElementById(containerId);
    if (!contenedor) return;

    // Calculamos páginas vecinas con límites para no salir de rango.
    const paginaAnterior = Math.max(1, currentPage - 1);
    const paginaSiguiente = Math.min(totalPages, currentPage + 1);

    contenedor.innerHTML = `
        <ul class="pagination pagination-sm mb-0 justify-content-end">
            <li class="page-item ${currentPage <= 1 ? 'disabled' : ''}">
                <a class="page-link js-admin-ajax-page" href="#" data-page="${paginaAnterior}" data-callback="${callbackName}">Anterior</a>
            </li>
            <li class="page-item disabled">
                <span class="page-link">Página ${currentPage} de ${totalPages}</span>
            </li>
            <li class="page-item ${currentPage >= totalPages ? 'disabled' : ''}">
                <a class="page-link js-admin-ajax-page" href="#" data-page="${paginaSiguiente}" data-callback="${callbackName}">Siguiente</a>
            </li>
        </ul>
    `;
}

// Endpoint común para tablas AJAX del admin.
async function obtenerDatosTabla(params) {
    // URLSearchParams evita construir query strings a mano.
    const consulta = new URLSearchParams(params);
    const respuesta = await fetch('/api/dashboard_admin/get_table_data.php?' + consulta.toString(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });

    // La API ya devuelve JSON con estructura homogénea para tablas.
    return respuesta.json();
}

// Render de filas en tabla de liquidaciones.
function renderizarFilasLiquidaciones(rows) {
    const cuerpoTabla = document.getElementById('tbody-liquidaciones');
    if (!cuerpoTabla) return;

    // Estado vacío explícito para que el usuario sepa que no hay resultados.
    if (!rows || rows.length === 0) {
        cuerpoTabla.innerHTML = `
            <tr>
                <td colspan="7" class="text-center text-muted p-5">No hay liquidaciones registradas.</td>
            </tr>
        `;
        return;
    }

    cuerpoTabla.innerHTML = rows
        .map(function (liq) {
            // El color del badge se decide por estado de liquidación.
            const estadoBadge =
                liq.estado === 'pagada'
                    ? '<span class="badge bg-success js-liquidacion-estado">Pagada</span>'
                    : liq.estado === 'pendiente'
                      ? '<span class="badge bg-warning text-dark js-liquidacion-estado">Pendiente</span>'
                      : '<span class="badge bg-secondary js-liquidacion-estado">Cancelada</span>';

            // Convertimos número de mes a texto legible para la tabla.
            const mesTexto = adminMeses[Number(liq.mes) || 0] || '';

            // Todo contenido de texto libre se escapa para evitar inyección HTML.
            return `
                <tr>
                    <td>${escapeHtml(mesTexto)} ${Number(liq.year || 0)}</td>
                    <td>${escapeHtml(liq.nombre_restaurante || '')}</td>
                    <td>${Number(liq.total_pedidos || 0)}</td>
                    <td>${formatMoney(liq.total_pagado)}</td>
                    <td class="text-danger">${formatMoney(liq.comision_total)}</td>
                    <td>${estadoBadge}</td>
                    <td class="text-end">
                        <form method="POST" action="/api/dashboard_admin/update_liquidacion.php" class="d-flex gap-2 justify-content-end js-admin-async-form" data-form-type="liquidacion">
                            <input type="hidden" name="id_liquidacion" value="${Number(liq.id || 0)}">
                            <select name="nuevo_estado" class="form-select form-select-sm js-liquidacion-select admin-w-140">
                                <option value="pendiente" ${liq.estado === 'pendiente' ? 'selected' : ''}>Pendiente</option>
                                <option value="pagada" ${liq.estado === 'pagada' ? 'selected' : ''}>Pagada</option>
                                <option value="cancelada" ${liq.estado === 'cancelada' ? 'selected' : ''}>Cancelada</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline-primary">Guardar</button>
                        </form>
                    </td>
                </tr>
            `;
        })
        .join('');
}

// Render de filas en tabla de usuarios.
function renderizarFilasUsuarios(rows, idAdmin) {
    const cuerpoTabla = document.getElementById('tbody-usuarios');
    if (!cuerpoTabla) return;

    // Estado vacío para búsquedas/filtros sin coincidencias.
    if (!rows || rows.length === 0) {
        cuerpoTabla.innerHTML = `
            <tr>
                <td colspan="8" class="text-center text-muted p-5">No hay usuarios.</td>
            </tr>
        `;
        return;
    }

    cuerpoTabla.innerHTML = rows
        .map(function (usuario) {
            // Normalizamos valores para comparar de forma segura.
            const activo = Number(usuario.usuario_activo || 0) === 1;
            const esAdminActual = Number(usuario.id || 0) === Number(idAdmin || 0);
            const estadoBadge = activo
                ? '<span class="badge bg-success js-usuario-estado">Activo</span>'
                : '<span class="badge bg-danger js-usuario-estado">Inactivo</span>';

            let actionHtml = '<span class="badge bg-dark">Tu cuenta</span>';
            let editHtml = '<span class="text-muted small">-</span>';
            let rolHtml = `<span class="badge bg-secondary">${escapeHtml(usuario.rol || '')}</span>`;
            let cambiarRolHtml = '<span class="text-muted small">-</span>';

            // No permitimos desactivar/impersonar a la cuenta admin actual.
            if (!esAdminActual) {
                rolHtml = `
                    <select name="nuevo_rol" class="form-select form-select-sm js-usuario-rol-select admin-w-170">
                        <option value="cliente" ${usuario.rol === 'cliente' ? 'selected' : ''}>Cliente</option>
                        <option value="restaurante" ${usuario.rol === 'restaurante' ? 'selected' : ''}>Restaurante</option>
                        <option value="repartidor" ${usuario.rol === 'repartidor' ? 'selected' : ''}>Repartidor</option>
                        <option value="admin" ${usuario.rol === 'admin' ? 'selected' : ''}>Admin</option>
                    </select>
                `;

                cambiarRolHtml = `
                    <form method="POST" action="/api/dashboard_admin/update_usuario_rol.php" class="d-inline js-admin-async-form" data-form-type="usuario-rol">
                        <input type="hidden" name="id_usuario" value="${Number(usuario.id || 0)}">
                        <input type="hidden" name="nuevo_rol" value="${escapeHtml(usuario.rol || '')}" class="js-usuario-rol-hidden">
                        <button type="submit" class="btn btn-sm btn-outline-primary js-usuario-rol-btn">Cambiar</button>
                    </form>
                `;

                actionHtml = `
                    <form method="POST" action="/api/dashboard_admin/toggle_usuario.php" class="d-inline js-admin-async-form" data-form-type="usuario">
                        <input type="hidden" name="id_usuario" value="${Number(usuario.id || 0)}">
                        <button type="submit" class="btn btn-sm ${activo ? 'btn-outline-danger' : 'btn-outline-success'} js-usuario-btn">
                            ${activo ? 'Desactivar' : 'Activar'}
                        </button>
                    </form>
                `;

                editHtml = `
                    <form method="POST" action="/api/dashboard_admin/start_impersonation.php" class="d-inline">
                        <input type="hidden" name="id_usuario" value="${Number(usuario.id || 0)}">
                        <button type="submit" class="btn btn-sm btn-primary">Editar como admin</button>
                    </form>
                `;
            }

            return `
                <tr>
                    <td>${Number(usuario.id || 0)}</td>
                    <td>${escapeHtml(usuario.nombre_completo || '')}</td>
                    <td>${escapeHtml(usuario.email || '')}</td>
                    <td>${rolHtml}</td>
                    <td>${cambiarRolHtml}</td>
                    <td>${estadoBadge}</td>
                    <td class="text-end">${actionHtml}</td>
                    <td class="text-center">${editHtml}</td>
                </tr>
            `;
        })
        .join('');
}

// Lee filtros de liquidaciones, pide datos por AJAX y repinta tabla + paginación.
// Siempre vuelve a página 1 cuando se llama desde buscadores/filtros.
async function cargarLiquidaciones(page) {
    const inputBusqueda = document.getElementById('buscarLiquidacionInput');
    const inputPeriodo = document.getElementById('periodoLiquidacionInput');
    const inputEstado = document.getElementById('estadoLiquidacionInput');

    const busqueda = inputBusqueda ? inputBusqueda.value.trim() : '';
    const periodo = inputPeriodo ? inputPeriodo.value.trim() : '';
    const estado = inputEstado ? inputEstado.value : 'todos';

    // Si no llega `page`, usamos 1 como valor seguro.
    const datos = await obtenerDatosTabla({
        section: 'liquidaciones',
        search: busqueda,
        periodo: periodo,
        estado: estado,
        page: page || 1,
    });

    // Si backend falla, mostramos toast y evitamos pintar datos inconsistentes.
    if (!datos.success) {
        mostrarToast('danger', datos.message || 'Error al cargar liquidaciones.');
        return;
    }

    renderizarFilasLiquidaciones(datos.rows || []);
    renderizarPaginacion(
        'paginacion-liquidaciones',
        Number(datos.current_page || 1),
        Number(datos.total_pages || 1),
        'loadLiquidaciones'
    );
}

// Lee filtros de usuarios (texto, estado, rol), carga datos y renderiza resultados.
async function cargarUsuarios(page) {
    const inputBusqueda = document.getElementById('buscarUsuarioInput');
    const selectEstado = document.getElementById('filtroUsuario');
    const selectRol = document.getElementById('filtroRolUsuario');

    const busqueda = inputBusqueda ? inputBusqueda.value.trim() : '';
    const estado = selectEstado ? selectEstado.value : 'todos';
    const rol = selectRol ? selectRol.value : 'todos';

    // Incluye rol para soportar filtro adicional de gestión de usuarios.
    const datos = await obtenerDatosTabla({
        section: 'usuarios',
        search: busqueda,
        estado: estado,
        rol: rol,
        page: page || 1,
    });

    if (!datos.success) {
        mostrarToast('danger', datos.message || 'Error al cargar usuarios.');
        return;
    }

    renderizarFilasUsuarios(datos.rows || [], datos.id_admin || 0);
    renderizarPaginacion(
        'paginacion-usuarios',
        Number(datos.current_page || 1),
        Number(datos.total_pages || 1),
        'loadUsuarios'
    );
}

// Alias para compatibilidad con callbacks antiguos.
const loadLiquidaciones = cargarLiquidaciones;
const loadUsuarios = cargarUsuarios;

// Refresca solo el tbody de conflictos desde PHP.
async function cargarTablaPedidosConflicto() {
    const cuerpoTabla = document.getElementById('tbody-pedidos-conflicto');
    if (!cuerpoTabla) return;

    const selectFiltro = document.getElementById('filtroPedido');
    // El filtro actual se envía para mantener coherencia con la vista visible.
    const filtroVal = selectFiltro && selectFiltro.value ? selectFiltro.value : 'todos';
    const consulta = new URLSearchParams({ filtro_pedido: filtroVal });
    const respuesta = await fetch(
        '/api/dashboard_admin/get_pedidos_conflicto_fragment.php?' + consulta.toString(),
        { headers: { 'X-Requested-With': 'XMLHttpRequest' } }
    );
    if (!respuesta.ok) {
        // Lanzamos error para que lo gestione el caller y muestre feedback.
        throw new Error('Error al cargar pedidos en conflicto');
    }

    // El backend devuelve HTML ya renderizado por el partial PHP.
    cuerpoTabla.innerHTML = await respuesta.text();
}
