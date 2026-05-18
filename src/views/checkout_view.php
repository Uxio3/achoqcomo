<?php
include __DIR__ . '/../includes/header.php';

// Datos pasados desde checkout.php
$usuario = $datosVista['usuario'] ?? [];
$pedido = $datosVista['pedido'] ?? [];
$detalles = $datosVista['detalles'] ?? [];
?>

<main class="container py-4">
    <div class="mb-4">
        <h1 class="h3 mb-1">Checkout</h1>
        <p class="text-muted mb-0">Confirma tu pedido antes de finalizar.</p>
    </div>

    <div class="row g-4">

        <!-- DATOS DEL USUARIO -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h5 mb-3">
                        <i class="bi bi-person me-2"></i> Datos del cliente
                    </h2>
                    <div class="mb-2">
                        <strong>Nombre:</strong> <?= htmlspecialchars($usuario['nombre_completo'] ?? '') ?>
                    </div>
                    <div class="mb-2">
                        <strong>Email:</strong> <?= htmlspecialchars($usuario['email'] ?? '') ?>
                    </div>
                    <div class="mb-2">
                        <strong>Teléfono:</strong> <?= htmlspecialchars($usuario['tlf'] ?? '') ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- DETALLES DEL PEDIDO -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h5 mb-3">
                        <i class="bi bi-receipt me-2"></i> Detalles del pedido
                    </h2>
                    <div class="mb-2">
                        <strong>Restaurante:</strong> <?= htmlspecialchars($pedido['nombre_restaurante'] ?? '') ?>
                    </div>
                    <div class="mb-3">
                        <strong>Productos:</strong>
                        <ul class="list-unstyled mt-2">
                            <?php foreach ($detalles as $detalle): ?>
                                <li>
                                    <?= htmlspecialchars($detalle['cantidad']) ?> x <?= htmlspecialchars($detalle['nombre']) ?>
                                    <span class="text-muted">€<?= number_format($detalle['precio_unitario'], 2) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="mb-2">
                        <strong>Total:</strong> €<?= number_format($pedido['total'] ?? 0, 2) ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- DIRECCION -->
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h5 mb-3">
                        <i class="bi bi-geo-alt me-2"></i> Dirección de entrega
                    </h2>
                    <div class="mb-2">
                        <?= htmlspecialchars($pedido['direccion_entrega'] ?? '') ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- METODO DE PAGO -->
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h5 mb-3">
                        <i class="bi bi-credit-card me-2"></i> Método de pago
                    </h2>

                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="metodo_pago" value="efectivo" id="pago-efectivo" checked>
                        <label class="form-check-label" for="pago-efectivo">
                            Efectivo
                        </label>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="metodo_pago" value="bizum" id="pago-bizum">
                        <label class="form-check-label" for="pago-bizum">
                            Bizum
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- RESUMEN Y CONFIRMAR -->
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h2 class="h5 mb-3">Resumen</h2>

                    <div class="d-flex justify-content-between">
                        <span>Total a pagar</span>
                        <strong>€<?= number_format($pedido['total'] ?? 0, 2) ?></strong>
                    </div>

                    <button id="btn-confirmar-pago" class="btn btn-dark w-100 mt-3" data-pedido-id="<?= $pedido['id'] ?? 0 ?>">
                        Confirmar pedido
                    </button>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="checkoutModal" tabindex="-1" aria-labelledby="checkoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="checkoutModalLabel">Mensaje</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="checkoutModalBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/checkout.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>