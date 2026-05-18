/**
 * - Responsabilidad: Gestionar el estado del pedido en el navegador y actualizar la interfaz en tiempo real.
 * - Persistencia: 
 * Al cargar la página, debe buscar si existe un carrito previo en el localStorage. 
 * Si existe, cargarlo; si no, inicializar un array vacío.
 * - Gestión de Eventos:
 * Implementar delegación de eventos escuchando clics en el document para capturar cualquier botón con la clase .btn-add-cart.
 * Al pulsar "Añadir": Leer los dataset del botón, crear un objeto de producto y añadirlo al array (o sumar +1 si ya existe).
 * - Funciones Principales:
 * agregarProducto(): Añade items y actualiza el almacenamiento local.
 * renderizarCarrito(): La función más importante. Debe borrar el contenido actual del contenedor del carrito en el HTML 
 * y reconstruirlo recorriendo el array actual.
 * Cálculos: Debe recalcular el total sumando precio * cantidad de cada item en cada actualización.
 * - Estado del Botón: Si el carrito tiene al menos un item, activar el botón de "Confirmar y Pedir".
 */

// assets/js/carrito_carta_restaurante.js

document.addEventListener('DOMContentLoaded', function() {
    //Cargamos el carrito del almacenamiento del navegador
    let carrito = JSON.parse(localStorage.getItem('achoqcomo_carrito')) || [];
    renderizarCarrito();

    //Delegacion de eventos para los botones de añadir
    // Usamos delegación en el 'document' para asegurar que los botones dinámicos sean escuchados correctamente
    document.addEventListener('click', e => {
        const btnSumar = e.target.closest('.btn-sumar');
        if (btnSumar) {
            const producto = {
                id: btnSumar.dataset.id,
                nombre: btnSumar.dataset.nombre,
                precio: parseFloat(btnSumar.dataset.precio),
                cantidad: 1
            };
            agregarProducto(producto);
        }

        const btnRestar = e.target.closest('.btn-restar');
        if (btnRestar) {
            restarProducto(btnRestar.dataset.id);
        }
    });

    function agregarProducto(producto){
        // Extraemos los identificadores de la URL y la memoria para garantizar la exclusividad del pedido
        const urlParams = new URLSearchParams(window.location.search);
        const idRestaurantePagina = urlParams.get('id');
        const idRestauranteCarrito = localStorage.getItem('achoqcomo_restaurante_actual');

        // VALIDACIÓN DE CARRITO INDEPENDIENTE:
        // Si hay conflicto de restaurantes, no añadimos el producto y refrescamos para mostrar la alerta
        if (carrito.length > 0 && idRestauranteCarrito && idRestauranteCarrito !== idRestaurantePagina) {
            renderizarCarrito(); 
            return;
        } else if (carrito.length === 0) {
            // Anclamos el carrito a este restaurante específico si empezamos desde cero
            localStorage.setItem('achoqcomo_restaurante_actual', idRestaurantePagina);
        }

        // Comprobamos si el producto ya está en la lista para sumar cantidad
        const index = carrito.findIndex(item => item.id === producto.id);
        if(index === -1){
            carrito.push(producto);
        } else {
            carrito[index].cantidad++;
        }
        guardarYRefrescar();
    }

    function restarProducto(idProducto){
        const index = carrito.findIndex(item => item.id === idProducto);
        if(index !== -1){
            carrito[index].cantidad--;
            // Si la cantidad llega a cero, extraemos el objeto del array para limpiar el carrito
            if(carrito[index].cantidad <= 0){
                carrito.splice(index, 1);
            }
            guardarYRefrescar();
        }
    }

    function guardarYRefrescar(){
        localStorage.setItem('achoqcomo_carrito', JSON.stringify(carrito));
        
        // Liberamos el bloqueo del restaurante si el usuario vacía el carrito por completo
        if (carrito.length === 0) {
            localStorage.removeItem('achoqcomo_restaurante_actual');
        }
        
        renderizarCarrito();
    }

    function renderizarCarrito(){
        const lista = document.getElementById('lista-carrito');
        const totalTxt = document.getElementById('total-carrito');
        const btnFinalizar = document.getElementById('btn-finalizar');

        if(!lista){
            return;
        }

        // Sincronización bidireccional UI-Carrito: 
        // Reseteamos visualmente la carta y luego aplicamos el estado real del carrito
        document.querySelectorAll('.qty-display').forEach(display => display.innerText = '0');
        carrito.forEach(item => {
            const displayProducto = document.querySelector(`.control-cantidad[data-id="${item.id}"] .qty-display`);
            if(displayProducto){
                displayProducto.innerText = item.cantidad;
            }
        });

        // DETECCIÓN DE CONFLICTO PARA LA ALERTA VISUAL
        const urlParams = new URLSearchParams(window.location.search);
        const idRestaurantePagina = urlParams.get('id');
        const idRestauranteCarrito = localStorage.getItem('achoqcomo_restaurante_actual');
        let htmlAlerta = '';

        // Construcción dinámica de la alerta de peligro si se detecta un intento de mezcla de locales
        if (carrito.length > 0 && idRestauranteCarrito && idRestauranteCarrito !== idRestaurantePagina) {
            htmlAlerta = `
                <div class="alert alert-danger border-0 rounded-0 m-0 small">
                    <i class="bi bi-exclamation-octagon-fill me-2"></i>
                    Tienes productos de otro restaurante.
                    <button class="btn btn-sm btn-danger w-100 mt-2 fw-bold" onclick="vaciarYRecargar()">
                        Vaciar y pedir aquí
                    </button>
                </div>
            `;
        }

        if(carrito.length === 0){
            lista.innerHTML = '<li class="list-group-item text-center py-5 text-muted"><i class="bi bi-cart-x fs-1 d-block mb-2"></i>El carrito está vacío</li>';
            totalTxt.innerText = '0,00 €';
            btnFinalizar.disabled = true;
            return;
        }

        let html = htmlAlerta; // Empezamos con la alerta si existe
        let total = 0;

        carrito.forEach((item, index) => {
            const subtotal = item.precio * item.cantidad;
            total += subtotal;
            html += `
                <li class="list-group-item py-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div class="fw-bold text-dark text-truncate" style="max-width: 170px;">${item.nombre}</div>
                        <div class="fw-bold">${subtotal.toFixed(2)}€</div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        
                        <!-- Botones - cantidad + -->
                        <div class="input-group input-group-sm" style="width: 110px;">
                            <button class="btn btn-outline-danger" onclick="quitarUnidad(${index})">
                                <i class="bi bi-dash"></i>
                            </button>
                            <span class="input-group-text bg-white fw-bold justify-content-center" style="width: 40px;">
                                ${item.cantidad}
                            </span>
                            <button class="btn btn-outline-success" onclick="sumarUnidad(${index})">
                                <i class="bi bi-plus"></i>
                            </button>
                        </div>

                        <!-- Botón eliminar item -->
                        <button class="btn btn-link btn-sm p-0 text-danger text-decoration-none" onclick="quitarItem(${index})">
                            <i class="bi bi-trash"></i> Quitar
                        </button>
                    </div>
                </li>
            `;
        });

        lista.innerHTML = html;
        totalTxt.innerText = total.toFixed(2).replace('.', ',') + ' €';
        
        // Bloqueamos el botón de finalizar si hay conflicto de restaurantes
        btnFinalizar.disabled = (htmlAlerta !== '');

    }

    // Función para vaciar el carrito por completo cuando hay conflicto
    // Expuesta en el objeto global 'window' para ser accesible desde el HTML inyectado
    window.vaciarYRecargar = function() {
        carrito = [];
        localStorage.removeItem('achoqcomo_restaurante_actual');
        guardarYRefrescar();
    };

    // Función para eliminar un item del array (Se hace global para el 'onclick' del HTML inyectado)
    window.quitarItem = function(index) {
        carrito.splice(index, 1);
        guardarYRefrescar();
    };

    // Suma una unidad de un item desde el carrito lateral
    window.sumarUnidad = function(index) {
        carrito[index].cantidad++;
        guardarYRefrescar();
    };

    // Resta una unidad desde el carrito lateral, si llega a 0 elimina el item
    window.quitarUnidad = function(index) {
        carrito[index].cantidad--;
        if (carrito[index].cantidad <= 0) {
            carrito.splice(index, 1);
        }
        guardarYRefrescar();
    };

    // REDIRECCIÓN A LA PÁGINA DEL CARRITO (HEADER)
    const btnFinalizar = document.getElementById('btn-finalizar');
    
    if (btnFinalizar) {
        btnFinalizar.addEventListener('click', function() {
            // Protección de estado: evitamos clics dobles mientras se procesa la transición
            const originalText = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Cargando...';

            const urlParams = new URLSearchParams(window.location.search);
            const idRestaurante = urlParams.get('id');

            if (idRestaurante) {
                localStorage.setItem('achoqcomo_restaurante_actual', idRestaurante);
            }

            // Aplicamos un ligero retraso simulado para que el usuario perciba la acción de carga
            setTimeout(() => {
                window.location.href = '/carrito.php'; 
            }, 500); 
        });
    }
});

// Arquitectura: Detectamos si la página ha sido restaurada desde el "bfcache" 
// (Back-Forward Cache) del navegador cuando el usuario pulsa el botón de volver atrás.
window.addEventListener('pageshow', function(event) {
    if (event.persisted) {
        const btnFinalizar = document.getElementById('btn-finalizar');
        if (btnFinalizar) {
            // Descongelamos el botón y le devolvems su texto original
            btnFinalizar.disabled = false;
            btnFinalizar.innerHTML = 'Tramitar Pedido';
        }
    }
});