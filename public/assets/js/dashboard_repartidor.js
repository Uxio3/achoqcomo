// /assets/js/dashboard_repartidor.js

document.addEventListener("DOMContentLoaded", () => {
    cargarDashboard();
    setInterval(cargarDashboard, 10000); // cada 10s
});

async function cargarDashboard() {
    try {
        const response = await fetch("../api/dashboard_repartidor/dashboard_data.php", {
            credentials: 'same-origin'
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        
        const data = await response.json();

        actualizarResumen(data);
        actualizarPedidosActivos(data.pedidosActivos || (data.pedidoActual ? [data.pedidoActual] : []));
        actualizarBolsa(data.pedidosDisponibles);
        actualizarHistorial(data.historialHoy);

    } catch (error) {
        console.error("Error actualizando dashboard:", error);
    }
}


// MÉTRICAS
function actualizarResumen(data) {
    document.querySelector("#gananciasHoy").innerText = data.gananciasHoy + "€";
    document.querySelector("#pedidosHoy").innerText = data.pedidosEntregadosHoy + " pedidos";
    document.querySelector("#pedidosDisponiblesCount").innerText = data.pedidosDisponibles.length;

    const activos = Array.isArray(data.pedidosActivos) ? data.pedidosActivos.length : (data.pedidoActual ? 1 : 0);
    const estado = activos > 0 ? `En reparto (${activos})` : "Libre";
    document.querySelector("#estadoRepartidor").innerText = estado;
}


// PEDIDOS ACTIVOS
function actualizarPedidosActivos(pedidos) {
    const contenedor = document.querySelector("#pedido-actual-content");

    if (!Array.isArray(pedidos) || pedidos.length === 0) {
        contenedor.innerHTML = `<div class="text-muted text-center p-4">Sin pedidos activos</div>`;
        return;
    }

    contenedor.innerHTML = pedidos.map(pedido => `
        <div class="text-start">
            <div class="d-flex justify-content-between align-items-start gap-3">
                <div>
                    <p class="mb-1"><strong>Pedido:</strong> ${pedido.id}</p>
                    <p class="mb-1"><strong>Restaurante:</strong> ${pedido.restaurante}</p>
                    <p class="mb-1"><strong>Cliente:</strong> ${pedido.cliente}</p>
                    <p class="mb-1"><strong>Entregar en:</strong> ${pedido.direccion_entrega}</p>
                    <p class="mb-0"><strong>Total:</strong> ${pedido.total} €</p>
                </div>
                <div class="text-end">
                    <span class="badge ${pedido.estado === 'en_camino' ? 'bg-warning text-dark' : 'bg-info'}">
                        ${pedido.estado === 'en_camino' ? 'En camino' : 'Asignado'}
                    </span>
                </div>
            </div>
            <div class="mt-3">
                ${botonesEstado(pedido)}
            </div>
        </div>
        <hr class="my-4">
    `).join("").replace(/<hr class="my-4">\s*$/,'');
}


// BOTONES DINÁMICOS
function botonesEstado(pedido) {
    if (pedido.estado === "asignado_repartidor") {
        return `<button onclick="cambiarEstado(${pedido.id}, 'en_camino')" class="btn btn-warning">En camino</button>`;
    }

    if (pedido.estado === "en_camino") {
        return `<button onclick="cambiarEstado(${pedido.id}, 'entregado')" class="btn btn-success">Entregado</button>`;
    }

    return "";
}


// BOLSA DE TRABAJO
function actualizarBolsa(pedidos) {
    const lista = document.querySelector("#bolsa-list");

    if (!pedidos.length) {
        lista.innerHTML = `<div class="text-muted text-center">Sin pedidos disponibles</div>`;
        return;
    }

    lista.innerHTML = pedidos.map(p => `
        <div class="list-group-item d-flex justify-content-between align-items-center">
            <div>
                <strong>${p.id}</strong>
                <strong>${p.restaurante}</strong><br>
                <small><strong>Direccion del restaurante: </strong>${p.direccion_restaurante}</small><br>
                <small><strong>Direccion de entrega: </strong>${p.direccion_entrega}</small>
                <small><strong>Total: </strong>${p.total}€</small>
            </div>
            <button onclick="aceptarPedido(${p.id})" class="btn btn-primary btn-sm">
                Aceptar pedido
            </button>
        </div>
    `).join("");
}


//HISTORIAL DE PEDIDOS
function actualizarHistorial(pedidos) {
    const contenedor = document.querySelector("#historial-list");

    if (!pedidos.length) {
        contenedor.innerHTML = `<div class="text-muted text-center">Sin pedidos entregados hoy</div>`;
        return;
    }

    contenedor.innerHTML = pedidos.map(p => `
        <div class="list-group-item">
            <div class="d-flex justify-content-between">
                <div>
                    <strong>Pedido #${p.id}</strong><br>
                    <strong>${p.restaurante}</strong><br>
                    <strong>Total:</strong> ${p.total}€<br>
                    <small>${p.direccion_entrega}</small>
                </div>
                <div class="text-end">
                    <span class="badge bg-success">Entregado</span><br>
                    <small>${p.updated_at}</small>
                </div>
            </div>
        </div>
    `).join("");
}

// APIs de interacción
async function aceptarPedido(id) {
    try {
        const response = await fetch("../api/dashboard_repartidor/aceptar_pedido.php", {
            method: "POST",
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ pedido_id: id })
        });
        
        const result = await response.json();

        if (!result.success) {
            console.error(result.error);
            return;
        }
        //console.log("Aceptar pedido respuesta:", result);
        
        cargarDashboard();
    } catch (error) {
        //console.error("Error al aceptar pedido:", error);
    }
}

async function cambiarEstado(id, estado) {
    try {
        const response = await fetch("../api/dashboard_repartidor/cambiar_estado.php", {
            method: "POST",
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ pedido_id: id, estado })
        });
        
        const result = await response.json();

        if (!result.success) {
            console.error(result.error);
            return;
        }
        //console.log("Cambiar estado respuesta:", result);
        
        cargarDashboard();
    } catch (error) {
        //console.error("Error al cambiar estado:", error);
    }
}