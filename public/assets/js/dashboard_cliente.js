// Función para formatear el precio
function formatPrice(value) {
    const n = Number(value ?? 0);
    return n.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '€';
}

// Función para renderizar el detalle del pedido actual
function renderPedidoActualDetalle(pedidoDetalle) {
    const container = document.getElementById('pedido-actual-detalle-content');
    if (!container) return;

    // Si no hay pedido activo, mostrar mensaje y ocultar detalles.
    if (!pedidoDetalle) {
        container.innerHTML = '<p class="text-muted mb-0">No hay un pedido activo en este momento.</p>';
        return;
    }

    // Obtener el estado del pedido
    const estadoLabel = String(pedidoDetalle.estado_label || '')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, c => c.toUpperCase());

    // Si hay pedido activo, mostrar detalles del pedido
    const lineasHtml = Array.isArray(pedidoDetalle.lineas) && pedidoDetalle.lineas.length > 0
        ? `
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th class="text-center">Cantidad</th>
                            <th class="text-end">Precio</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${pedidoDetalle.lineas.map(linea => {
                            const cantidad = Number(linea.cantidad ?? 0);
                            const precio = Number(linea.precio_unitario ?? 0);
                            const subtotal = cantidad * precio;
                            return `
                                <tr>
                                    <td>${linea.producto ?? ''}</td>
                                    <td class="text-center">${cantidad}</td>
                                    <td class="text-end">${formatPrice(precio)}</td>
                                    <td class="text-end">${formatPrice(subtotal)}</td>
                                </tr>
                            `;
                        }).join('')}
                    </tbody>
                </table>
            </div>
        `
        : '<p class="text-muted mb-0">Este pedido no tiene líneas disponibles.</p>';

    // Si el pedido se puede cancelar, mostrar el botón de cancelación
    const cancelarHtml = pedidoDetalle.puede_cancelar
        ? `
            <form action="../api/dashboard_cliente/cancelar_pedido.php" method="POST" class="mt-3">
                <input type="hidden" name="pedido_id" value="${Number(pedidoDetalle.id)}">
                <button type="submit" class="btn btn-outline-danger btn-sm">Cancelar pedido</button>
            </form>
        `
        : '<p class="text-muted mb-0 mt-2">Ya no puedes cancelar este pedido porque el restaurante lo ha aceptado o está en proceso.</p>';

    // Mostrar el detalle del pedido
    container.innerHTML = `
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <p class="mb-1"><strong>Pedido:</strong> #${Number(pedidoDetalle.id)}</p>
                <p class="mb-0"><strong>Restaurante:</strong> ${pedidoDetalle.restaurante ?? ''}</p>
            </div>
            <div class="text-md-end">
                <span class="badge bg-secondary">${estadoLabel}</span>
                <p class="mb-0 mt-1"><strong>Total:</strong> ${formatPrice(pedidoDetalle.total)}</p>
            </div>
        </div>
        ${lineasHtml}
        ${cancelarHtml}
    `;
}

// Función para actualizar la sección de estado del pedido con los datos recibidos
function renderPedidoStatus(data) {
    // Actualizar la sección de estado del pedido con los datos recibidos
    // data.pedidoActual tendrá información del pedido activo, incluyendo el restaurante, total, estado y barra de progreso
    const progressContainer = document.getElementById('pedido-estado-progreso');
    const restauranteEl = document.getElementById('pedido-restaurante');
    const totalEl = document.getElementById('pedido-total');
    const noActivoEl = document.getElementById('pedido-estado-sin-activo');
    let estadoTextoEl = document.getElementById('pedido-estado-texto');
    const horaTextoEl = document.getElementById('hora-estimada-texto');

    // Si no hay pedido activo, mostrar mensaje y ocultar detalles. Si hay pedido activo, mostrar detalles y barra de progreso.
    if (!data.pedidoActual) {
        if (progressContainer) progressContainer.innerHTML = '<p class="text-muted">No tienes pedidos activos.</p>';
        if (restauranteEl) restauranteEl.textContent = '-';
        if (totalEl) totalEl.textContent = '-';
        if (estadoTextoEl) estadoTextoEl.remove();
    } else {
        if (noActivoEl) noActivoEl.remove();
        if (restauranteEl) restauranteEl.textContent = data.pedidoActual.restaurante;
        if (totalEl) totalEl.textContent = data.pedidoActual.total + '€';
        if (progressContainer) {

            // Renderizar la barra de progreso basada en el estado actual del pedido.
            // Cada paso tendrá una clase para indicar si está completado o no.
            // data.pedidoActual.barra es un array de objetos con {label, class, width} para cada paso del proceso
            // Se usa map para generar el HTML de cada sección de la barra de progreso y luego se une todo con join('')
            progressContainer.innerHTML = data.pedidoActual.barra.map(step =>
                `<div class="progress-bar ${step.class}" role="progressbar" style="width: ${step.width}%" title="${step.label}">
                    <span class="pedido-step-label-full">${step.label}</span>
                </div>`
            ).join('');
        }

        if (data.pedidoActual.rechazado) {
            if (!estadoTextoEl && progressContainer) {
                progressContainer.insertAdjacentHTML('afterend', '<p id="pedido-estado-texto" class="mb-2 text-danger fw-bold">Rechazado</p>');
            }
        } else if (estadoTextoEl) {
            estadoTextoEl.remove();
        }
    }

    if (horaTextoEl) { 
        horaTextoEl.textContent = data.horaEstimada || 'Sin pedido activo u hora estimada disponible';
    }

    renderPedidoActualDetalle(data.pedidoActualDetalle || null);
}

// Función para obtener el estado del pedido desde el servidor y actualizar la interfaz
function fetchPedidoStatus() {
    // Usamos URL absoluta para evitar problemas con rutas relativas según el endpoint desde el que se sirva la página.
    fetch('/api/dashboard_cliente/pedido_status.php')
        .then(resp => resp.ok ? resp.json() : Promise.reject(resp.statusText))
        .then(renderPedidoStatus)
        .catch(err => console.error('Error actualizando estado del pedido:', err));
}

function mostrarModalMensajeCliente(titulo, mensaje, variant) {
    const header = document.getElementById('modalMensajeClienteHeader');
    const tituloEl = document.getElementById('tituloModalMensajeCliente');
    const textoEl = document.getElementById('modalMensajeClienteTexto');
    const modalEl = document.getElementById('modalMensajeCliente');
    if (!header || !tituloEl || !textoEl || !modalEl) return;

    const closeWhite = variant === 'danger' || variant === 'success';
    header.className = 'modal-header';
    if (variant === 'danger') {
        header.classList.add('bg-danger', 'text-white');
    } else if (variant === 'success') {
        header.classList.add('bg-success', 'text-white');
    } else {
        header.classList.add('bg-secondary', 'text-white');
    }

    const btnClose = header.querySelector('.btn-close');
    if (btnClose) {
        btnClose.classList.toggle('btn-close-white', closeWhite);
    }

    tituloEl.textContent = titulo;
    textoEl.textContent = mensaje;
    bootstrap.Modal.getOrCreateInstance(modalEl).show();
}

function prepararRepetirYEnviar() {
    const botones = document.querySelectorAll('.js-repetir-y-enviar');
    const modalConfirmEl = document.getElementById('modalConfirmRepetirPedido');
    const inputId = document.getElementById('repetirPedidoId');
    const textoConfirm = document.getElementById('text-confirm-repetir-pedido');
    const btnConfirm = document.getElementById('btn-confirm-repetir-pedido');

    if (!botones.length || !modalConfirmEl || !inputId || !textoConfirm) return;

    const modalConfirm = bootstrap.Modal.getOrCreateInstance(modalConfirmEl);

    botones.forEach((boton) => {
        boton.addEventListener('click', () => {
            const pedidoId = Number(boton.dataset.pedidoId ?? 0);
            if (!Number.isInteger(pedidoId) || pedidoId <= 0) {
                mostrarModalMensajeCliente(
                    'No se puede repetir',
                    'No se pudo identificar el pedido a repetir.',
                    'danger'
                );
                return;
            }

            inputId.value = String(pedidoId);
            textoConfirm.textContent =
                '¿Quieres volver a pedir estos mismos platos en el mismo restaurante? Se creará un pedido nuevo y se enviará al restaurante.';

            modalConfirm.show();
        });
    });

    if (!btnConfirm) return;

    btnConfirm.addEventListener('click', async () => {
        const pedidoId = Number(inputId.value ?? 0);
        if (!Number.isInteger(pedidoId) || pedidoId <= 0) {
            modalConfirm.hide();
            mostrarModalMensajeCliente(
                'No se puede repetir',
                'No se pudo identificar el pedido a repetir.',
                'danger'
            );
            return;
        }

        const originalHtml = btnConfirm.innerHTML;
        btnConfirm.disabled = true;
        btnConfirm.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Procesando...';

        try {
            const respuesta = await fetch('/api/dashboard_cliente/repetir_pedido.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ pedido_id: pedidoId }),
            });

            let datos = null;
            try {
                datos = await respuesta.json();
            } catch (_error) {
                datos = null;
            }

            if (!respuesta.ok || !datos?.ok) {
                throw new Error(datos?.message || 'No se pudo repetir el pedido.');
            }

            modalConfirm.hide();
            window.location.reload();
        } catch (error) {
            console.error(error);
            modalConfirm.hide();
            mostrarModalMensajeCliente(
                'No se pudo repetir',
                error?.message || 'No se pudo repetir el pedido. Vuelve a intentarlo.',
                'danger'
            );
        } finally {
            btnConfirm.disabled = false;
            btnConfirm.innerHTML = originalHtml;
        }
    });
}

// Ejecutar la función de actualización al cargar la página y luego cada 10 segundos para mantener la información actualizada
document.addEventListener('DOMContentLoaded', () => {
    fetchPedidoStatus();
    prepararRepetirYEnviar();
    setInterval(fetchPedidoStatus, 10000);
});

    // FIX UI/UX: AUTO-CERRAR MENÚ EN MÓVIL
    // Arquitectura UX: Solución a la accesibilidad nativa de Bootstrap.
    // Al cerrar el Offcanvas, Bootstrap devuelve el foco al botón hamburguesa, 
    // provocando un salto brusco hacia arriba. Este script lo intercepta y lo corrige.
    document.querySelectorAll('#sidebarMenu .nav-link').forEach(enlace => {
        enlace.addEventListener('click', function(e) {
            
            // Solo aplicamos esta lógica si estamos en un móvil/tablet
            if (window.innerWidth < 992) {
                
                // Evitamos el salto brusco instantáneo del navegador
                e.preventDefault(); 
                
                // Guardamos a dónde quiere ir el usuario (ej: "#mis-datos")
                const targetId = this.getAttribute('href'); 
                
                // Cerramos el menú simulando un clic nativo en la "X"
                const btnCerrar = document.querySelector('#sidebarMenu .btn-close');
                if (btnCerrar) btnCerrar.click();

                // Esperamos 350 milisegundos a que el menú termine su animación de 
                // cierre y Bootstrap haya terminado de pelearse con el "foco".
                setTimeout(() => {
                    const destino = document.querySelector(targetId);
                    if (destino) {
                        // Scroll : Calculamos la posición de la sección, 
                        // pero le restamos 90 píxeles para que la barra blanca flotante 
                        // de arriba no tape el título de la tarjeta.
                        const offsetTop = destino.getBoundingClientRect().top + window.scrollY - 90;
                        window.scrollTo({ top: offsetTop, behavior: 'smooth' });
                    }
                }, 350);
            }
        });
    });