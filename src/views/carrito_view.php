<?php

// src/views/carrito_view.php
include __DIR__ . '/../includes/header.php';

?>

<main class="container py-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Mi carrito</h1>
            <p class="text-muted mb-0">Revisa tus productos antes de confirmar el pedido.</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h5 card-title mb-3">
                        <i class="bi bi-basket2 me-2"></i> Productos añadidos
                    </h2>

                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-center">Cantidad</th>
                                    <th class="text-end">Precio</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="carrito-items-body">
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Cargando carrito...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div id="carrito-alerta-info" class="alert alert-light border mt-3 mb-0 d-none">
                        <i class="bi bi-info-circle me-1"></i> <span id="carrito-alerta-info-texto"></span>
                    </div>
                    <div id="carrito-alerta-warning" class="alert alert-warning border mt-3 mb-0 d-none">
                        <i class="bi bi-exclamation-triangle me-1"></i> <span id="carrito-alerta-warning-texto"></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h5 card-title mb-3">Resumen</h2>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal</span>
                        <strong id="carrito-subtotal">0,00€</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span>Gastos de envío</span>
                        <strong id="carrito-envio">1,99€</strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5">
                        <span>Total</span>
                        <strong id="carrito-total">0,00€</strong>
                    </div>
                    <button id="btn-finalizar-pedido" class="btn btn-dark w-100 mt-3" disabled>
                        <i class="bi bi-bag-check me-1"></i> Finalizar pedido
                    </button>
                    <button id="btn-vaciar-carrito" class="btn btn-outline-danger w-100 mt-2">
                        Vaciar carrito
                    </button>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="/assets/js/carrito.js"></script>

<?php
include __DIR__ . '/../includes/footer.php';
?>