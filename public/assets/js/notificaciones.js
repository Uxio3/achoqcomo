/**
 * SCRIPT DE NOTIFICACIONES EN TIEMPO REAL (Short Polling)
 * Este script se encarga de consultar periódicamente al servidor si hay 
 * nuevos pedidos y actualizar la interfaz de usuario (UI) sin necesidad 
 * de recargar la página.
 */

// Esperamos a que el navegador haya construido todo el HTML (DOM) antes de ejecutar nada.
document.addEventListener('DOMContentLoaded', function() {
    
    // Capturamos el elemento visual de la "burbuja" de notificaciones
    const badge = document.getElementById('badge-pedidos');

    // PATRÓN DE DISEÑO: Cláusula de Guarda (Early Return)
    // Si el elemento no existe (por ejemplo, si el usuario logueado es un cliente 
    // y no un restaurante), detenemos la ejecución inmediatamente.
    // BENEFICIO: Ahorra memoria y previene errores de "null pointer" en la consola del navegador.
    if (!badge) return;

    /**
     * Realiza una petición asíncrona al backend para obtener el conteo de pedidos.
     */
    function actualizarNotificaciones() {
        
        // Usamos la API nativa Fetch (Promesas) para realizar una petición HTTP GET en segundo plano
        fetch('/api/dashboard_restaurante/get_notificaciones.php')
            .then(res => res.json()) // Parseamos la respuesta del servidor a un objeto JavaScript
            .then(data => {
                
                // Evaluamos la lógica de negocio: ¿La petición fue exitosa y hay pedidos pendientes?
                if (data.success && data.pendientes > 0) {
                    
                    // Actualizamos el DOM: inyectamos el número y hacemos visible la burbuja
                    badge.textContent = data.pendientes;
                    badge.classList.remove('d-none');
                    
                    // MEJORA DE UX (Experiencia de Usuario)
                    // Modificamos el título de la pestaña del navegador dinámicamente.
                    // Esto permite al dueño del restaurante saber que tiene pedidos 
                    // incluso si está navegando en otra pestaña (estilo WhatsApp Web).
                    const textoPedido = data.pendientes === 1 ? 'Pedido' : 'Pedidos';
                    document.title = `(${data.pendientes}) ${textoPedido} - Acho Q Como`;
                    
                } else {
                    // Estado vacío: ocultamos la burbuja y restauramos el título original
                    badge.classList.add('d-none');
                    document.title = 'Acho Q Como';
                }
            })
            .catch(err => {
                // Manejo de errores de red (Fallo de conexión, servidor caído)
                console.error('Error en el sistema de notificaciones (Polling):', err);
            });
    }

    // INICIO DEL CICLO DE VIDA (Short Polling)
    // Ejecutamos la función inmediatamente para la carga inicial...
    actualizarNotificaciones();
    
    // ...y programamos su ejecución repetitiva cada 5.000 milisegundos (5 segundos).
    setInterval(actualizarNotificaciones, 5000);
});