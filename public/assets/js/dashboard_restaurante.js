// public/assets/js/dashboard_restaurante.js

/**
 * CONTROLADOR FRONTEND: Dashboard del Restaurante
 * Este script maneja toda la interactividad de la vista (UI/UX) y las
 * comunicaciones asíncronas (AJAX vía Fetch API) con el backend.
 */

document.addEventListener('DOMContentLoaded', function() {

    // FUNCIÓN MAESTRA PARA MOSTRAR NOTIFICACIONES TOAST
    function mostrarToast(mensaje, tipo = 'danger') {
        // Compatibilidad: prioriza el toast nuevo, pero soporta el antiguo.
        const toastEl = document.getElementById('appToast') || document.getElementById('restauranteActionToast');
        const toastMessage = document.getElementById('toastMessage') || document.getElementById('restauranteActionToastBody');
        
        if (toastEl && toastMessage) {
            // Usamos classList para NO borrar las clases internas de animación de Bootstrap
            toastEl.classList.remove('bg-danger', 'bg-success', 'bg-warning', 'bg-info', 'bg-primary');
            toastEl.classList.add('bg-' + tipo); // Añadimos el nuevo color
            
            // Añadimos el texto y el icono
            const icono = tipo === 'success' ? '<i class="bi bi-check-circle-fill me-2"></i>' : '<i class="bi bi-exclamation-triangle-fill me-2"></i>';
            toastMessage.innerHTML = icono + mensaje;
            
            // Forzamos que el contenedor flote por encima de los modales oscuros
            toastEl.parentElement.style.zIndex = "9999";
            
            // Mostramos el Toast de la forma oficial de Bootstrap 5
            const toast = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3500 });
            toast.show();
        } else {
            // Fallback de seguridad por si el HTML no carga
            alert(mensaje);
        }
    }
    
    // Seleccionamos todos los interruptores de la carta usando la clase '.toggle-stock'
    const switches = document.querySelectorAll('.toggle-stock');
    
    // ARQUITECTURA: Implementación del patrón "Optimistic UI". 
    // Asumimos que la base de datos aceptará el cambio, dando feedback inmediato al usuario. 
    // Solo si la API falla, revertimos el estado visual del interruptor.
    switches.forEach(btn => {
        // Evento 'change' se dispara cada vez que pulsamos el interruptor
        btn.addEventListener('change', function() {
            
            // Obtenemos el ID del plato del atributo data-id
            const idProducto = this.getAttribute('data-id');
            // Si está marcado enviamos un 1, si no, un 0
            const isDisponible = this.checked ? 1 : 0;
            
            // Llamada AJAX a la API 'toggle_plato'
            fetch('/api/dashboard_restaurante/toggle_plato.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    id_producto: idProducto,
                    disponible: isDisponible
                })
            })
            .then(response => response.json())
            .then(data => {
                // Evaluamos la respuesta del servidor
                if (data.success) {
                    // Éxito: Cambiamos el texto flotante para que el usuario sepa que funcionó
                    this.title = isDisponible ? 'En stock' : 'Agotado';
                    mostrarToast('Stock actualizado correctamente.', 'success');
                } else {
                    // Fallo en BD: Avisamos y deshacemos el clic visualmente
                    mostrarToast('Hubo un error al actualizar el stock en la base de datos.', 'danger');
                    this.checked = !this.checked; 
                }
            })
            .catch(error => {
                // Fallo de red: Servidor caído, sin internet, etc.
                console.error('Error:', error);
                mostrarToast('Error de conexión con el servidor.', 'danger')
                this.checked = !this.checked; 
            });
        });
    });

    // Abrir y cerrar el local
    const btnEstado = document.getElementById('btn-toggle-estado');
    
    if (btnEstado) {
        btnEstado.addEventListener('click', function() {
            const servicioGlobalActivo = this.getAttribute('data-service-enabled') === '1';
            if (!servicioGlobalActivo) {
                mostrarToast('Acho Q Como aún no está disponible.', 'danger');
                return;
            }

            // Leemos si actualmente estamos abiertos o cerrados
            const estadoActual = this.getAttribute('data-estado');
            // Calculamos el estado contrario
            const nuevoEstado = estadoActual === 'abierto' ? 'cerrado' : 'abierto';

            // Desactivamos el botón un milisegundo para evitar dobles clics
            // ARQUITECTURA: Prevención de Race Conditions (Double Submit) en la base de datos.
            this.disabled = true;

            // Llamada AJAX a la API 'toggle_estado'
            fetch('/api/dashboard_restaurante/toggle_estado.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ nuevo_estado: nuevoEstado })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Si la BD se ha actualizado, manipulamos los colores e iconos del HTML
                    // ARQUITECTURA: Manipulación del DOM en tiempo real para evitar recargar la página entera (Single Page Application feel).
                    const card = document.getElementById('card-estado-local');
                    const texto = document.getElementById('texto-estado');
                    
                    if (nuevoEstado === 'abierto') {
                        // Cambios visuales al ABRIR
                        card.classList.replace('border-danger', 'border-success');
                        texto.classList.replace('text-danger', 'text-success');
                        texto.innerHTML = '<i class="bi bi-door-open-fill"></i> ABIERTO';
                        
                        this.classList.replace('btn-outline-success', 'btn-outline-danger');
                        this.innerHTML = '<i class="bi bi-lock-fill"></i> Cerrar local';
                        this.setAttribute('data-estado', 'abierto');
                    } else {
                        // Cambios visuales al CERRAR
                        card.classList.replace('border-success', 'border-danger');
                        texto.classList.replace('text-success', 'text-danger');
                        texto.innerHTML = '<i class="bi bi-door-closed-fill"></i> CERRADO';
                        
                        this.classList.replace('btn-outline-danger', 'btn-outline-success');
                        this.innerHTML = '<i class="bi bi-unlock-fill"></i> Abrir local';
                        this.setAttribute('data-estado', 'cerrado');
                    }
                } else {
                    if (data && data.service_unavailable) {
                        this.setAttribute('data-service-enabled', '0');
                        this.classList.add('disabled');
                        this.setAttribute('aria-disabled', 'true');
                        const nota = document.getElementById('servicio-global-nota');
                        if (nota) {
                            nota.textContent = 'Servicio global pausado por administración.';
                            nota.classList.remove('text-muted');
                            nota.classList.add('text-danger');
                        }
                        mostrarToast('Acho Q Como aún no está disponible.', 'danger');
                        return;
                    }
                    mostrarToast('Error al cambiar el estado del local en la BD.', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                mostrarToast('Error de conexión con el servidor.', 'danger');
            })
            .finally(() => {
                // Volvemos a activar el botón pase lo que pase
                this.disabled = false;
            });
        });
    }

    //Añadir plato nuevo a la carta
    const formAddPlato = document.getElementById('form-add-plato');
    
    if (formAddPlato) {
        formAddPlato.addEventListener('submit', function(e) {
            e.preventDefault(); // Evitamos que la página se recargue por defecto

            // Desactivamos el botón de guardar para que no le den dos veces
            const btnSubmit = this.querySelector('button[type="submit"]');
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Guardando...';

            // Usamos FormData para empaquetar los textos y l imagen
            const formData = new FormData(this);

            // Llamada AJAX a la API 'add_plato'
            fetch('/api/dashboard_restaurante/add_plato.php', {
                method: 'POST',
                //Al usar FormData, borramos el header 'Content-Type', el navegador lo pone solo
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    mostrarToast('Plato añadido correctamente.', 'success');
                    // Si ha ido bien, recargamos la página para ver el plato en la tabla
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    mostrarToast('Error: ' + (data.message || 'No se pudo guardar el plato.'), 'danger');
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = 'Guardar Plato';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                mostrarToast('Error de conexión con el servidor.', 'danger')
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = 'Guardar Plato';
            });
        });
    }

    // Logica para eliminar plato
    document.querySelectorAll('.btn-delete-plato').forEach(btn => {
        btn.addEventListener('click', function() {
            // Guardamos el ID en el input oculto del modal y lo abrimos
            document.getElementById('deleteIdPlato').value = this.getAttribute('data-id');
            const modalDelete = new bootstrap.Modal(document.getElementById('modalConfirmDelete'));
            modalDelete.show();
        });
    });

    // Evento del botón "Sí, eliminar" dentro del modal
    const btnConfirmDelete = document.getElementById('btn-confirm-delete');
    if (btnConfirmDelete) {
        btnConfirmDelete.addEventListener('click', function() {
            const idPlato = document.getElementById('deleteIdPlato').value;
            
            const originalHtml = this.innerHTML;
            this.disabled = true;
            this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Eliminando...';

            // ARQUITECTURA: Implementación de un "Hard Delete" asíncrono.
            fetch('/api/dashboard_restaurante/delete_plato.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id_producto: idPlato })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    mostrarToast('Plato eliminado correctamente.', 'success');
                    // Recargamos la tabla
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                    
                } else {
                    mostrarToast('Error al eliminar el plato.', 'danger');
                    this.disabled = false;
                    this.innerHTML = originalHtml;
                }
            })
            .catch(err => {
                console.error('Error:', err);
                this.disabled = false;
                this.innerHTML = originalHtml;
            });
        });
    }

    //Logica para editar un plato
    // Inicializamos el modal de Bootstrap
    const modalEditEl = document.getElementById('modalEditPlato');
    let modalEdit = null;
    if (modalEditEl) { modalEdit = new bootstrap.Modal(modalEditEl); }

    // Al hacer clic en Editar, rellenamos el formulario y abrimos el Modal
    // ARQUITECTURA: Hidratación del DOM. Usamos atributos 'data-*' inyectados por PHP para transferir datos al modal JS sin hacer consultas extras a la BD.
    document.querySelectorAll('.btn-edit-plato').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('editIdPlato').value = this.getAttribute('data-id');
            document.getElementById('editNombrePlato').value = this.getAttribute('data-nombre');
            document.getElementById('editCatPlato').value = this.getAttribute('data-categoria');
            document.getElementById('editDescPlato').value = this.getAttribute('data-descripcion');
            document.getElementById('editPrecioPlato').value = parseFloat(this.getAttribute('data-precio')).toFixed(2);
            
            modalEdit.show();
        });
    });

    // Procesar el guardado de la edición
    const formEditPlato = document.getElementById('form-edit-plato');
    if (formEditPlato) {
        formEditPlato.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Recogemos el ID del plato del campo oculto y lo inyectamos en el FormData
            // ya que el input type="hidden" a veces necesita una ayuda extra
            const idPlato = document.getElementById('editIdPlato').value;

            const btnSubmit = this.querySelector('button[type="submit"]');
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Guardando...';

            //Formadata para poder enviar la imagen y los texto
            const formData = new FormData(this);

            formData.append('id_producto', idPlato);

            // Llamada a la API 'edit_plato'
            fetch('/api/dashboard_restaurante/edit_plato.php', {
                method: 'POST',
                body: formData  // Sin Content-Type, el navegador lo gestiona 
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    mostrarToast('Plato actualizado correctamente.', 'success');
                    // Recargamos la tabla
                    setTimeout(() => {
                    window.location.reload();
                    }, 2000);
                    
                } else {
                    mostrarToast('Error: ' + (data.message || 'No se pudo actualizar el plato.'), 'danger');
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = 'Guardar Cambios';
                }
            })
            .catch(err => {
                console.error('Error:', err);
                mostrarToast('Error de conexión con el servidor.', 'danger');
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = 'Guardar Cambios'
            });
        });
    }

    //Actualizar pedidos 
    const tbodyPedidos = document.getElementById('tbody-pedidos');

    if (tbodyPedidos) {
        // Escuchamos los clics en todo el tbody (Delegación de eventos)
        // ARQUITECTURA: Se usa Delegación de Eventos porque la tabla se redibuja vía polling. 
        // Si asignáramos eventos directos a los botones, se perderían al actualizar el DOM.
        tbodyPedidos.addEventListener('click', function(e) {
            // Comprobamos si lo que se ha hecho clic es un botón de actualizar pedido
            const btn = e.target.closest('.btn-update-pedido');
            if (!btn) return; // Si no es el botón, no hacemos nada

            const idPedido = btn.getAttribute('data-id');
            const nuevoEstado = btn.getAttribute('data-estado');

            // Generamos el mensaje dinámico
            let mensaje = '';
            if (nuevoEstado === 'aceptado_restaurante') {
                mensaje = '¿Aceptar este pedido y mandarlo a cocina?';
            } else if (nuevoEstado === 'preparado_restaurante') {
                mensaje = '¿Marcar pedido como LISTO para que un repartidor pase a recogerlo?';
            } else if (nuevoEstado === 'rechazado_restaurante') {
                mensaje = '¿Estás seguro de que quieres RECHAZAR y cancelar este pedido?';
            }

            // Pasamos los datos al modal
            document.getElementById('orderId').value = idPedido;
            document.getElementById('orderNewState').value = nuevoEstado;
            document.getElementById('text-confirm-order').innerText = mensaje;
            
            // Cambiamos el color del modal según la acción
            const modalHeader = document.getElementById('modalConfirmOrderHeader');
            const btnConfirm = document.getElementById('btn-confirm-order');
            
            if (nuevoEstado === 'aceptado_restaurante') {
                modalHeader.className = 'modal-header bg-success text-white';
                btnConfirm.className = 'btn btn-success';
            } else if (nuevoEstado === 'preparado_restaurante') {
                modalHeader.className = 'modal-header bg-primary text-white';
                btnConfirm.className = 'btn btn-primary';
            } else if (nuevoEstado === 'rechazado_restaurante') {
                modalHeader.className = 'modal-header bg-danger text-white';
                btnConfirm.className = 'btn btn-danger';
            }
            
            // Mostramos el modal
            const modalOrder = new bootstrap.Modal(document.getElementById('modalConfirmOrder'));
            modalOrder.show();
        });

        // Evento del botón "Confirmar" DENTRO del modal
        const btnConfirmOrder = document.getElementById('btn-confirm-order');
        if (btnConfirmOrder) {
            btnConfirmOrder.addEventListener('click', function() {
                const idPedido = document.getElementById('orderId').value;
                const nuevoEstado = document.getElementById('orderNewState').value;
                
                const originalHtml = this.innerHTML;
                this.disabled = true;
                this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Procesando...';

                fetch('/api/dashboard_restaurante/update_pedido.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id_pedido: idPedido, nuevo_estado: nuevoEstado })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // Cerramos el modal
                        const modalInstance = bootstrap.Modal.getInstance(document.getElementById('modalConfirmOrder'));
                        modalInstance.hide();
                        mostrarToast('Pedido actualizado correctamente.', 'success');
                        // Recargamos la tabla
                        cargarPedidosVivos(); 
                    } else {
                        mostrarToast('Error al actualizar el pedido.', 'danger');
                    }
                })
                .catch(err => {
                    console.error('Error:', err);
                    mostrarToast('Error de conexión con el servidor.', 'danger');
                })
                .finally(() => {
                    this.disabled = false;
                    this.innerHTML = originalHtml;
                });
            });
        }

        // Funciones de Polling (Actualizar tabla cada 5 seg)
        // ARQUITECTURA: Sistema de "Short Polling" para actualizar la vista sin recargar la página entera.
        function cargarPedidosVivos() {
            fetch('/api/dashboard_restaurante/get_pedidos.php')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    actualizarHTMLTabla(data.pedidos);
                }
            })
            .catch(err => console.error('Error al hacer polling:', err));
        }

        // ARQUITECTURA: Reconstrucción del DOM inyectando HTML crudo basado en el JSON del servidor.
        function actualizarHTMLTabla(pedidos) {
            if (pedidos.length === 0) {
                tbodyPedidos.innerHTML = `
                    <tr>
                        <td colspan="5" class="text-center p-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                            No hay pedidos nuevos en este momento.
                        </td>
                    </tr>`;
                return;
            }

            let html = '';
            pedidos.forEach(pedido => {
                // padStart asegura que el ID visual siempre tenga al menos 5 caracteres
                const numPedido = String(pedido.id).padStart(5, '0');
                const totalFormateado = parseFloat(pedido.total).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                
                let badge = '';
                let boton = '';
                
                if (pedido.estado === 'pendiente') {
                    badge = `<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Nuevo</span>`;
                    boton = `
                        <button class="btn btn-success btn-sm btn-update-pedido shadow-sm me-1" data-id="${pedido.id}" data-estado="aceptado_restaurante"><i class="bi bi-check-lg"></i> Aceptar</button>
                        <button class="btn btn-danger btn-sm btn-update-pedido shadow-sm" data-id="${pedido.id}" data-estado="rechazado_restaurante"><i class="bi bi-x-lg"></i> Rechazar</button>
                    `;
                } else if (pedido.estado === 'aceptado_restaurante') {
                    badge = `<span class="badge bg-info text-dark"><i class="bi bi-fire"></i> En Cocina</span>`;
                    boton = `<button class="btn btn-primary btn-sm btn-update-pedido shadow-sm" data-id="${pedido.id}" data-estado="preparado_restaurante"><i class="bi bi-box-seam"></i> ¡Listo!</button>`;
                }

                html += `
                    <tr>
                        <td class="fw-bold">#${numPedido}</td>
                        <td><i class="bi bi-person-circle me-2"></i> ${pedido.cliente}</td>
                        <td class="fw-bold text-success">${totalFormateado} €</td>
                        <td>${badge}</td>
                        <td class="text-end">${boton}</td>
                    </tr>
                `;
            });
            
            tbodyPedidos.innerHTML = html;
        }

        // Ejecutamos la consulta automática cada 5 segundos
        setInterval(cargarPedidosVivos, 5000);

    }

    // Actualizar el perfil de restaurante
    const formPerfil = document.getElementById('form-perfil-restaurante');
    if (formPerfil) {
        formPerfil.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const btnSubmit = this.querySelector('button[type="submit"]');
            const originalText = btnSubmit.innerHTML;
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Guardando...';

            // FormData empaqueta los textos y el archivo automáticamente gracias a los atributos 'name'
            const formData = new FormData(this);

            // Al usar FormData, NO debemos poner el header 'Content-Type' (el navegador lo pone solo)
            // ARQUITECTURA: Se utiliza FormData ya que es el único método nativo en JS capaz de empaquetar archivos binarios (imágenes) junto a texto para peticiones HTTP POST (multipart/form-data).
            fetch('/api/dashboard_restaurante/update_perfil.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    btnSubmit.classList.replace('btn-primary', 'btn-success');
                    btnSubmit.innerHTML = '<i class="bi bi-check-circle"></i> ¡Guardado!';
                    mostrarToast('Perfil actualizado correctamente.', 'success');
                    setTimeout(() => {
                        window.location.reload(); // Recargamos para que el usuario vea su nuevo logo
                    }, 2000);
                } else {
                    mostrarToast('Error: ' + (data.message || 'No se pudo guardar el perfil.'), 'danger');
                    btnSubmit.innerHTML = originalText;
                    btnSubmit.disabled = false;
                }
            })
            .catch(err => {
                console.error('Error:', err);
                mostrarToast('Error de conexión con el servidor.', 'danger');
                btnSubmit.innerHTML = originalText;
                btnSubmit.disabled = false;
            });
        });
    }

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
});