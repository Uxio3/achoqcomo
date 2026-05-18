// TODO: Mejorar la recogida de errores y mostrar mensajes al usuario.

// Función para crear un ID de categoría a partir del nombre de la categoría
function crearIdCategoria(nombre) {
    // Se genera un ID único y limpio para usarlo en HTML (id del checkbox y label)
    return 'cat-' + nombre
        .toLowerCase() // Convierte todo a minúsculas
        .normalize("NFD").replace(/[\u0300-\u036f]/g, "") // Elimina tildes (ej: á → a)
        .replace(/[^a-z0-9]+/g, '-') // Sustituye espacios y caracteres raros por "-"
        .replace(/^-+|-+$/g, ''); // Elimina guiones al inicio o final
}



function renderizarCategorias(categorias) {
    // Obtenemos el contenedor donde se pintarán los checkboxes
    const contenedor = document.getElementById("filtro-categorias-container");
    
    // Limpiamos el contenido previo
    contenedor.innerHTML = "";

    // Recorremos todas las categorías recibidas del backend
    categorias.forEach(categoria => {
        // Generamos un id de HTML limpio a partir del nombre (sin tildes ni espacios)
        const id = crearIdCategoria(categoria.nombre); // antes: crearIdCategoria(categoria)

        // Insertamos dinámicamente el checkbox con su label
        contenedor.innerHTML += `
            <div class="form-check">
                <input class="form-check-input" type="checkbox"
                    name="filtro-categoria"
                    id="${id}"
                    value="${categoria.id}">   <!-- antes: value="${categoria}" -->
                <label class="form-check-label" for="${id}">
                    ${categoria.nombre}        <!-- antes: ${categoria} -->
                </label>
            </div>
        `;
    });
}

// Función para obtener los filtros seleccionados por el usuario
function getFiltrosSeleccionados() {
    // Obtiene el valor seleccionado de disponibilidad (abiertos/cerrados)
    // Si no hay ninguno seleccionado, por defecto será "abiertos"
    const disponibilidad = document.querySelector('input[name="filtro-disponibilidad"]:checked')?.value || 'abiertos';

    // Obtiene todas las categorías seleccionadas (checkboxes marcados)
    // Se convierten en un array con sus valores (IDs)
    const categorias = Array.from(
        document.querySelectorAll('input[name="filtro-categoria"]:checked')
    ).map(input => input.value);

    // Devuelve un objeto con ambos filtros
    return { disponibilidad, categorias };
}


// Función para obtener los restaurantes desde el backend (getRestaurant.php)
function getRestaurant() {
    // Obtenemos los filtros actuales del usuario
    const filtros = getFiltrosSeleccionados();

    // Creamos los parámetros de la URL
    const params = new URLSearchParams();
    params.append('disponibilidad', filtros.disponibilidad);

    // Si hay categorías seleccionadas, las añadimos separadas por comas
    if (filtros.categorias.length > 0) {
        params.append('categorias', filtros.categorias.join(','));
    }

    // Petición al backend con los filtros
    fetch(`./api/getRestaurant.php?${params.toString()}`)
        .then(response => {
            // Comprobamos si la respuesta es correcta
            if (!response.ok) {
                throw new Error(`Error HTTP: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            // Contenedor donde se mostrarán los restaurantes
            const contenedor = document.getElementById("restaurantes-container");
            contenedor.innerHTML = "";

            // Si no hay resultados, mostramos mensaje
            if (!Array.isArray(data) || data.length === 0) {
                contenedor.innerHTML = `
                    <div class="col-12">
                        <div class="alert alert-warning mb-0">
                            No se han encontrado restaurantes con los filtros seleccionados.
                        </div>
                    </div>
                `;
                return;
            }

            // Recorremos cada restaurante recibido
            data.forEach(restaurante => {
                // Normalizamos el estado (abierto/cerrado)
                const estadoNormalizado = String(restaurante.estado || '').trim().toLowerCase();

                // Asignamos clase visual según estado
                const claseEstado = estadoNormalizado === 'abierto' ? 'bg-success' : 'bg-danger';

                // Capitalizamos la primera letra del estado
                const textoEstado = estadoNormalizado
                    ? estadoNormalizado.charAt(0).toUpperCase() + estadoNormalizado.slice(1)
                    : 'Sin estado';

                // Insertamos la tarjeta del restaurante
                // Insertamos la tarjeta del restaurante
                contenedor.innerHTML += `
                    <div class="col-md-6 col-lg-4">
                        <a href="restaurante/carta_restaurante.php?id=${restaurante.id}" class="text-decoration-none text-dark">
                            <div class="card h-100 shadow-sm">
                                <div class="position-relative">
                                    <img src="${restaurante.logo}" class="card-img-top"
                                        alt="${restaurante.nombre_restaurante}"
                                        class="aqc-rest-card-img">
                                </div>
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title">${restaurante.nombre_restaurante}</h5>
                                    <p class="card-text flex-grow-1 aqc-minh-60">
                                        ${restaurante.descripcion ?? ''}
                                    </p>
                                    <div class="mt-auto">
                                        <span class="badge ${claseEstado}">
                                            ${textoEstado}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                `;
            });
            // re-aplicamos el buscador por si el usuario ya tenía texto escrito
            const inputBusqueda = document.getElementById("busqueda-restaurantes");
            if (inputBusqueda && inputBusqueda.value.trim() !== '') {
                inputBusqueda.dispatchEvent(new Event('input'));
            }
        })
        .catch(error => {
            // Manejo de errores (solo consola por ahora)
            console.error("Error al obtener los restaurantes:", error);
        });
}





function cargarCategorias() {
    // Petición al backend para obtener las categorías
    return fetch('./api/getCategories.php')
        .then(response => {
            // Comprobamos si la respuesta es correcta
            if (!response.ok) {
                throw new Error(`Error HTTP: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            // Si los datos no son un array, salimos
            if (!Array.isArray(data)) {
                return;
            }

            // Pintamos las categorías en el HTML
            renderizarCategorias(data);

            // Añadimos evento a cada checkbox para actualizar resultados al cambiar
            document.querySelectorAll('input[name="filtro-categoria"]').forEach(input => {
                input.addEventListener('change', getRestaurant);
            });
        })
        .catch(error => {
            // Manejo de errores
            console.error("Error al obtener las categorías:", error);
        });
}





function inicializarFiltros() {
    // Evento para los radios de disponibilidad (abiertos/cerrados)
    document.querySelectorAll('input[name="filtro-disponibilidad"]').forEach(input => {
        input.addEventListener('change', getRestaurant);
    });

    // Botón para limpiar filtros
    const btnLimpiar = document.getElementById("btn-limpiar-filtros");
    if (btnLimpiar) {
        btnLimpiar.addEventListener('click', () => {
            // Se marca por defecto "abiertos"
            document.getElementById("disponibilidad-abiertos").checked = true;

            // Se desmarcan todas las categorías
            document.querySelectorAll('input[name="filtro-categoria"]').forEach(input => {
                input.checked = false;
            });

            // Se vuelven a cargar los restaurantes sin filtros
            getRestaurant();
        });
    }
}




// Función que filtra visualmente las cards de restaurantes según el texto del buscador.
// No hace ninguna petición al servidor, trabaja solo con el HTML ya renderizado.
function inicializarBuscador() {
    const inputBusqueda = document.getElementById("busqueda-restaurantes");
    const btnBuscar = document.getElementById("btn-buscar");

    // Función que aplica el filtro visual
    function filtrarRestaurantes() {
        // Obtenemos el texto escrito, en minúsculas y sin espacios extra
        const textoBusqueda = inputBusqueda.value.trim().toLowerCase();

        // Seleccionamos todas las cards renderizadas (cada col-md-6 col-lg-4)
        const cards = document.querySelectorAll("#restaurantes-container .col-md-6");

        cards.forEach(card => {
            // Buscamos el nombre del restaurante dentro de la card
            const nombre = card.querySelector(".card-title")?.textContent.trim().toLowerCase() ?? '';

            // Si el nombre contiene el texto buscado, mostramos la card, si no, la ocultamos
            if (nombre.includes(textoBusqueda)) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });

        // Comprobamos si todas las cards están ocultas para mostrar mensaje de "sin resultados"
        const hayVisibles = Array.from(cards).some(card => card.style.display !== 'none');
        const contenedor = document.getElementById("restaurantes-container");

        // Eliminamos el mensaje previo si existía
        const mensajePrevio = document.getElementById("mensaje-sin-resultados-busqueda");
        if (mensajePrevio) mensajePrevio.remove();

        // Si no hay ninguna card visible, mostramos mensaje
        if (!hayVisibles && cards.length > 0) {
            contenedor.insertAdjacentHTML('beforeend', `
                <div class="col-12" id="mensaje-sin-resultados-busqueda">
                    <div class="alert alert-warning mb-0">
                        No se han encontrado restaurantes con el nombre "<strong>${inputBusqueda.value.trim()}</strong>".
                    </div>
                </div>
            `);
        }
    }

    // SI QUEREMOS HACERLO DINÁMICO, LO COMENTO POR SI LO QUEREMOS EN EL FUTURO
    // Se activa al escribir (en tiempo real)
    // inputBusqueda.addEventListener('input', filtrarRestaurantes);

    // Se activa también al pulsar el botón "Buscar"
    btnBuscar.addEventListener('click', filtrarRestaurantes);

    // Se activa al pulsar Enter en el input
    inputBusqueda.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') filtrarRestaurantes();
    });
}




// Cuando el DOM está completamente cargado
document.addEventListener('DOMContentLoaded', async function () {
    // Solo la home lista restaurantes; el resto de páginas incluyen este script vía footer.
    if (!document.getElementById('restaurantes-container')) {
        return;
    }

    inicializarFiltros();   // Inicializamos eventos de filtros

    inicializarBuscador();  // Inicializamos el buscador para filtrar por nombre
  
    await cargarCategorias();   // Cargamos categorías desde backend
    
    getRestaurant();    // Cargamos restaurantes iniciales

});