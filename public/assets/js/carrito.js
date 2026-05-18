const CLAVE = ['achoqcomo_carrito'];
const CLAVE_RESTAURANTE = ['achoqcomo_restaurante_actual'];
const COSTE_ENVIO = 2.99;

// Formatea cualquier numero como precio en euros.
function formatearPrecio(valor) {
    const numero = Number(valor ?? 0);
    return numero.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '€';
}

// Busca el carrito en localStorage, aceptando formato array o { items: [...] }.
function obtenerCarritoTemporal() {
    for (const clave of CLAVE) {
        const texto = localStorage.getItem(clave);
        if (!texto) continue;
        try {
            const valor = JSON.parse(texto);
            if (Array.isArray(valor)) {
                return { clave, productos: valor };
            }
            if (valor && Array.isArray(valor.items)) {
                return { clave, productos: valor.items };
            }
        } catch (_error) {
            return { clave, productos: [] };
        }
    }
    return { clave: CLAVE[0], productos: [] };
}

// Busca el id_restaurante en el segundo localStorage (achoqcomo_restaurante_actual)
function obtenerIdRestaurante() {
    for (const clave of CLAVE_RESTAURANTE) {
        const texto = localStorage.getItem(clave);
        if (!texto) continue;
        try {
            const idRestaurante = Number(texto);
            return Number.isInteger(idRestaurante) && idRestaurante > 0 ? idRestaurante : null;
        } catch (_error) {
            return null;
        }
    }
    return null;
}

// Guarda el carrito temporal en la clave detectada.
function guardarCarritoTemporal(clave, productos) {
    localStorage.setItem(clave, JSON.stringify(productos));
}

// Muestra mensajes de informacion o advertencia en la vista.
function mostrarAlerta(tipo, mensaje) {
    const cajaInfo = document.getElementById('carrito-alerta-info');
    const cajaWarning = document.getElementById('carrito-alerta-warning');
    const textoInfo = document.getElementById('carrito-alerta-info-texto');
    const textoWarning = document.getElementById('carrito-alerta-warning-texto');

    if (!cajaInfo || !cajaWarning || !textoInfo || !textoWarning) return;

    cajaInfo.classList.add('d-none');
    cajaWarning.classList.add('d-none');

    if (!mensaje) return;

    if (tipo === 'warning') {
        textoWarning.textContent = mensaje;
        cajaWarning.classList.remove('d-none');
        return;
    }

    textoInfo.textContent = mensaje;
    cajaInfo.classList.remove('d-none');
}

// Renderiza productos y totales del carrito ya validado.
function renderizarCarrito(productos, totales) {
    const cuerpoTabla = document.getElementById('carrito-items-body');
    const subtotalEl = document.getElementById('carrito-subtotal');
    const totalEl = document.getElementById('carrito-total');
    const envioEl = document.getElementById('carrito-envio');
    const botonFinalizar = document.getElementById('btn-finalizar-pedido');

    if (!cuerpoTabla || !subtotalEl || !totalEl || !envioEl || !botonFinalizar) return;

    if (!Array.isArray(productos) || productos.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">Tu carrito esta vacio.</td></tr>';
        subtotalEl.textContent = formatearPrecio(0);
        envioEl.textContent = formatearPrecio(0);
        totalEl.textContent = formatearPrecio(0);
        botonFinalizar.disabled = true;
        return;
    }

    cuerpoTabla.innerHTML = productos.map((producto) => {
        const cantidad = Number(producto.cantidad);
        const precio = Number(producto.precio);
        const subtotalLinea = cantidad * precio;
        return `
            <tr>
                <td>${producto.nombre}</td>
                <td class="text-center">${cantidad}</td>
                <td class="text-end">${formatearPrecio(precio)}</td>
                <td class="text-end">${formatearPrecio(subtotalLinea)}</td>
            </tr>
        `;
    }).join('');

    subtotalEl.textContent = formatearPrecio(totales.subtotal);
    envioEl.textContent = formatearPrecio(totales.envio);
    totalEl.textContent = formatearPrecio(totales.total);
    botonFinalizar.disabled = false;
}

// Valida en servidor que id, precio y cantidad no se hayan manipulado.
async function validarCarritoEnServidor(productos, idRestaurante) {
    const respuesta = await fetch('/api/carrito/validar.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ items: productos, id_restaurante: idRestaurante }),
    });

    let datos = null;
    try {
        datos = await respuesta.json();
    } catch (_error) {
        datos = null;
    }

    if (!respuesta.ok || !datos?.ok) {
        throw new Error(datos?.message || 'No se pudo validar el carrito.');
    }

    return datos;
}

// Crea el pedido en servidor tras una ultima validacion.
async function finalizarPedidoEnServidor(productos, idRestaurante) {
    const respuesta = await fetch('/api/carrito/finalizar_pedido.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ items: productos, id_restaurante: idRestaurante }),
    });

    let datos = null;
    try {
        datos = await respuesta.json();
    } catch (_error) {
        datos = null;
    }

    if (!respuesta.ok || !datos?.ok) {
        throw new Error(datos?.message || 'No se pudo finalizar el pedido.');
    }

    return datos;
}

// Inicializa eventos y flujo de carga del carrito temporal.
async function inicializarCarrito() {
    const { clave, productos } = obtenerCarritoTemporal();
    const idRestaurante = obtenerIdRestaurante();
    const botonVaciar = document.getElementById('btn-vaciar-carrito');
    const botonFinalizar = document.getElementById('btn-finalizar-pedido');
    let productosActuales = Array.isArray(productos) ? productos : [];

    if (botonVaciar) {
        botonVaciar.addEventListener('click', () => {
            guardarCarritoTemporal(clave, []);
            renderizarCarrito([], { subtotal: 0, envio: 0, total: 0 });
            mostrarAlerta('info', 'Carrito vaciado correctamente.');
        });
    }

    if (botonFinalizar) {
        botonFinalizar.addEventListener('click', async () => {
            if (!idRestaurante) {
                mostrarAlerta('warning', 'No se pudo identificar el restaurante del pedido.');
                return;
            }

            try {
                botonFinalizar.disabled = true;
                await finalizarPedidoEnServidor(productosActuales, idRestaurante);
                guardarCarritoTemporal(clave, []);
                mostrarAlerta('info', 'Pedido creado correctamente. Te llevamos al checkout.');
                window.location.href = '/checkout.php';
            } catch (error) {
                console.error(error);
                mostrarAlerta('warning', 'No se pudo finalizar el pedido. Vuelve a intentarlo.');
            } finally {
                botonFinalizar.disabled = false;
            }
        });
    }

    if (!Array.isArray(productos) || productos.length === 0) {
        renderizarCarrito([], { subtotal: 0, envio: 0, total: 0 });
        mostrarAlerta('info', 'No hay productos en el carrito temporal.');
        return;
    }

    try {
        if (!idRestaurante) {
            throw new Error('Restaurante no válido.');
        }

        const datos = await validarCarritoEnServidor(productos, idRestaurante);
        const productosSaneados = Array.isArray(datos.items) ? datos.items : [];
        const totales = datos.totals || { subtotal: 0, envio: COSTE_ENVIO, total: COSTE_ENVIO };
        productosActuales = productosSaneados;

        // Persistimos solo el carrito ya validado por backend.
        guardarCarritoTemporal(clave, productosSaneados);
        renderizarCarrito(productosSaneados, totales);

        if (Array.isArray(datos.removed_items) && datos.removed_items.length > 0) {
            mostrarAlerta('warning', 'Algunos productos fueron retirados del carrito por cambios de precio o disponibilidad.');
            return;
        }
        mostrarAlerta('info', 'Carrito verificado correctamente.');
    } catch (error) {
        console.error(error);
        renderizarCarrito([], { subtotal: 0, envio: 0, total: 0 });
        mostrarAlerta('warning', 'No se pudo validar el carrito. Vuelve a intentarlo.');
    }
}

document.addEventListener('DOMContentLoaded', inicializarCarrito);
