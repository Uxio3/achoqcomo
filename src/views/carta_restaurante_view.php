<?php
/*
- Responsabilidad: Renderizar la interfaz de usuario (UI) y preparar los elementos para la interactividad.

- Estructura Visual: 
    .Usar un sistema de rejilla (Grid) de Bootstrap: Columna principal (8/12) para la carta y columna lateral (4/12) para el carrito.
    .La columna del carrito debe usar la clase sticky-top para permanecer visible durante el scroll.

- Renderizado de la Carta:
    .Iterar sobre el array de categorías y, dentro de cada una, iterar sobre sus platos.
    .Punto Crítico (Hidratación): Cada botón de "Añadir" debe contener atributos de datos HTML5 (data-id, data-nombre,
    data-precio) extraídos de la base de datos para que JavaScript pueda leerlos sin consultar al servidor.

- Estructura del Carrito: 
    .Definir un contenedor vacío con un ID específico (ej: #lista-carrito) donde se inyectará el HTML dinámico.
    .Incluir un elemento para el precio total y un botón de "Finalizar Pedido" que esté desactivado por defecto.

*/
?>
<?php include __DIR__ . '/../../src/includes/header.php'; ?>

<div class="container py-4">
    <div class="row mb-4 align-items-center bg-white p-4 shadow-sm rounded border-start border-5 border-primary">
        <div class="col-md-2 text-center">
            <img src="<?php echo htmlspecialchars($restaurante['logo']); ?>" alt="Logo" class="img-fluid rounded-circle shadow-sm aqc-logo-100">
        </div>
        <div class="col-md-10">
            <h1 class="fw-bold mb-1"><?php echo htmlspecialchars($restaurante['nombre_restaurante']); ?></h1>
            <p><?php echo htmlspecialchars($restaurante['descripcion']); ?></p>
            <p class="text-muted mb-0"><i class="bi bi-geo-alt-fill text-danger"></i> <?php echo htmlspecialchars($restaurante['direccion']); ?></p>
        </div>
    </div>

    <?php if ($restaurante['estado'] === 'cerrado'): ?>
        <div class="alert alert-warning d-flex align-items-center shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
            <div>
                <strong>Local Cerrado:</strong> Puedes consultar nuestra carta, pero los pedidos están desactivados temporalmente.
            </div>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="accordion shadow-sm" id="acordeonCarta">
                
                <?php 
                $indexCat = 0; 
                foreach ($carta as $categoria => $platos): 
                    $indexCat++; 
                    $isOpen = ($indexCat === 1);
                ?>
                    <div class="accordion-item border-0 border-bottom">
                        <h2 class="accordion-header" id="heading<?php echo $indexCat; ?>">
                            <button class="accordion-button fw-bold fs-5 <?php echo !$isOpen ? 'collapsed' : ''; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $indexCat; ?>" aria-expanded="<?php echo $isOpen ? 'true' : 'false'; ?>">
                                <?php echo htmlspecialchars($categoria); ?>
                            </button>
                        </h2>
                        
                        <div id="collapse<?php echo $indexCat; ?>" class="accordion-collapse collapse <?php echo $isOpen ? 'show' : ''; ?>" data-bs-parent="#acordeonCarta">
                            <div class="accordion-body p-0">
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($platos as $plato): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center p-3">
                                            
                                            <?php if (!empty($plato['imagen'])): ?>
                                                <div class="me-3">
                                                    <img src="<?php echo htmlspecialchars($plato['imagen']); ?>" 
                                                            alt="<?php echo htmlspecialchars($plato['nombre']); ?>" 
                                                            class="rounded shadow-sm aqc-thumb-80">
                                                </div>
                                            <?php endif; ?>

                                            <div class="me-3 flex-grow-1">
                                                <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($plato['nombre']); ?></h6>
                                                <p class="text-muted small mb-1"><?php echo htmlspecialchars($plato['descripcion'] ?? 'Sin descripción disponible'); ?></p>
                                                <span class="text-success fw-bold"><?php echo number_format($plato['precio'], 2, ',', '.'); ?>€</span>
                                            </div>
                                            
                                            <div class="text-end aqc-minw-130">
                                                <?php if ($restaurante['estado'] === 'cerrado'): ?>
                                                    <!--<span class="badge bg-secondary">Cerrado</span>-->
                                                <?php else: ?>
                                                    <div class="input-group input-group-sm control-cantidad" data-id="<?php echo $plato['id']; ?>">
                                                        <button class="btn btn-outline-danger btn-restar" type="button" data-id="<?php echo $plato['id']; ?>">
                                                            <i class="bi bi-dash"></i>
                                                        </button>
                                                        <span class="input-group-text bg-white fw-bold text-center qty-display aqc-qty-display">0</span>
                                                        <button class="btn btn-outline-success btn-sumar" type="button" 
                                                                data-id="<?php echo $plato['id']; ?>"
                                                                data-nombre="<?php echo htmlspecialchars($plato['nombre']); ?>"
                                                                data-precio="<?php echo $plato['precio']; ?>">
                                                            <i class="bi bi-plus"></i>
                                                        </button>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-lg-4 mt-4 mt-lg-0">
            <div class="card shadow-sm border-0 sticky-top aqc-sticky-top-20 aqc-z-1020">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="mb-0"><i class="bi bi-bag-check me-2"></i> Mi Pedido</h5>
                </div>
                <div class="card-body p-0">
                    <ul id="lista-carrito" class="list-group list-group-flush">
                    </ul>
                </div>
                <div class="card-footer bg-light p-3">
                    <div class="d-flex justify-content-between fs-5 fw-bold mb-3">
                        <span>Total:</span>
                        <span id="total-carrito">0,00 €</span>
                    </div>
                    
                    <button id="btn-limpiar-pedido" class="btn btn-outline-danger w-100 py-2 fw-bold mb-2" onclick="vaciarYRecargar()">
                    <i class="bi bi-x-circle me-1"></i> Limpiar Pedido
                    </button>
                    
                    <button id="btn-finalizar" class="btn btn-success w-100 py-2 fw-bold" disabled>
                        Tramitar Pedido
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/carrito_carta_restaurante.js"></script>
<?php include __DIR__ . '/../../src/includes/footer.php'; ?>