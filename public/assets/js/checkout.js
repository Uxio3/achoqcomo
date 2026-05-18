// public/assets/js/checkout.js

document.addEventListener('DOMContentLoaded', function() {
    const btnConfirmarPago = document.getElementById('btn-confirmar-pago');
    const modalElement = document.getElementById('checkoutModal');
    const modalTitle = document.getElementById('checkoutModalLabel');
    const modalBody = document.getElementById('checkoutModalBody');
    const checkoutModal = modalElement ? new bootstrap.Modal(modalElement) : null;
    const textoOriginalBoton = btnConfirmarPago ? btnConfirmarPago.innerHTML : '';

    function mostrarModal(titulo, mensaje) {
        if (!checkoutModal || !modalTitle || !modalBody) {
            alert(mensaje);
            return;
        }

        modalTitle.textContent = titulo;
        modalBody.textContent = mensaje;
        checkoutModal.show();
    }

    if (!btnConfirmarPago) return;

    btnConfirmarPago.addEventListener('click', async function() {
        const pedidoId = this.getAttribute('data-pedido-id');
        const metodoPago = document.querySelector('input[name="metodo_pago"]:checked');
        let exito = false;

        if (!pedidoId || !metodoPago) {
            mostrarModal('Error', 'Datos del pedido no encontrados.');
            return;
        }

        // Deshabilitar botón mientras procesa
        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Procesando...';

        try {
            const response = await fetch('/api/checkout/confirmar_pago.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id_pedido: parseInt(pedidoId),
                    metodo_pago: metodoPago.value
                })
            });

            const data = await response.json();

            if (data.ok) {
                exito = true;
                mostrarModal('Pago confirmado', 'Tu pedido está en proceso.');
                modalElement.addEventListener('hidden.bs.modal', function() {
                    window.location.href = '/cliente/dashboard_cliente.php';
                }, { once: true });
            } else {
                mostrarModal('Error', 'Error al confirmar el pago: ' + (data.message || 'Error desconocido'));
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarModal('Error de conexión', 'Inténtalo de nuevo.');
        } finally {
            // Si fue OK, dejamos el botón deshabilitado hasta redirigir
            if (!exito) {
                this.disabled = false;
                this.innerHTML = textoOriginalBoton || 'Confirmar pedido';
            }
        }
    });
});
