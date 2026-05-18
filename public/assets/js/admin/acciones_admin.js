/*
 * Módulo: acciones_admin
 * Propósito:
 * - Gestionar submits AJAX de formularios operativos del panel.
 * - Aplicar confirmaciones y sincronizar estado visual tras cada respuesta.
 * Alcance:
 * - Trabaja sobre filas, badges y toasts; no renderiza tablas completas.
 */

// Actualiza badge/botón de usuario sin recargar.
function actualizarFilaUsuario(form) {
    // La actualización se hace sobre la fila concreta del formulario enviado.
    const fila = form.closest('tr');
    if (!fila) return;

    const estado = fila.querySelector('.js-usuario-estado');
    const boton = form.querySelector('.js-usuario-btn');
    if (!estado || !boton) return;

    // Si estaba activo, pasamos a inactivo y ajustamos botón inverso.
    if (estado.textContent.trim() === 'Activo') {
        estado.className = 'badge bg-danger js-usuario-estado';
        estado.textContent = 'Inactivo';
        boton.className = 'btn btn-sm btn-outline-success js-usuario-btn';
        boton.textContent = 'Activar';
        return;
    }

    // Caso contrario: pasamos de inactivo a activo.
    estado.className = 'badge bg-success js-usuario-estado';
    estado.textContent = 'Activo';
    boton.className = 'btn btn-sm btn-outline-danger js-usuario-btn';
    boton.textContent = 'Desactivar';
}

// Refleja en UI el nuevo estado de liquidación.
function actualizarFilaLiquidacion(form) {
    const fila = form.closest('tr');
    if (!fila) return;

    const estado = fila.querySelector('.js-liquidacion-estado');
    const select = form.querySelector('.js-liquidacion-select');
    if (!estado || !select) return;

    // El badge replica inmediatamente el valor del select para feedback instantáneo.
    if (select.value === 'pagada') {
        estado.className = 'badge bg-success js-liquidacion-estado';
        estado.textContent = 'Pagada';
        return;
    }

    if (select.value === 'pendiente') {
        estado.className = 'badge bg-warning text-dark js-liquidacion-estado';
        estado.textContent = 'Pendiente';
        return;
    }

    estado.className = 'badge bg-secondary js-liquidacion-estado';
    estado.textContent = 'Cancelada';
}

// Alterna estado visual del pedido en conflicto.
function actualizarFilaPedidoConflicto(form) {
    const fila = form.closest('tr');
    if (!fila) return;

    const estado = fila.querySelector('.js-pedido-estado');
    const boton = form.querySelector('.js-pedido-btn');
    const inputEstado = form.querySelector('input[name="nuevo_estado"]');
    if (!estado || !boton || !inputEstado) return;

    // El input oculto marca cuál será el próximo estado al volver a pulsar.
    if (inputEstado.value === 'cancelado') {
        estado.className = 'badge bg-danger js-pedido-estado';
        estado.textContent = 'Cancelado';
        inputEstado.value = 'en_revision_admin';
        boton.className = 'btn btn-sm btn-outline-warning js-pedido-btn';
        boton.textContent = 'Reabrir';
        return;
    }

    estado.className = 'badge bg-warning text-dark js-pedido-estado';
    estado.textContent = 'En revisión';
    inputEstado.value = 'cancelado';
    boton.className = 'btn btn-sm btn-outline-danger js-pedido-btn';
    boton.textContent = 'Cancelar';
}

// Color del estado en resumen (resuelta + revisión = verde).
function aplicarBadgeEstadoPedidoResumen(estadoBadge, estado, estadoIncidencia) {
    if (!estadoBadge) return;
    // Estado base por flujo del pedido.
    const estadoMap = {
        pendiente: 'bg-warning text-dark',
        en_revision_admin: 'bg-warning text-dark',
        aceptado_restaurante: 'bg-info',
        rechazado_restaurante: 'bg-danger',
        preparado_restaurante: 'bg-primary',
        asignado_repartidor: 'bg-primary',
        en_camino: 'bg-primary',
        entregado: 'bg-success',
        cancelado: 'bg-danger',
    };
    const e = String(estado || '').trim();
    const inc = String(estadoIncidencia || '').trim();
    let clase = estadoMap[e] || 'bg-secondary';

    // Regla de negocio: revisión admin + incidencia resuelta se pinta en verde.
    if (e === 'en_revision_admin' && inc === 'resuelta') {
        clase = 'bg-success';
    }
    estadoBadge.className = 'badge js-pedido-resumen-estado ' + clase;
    estadoBadge.textContent = e ? e.replaceAll('_', ' ') : 'sin estado';
    estadoBadge.title =
        e === 'en_revision_admin' && inc === 'resuelta'
            ? 'Incidencia admin resuelta (sigue en revisión admin)'
            : '';
}

function sincronizarSelectPedidoResumenAEstado(fila, estado) {
    if (!fila || !estado) return;
    const sel = fila.querySelector('select[name="nuevo_estado"]');
    if (!sel) return;
    // Solo asignamos si el estado existe entre opciones para evitar valores inválidos.
    const opt = Array.from(sel.options).find(function (o) {
        return o.value === estado;
    });
    if (opt) {
        sel.value = estado;
    }
}

// Sincroniza la fila de resumen con el estado devuelto por API.
function sincronizarFilaPedidoResumenDesdeSnapshot(data, formOptional) {
    // Priorizamos id devuelto por API; fallback al hidden input del formulario.
    let idP = Number(data.id_pedido || 0);
    if (!idP && formOptional) {
        const inp = formOptional.querySelector('input[name="id_pedido"]');
        idP = inp ? parseInt(inp.value, 10) : 0;
    }
    if (!idP || !data.estado) return;
    // Localizamos la fila de la tabla resumen por atributo data-id.
    const filaR = document.querySelector('[data-id-pedido-resumen="' + idP + '"]');
    if (!filaR) return;
    aplicarBadgeEstadoPedidoResumen(
        filaR.querySelector('.js-pedido-resumen-estado'),
        String(data.estado),
        data.estado_incidencia
    );
    sincronizarSelectPedidoResumenAEstado(filaR, String(data.estado));
}

// Indica qué tipos de formulario pueden alterar estado visible del resumen.
function debeSincronizarResumenPorTipoFormulario(formType) {
    return (
        formType === FORM_TYPE.ESTADO_PEDIDO_RESUMEN ||
        formType === FORM_TYPE.INCIDENCIA ||
        formType === FORM_TYPE.PEDIDO_CONFLICTO
    );
}

// Refleja en la etiqueta global si el servicio está activo o pausado.
function sincronizarEstadoServicioGlobalAdmin(data) {
    if (typeof data.service_enabled !== 'boolean') return;
    const label = document.getElementById('admin-global-service-status');
    if (!label) return;

    label.classList.toggle('text-success', data.service_enabled);
    label.classList.toggle('text-danger', !data.service_enabled);
    label.textContent = data.service_enabled ? 'Servicio global activo' : 'Servicio global pausado';
}

// En asignación de repartidor reutilizamos la misma sincronización por snapshot.
function actualizarFilaPedidoResumen(form, data) {
    sincronizarFilaPedidoResumenDesdeSnapshot(data, form);
}

// Captura submits de formularios `.js-admin-async-form` en un único punto.
// Se usa para centralizar confirmaciones, llamadas fetch y actualización de UI.
// La estrategia es "optimista": actualiza la fila sin recargar toda la página.
function inicializarManejadoresAccion() {
    document.addEventListener('submit', function (event) {
        // Delegación para capturar formularios actuales y futuros renderizados por AJAX.
        const form = event.target.closest('.js-admin-async-form');
        if (!form) return;

        const formType = form.getAttribute('data-form-type');

        if (formType === FORM_TYPE.USUARIO) {
            // Confirmación para prevenir activaciones/desactivaciones accidentales.
            const botonUsuario = form.querySelector('.js-usuario-btn');
            const accion = botonUsuario ? botonUsuario.textContent.trim() : 'Actualizar';
            const confirmado = window.confirm(
                '¿Confirmas la acción: "' + accion + '" para este usuario?'
            );
            if (!confirmado) return;
        }

        if (formType === FORM_TYPE.USUARIO_ROL) {
            const filaUsuario = form.closest('tr');
            const selectRol = filaUsuario ? filaUsuario.querySelector('.js-usuario-rol-select') : null;
            const inputRolHidden = form.querySelector('.js-usuario-rol-hidden');
            const rolSeleccionado = selectRol ? selectRol.value : '';
            if (!rolSeleccionado) {
                mostrarToast('danger', 'Debes seleccionar un rol válido.');
                return;
            }
            if (inputRolHidden) {
                inputRolHidden.value = rolSeleccionado;
            }
            const confirmadoCambioRol = window.confirm(
                '¿Confirmas cambiar el rol de este usuario a "' + rolSeleccionado + '"?'
            );
            if (!confirmadoCambioRol) return;
        }

        if (formType === FORM_TYPE.ESTADO_PEDIDO_RESUMEN) {
            // Confirmación explícita por impacto operativo en el flujo del pedido.
            const selectEstado = form.querySelector('select[name="nuevo_estado"]');
            const estadoSeleccionado = selectEstado
                ? selectEstado.value.replaceAll('_', ' ')
                : 'nuevo estado';
            const confirmadoCambioEstado = window.confirm(
                '¿Confirmas cambiar manualmente el estado del pedido a "' +
                    estadoSeleccionado +
                    '"?'
            );
            if (!confirmadoCambioEstado) return;
        }

        // Cancelamos submit tradicional para manejar todo vía fetch.
        event.preventDefault();

        const botonSubmit = form.querySelector('button[type="submit"]');
        if (botonSubmit) {
            // Bloqueo del botón para evitar doble envío.
            botonSubmit.disabled = true;
        }

        fetch(form.action, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form),
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                if (!data.success) {
                    mostrarToast('danger', data.message || 'No se pudo completar la acción.');
                    return;
                }

                // Actualizaciones visuales por tipo de formulario.
                if (formType === FORM_TYPE.USUARIO) actualizarFilaUsuario(form);
                if (formType === FORM_TYPE.LIQUIDACION) actualizarFilaLiquidacion(form);
                if (formType === FORM_TYPE.PEDIDO_CONFLICTO) actualizarFilaPedidoConflicto(form);
                if (formType === FORM_TYPE.ASIGNACION_PEDIDO) actualizarFilaPedidoResumen(form, data);
                if (formType === FORM_TYPE.SERVICIO_GLOBAL) sincronizarEstadoServicioGlobalAdmin(data);
                if (debeSincronizarResumenPorTipoFormulario(formType) && data.estado) {
                    sincronizarFilaPedidoResumenDesdeSnapshot(data, form);
                }

                if (typeof data.pedidos_conflicto_count === 'number') {
                    // El contador global se sincroniza cuando backend lo informa.
                    sincronizarBadgesConflictosAdmin(data.pedidos_conflicto_count);
                }

                const mensajeExito = construirMensajeToastExitoAdmin(data);
                if (typeof data.pedidos_conflicto_count === 'number') {
                    // Si hubo impacto en conflictos, refrescamos su tabla antes del toast final.
                    cargarTablaPedidosConflicto()
                        .catch(function (err) {
                            console.error(err);
                        })
                        .finally(function () {
                            mostrarToast('success', mensajeExito);
                        });
                    return;
                }

                mostrarToast('success', mensajeExito);
            })
            .catch(function () {
                mostrarToast('danger', 'Error de conexión con el servidor.');
            })
            .finally(function () {
                if (botonSubmit) {
                    // Siempre reactivamos el botón aunque haya error.
                    botonSubmit.disabled = false;
                }
            });
    });
}
