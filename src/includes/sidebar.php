<?php
// Nos aseguramos de que la sesión esté iniciada para poder leer las variables globales.
// Usamos PHP_SESSION_NONE para evitar el error "Session already started" si ya se inició previamente.
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}

// Obtenemos el rol actual del usuario desde la sesión.
// Usamos el operador Null Coalescing (??) de PHP: si $_SESSION['user_role'] no existe, 
// le asigna el valor 'invitado' por defecto para evitar errores en la vista.
$rol = $_SESSION['user_role'] ?? 'invitado';
?>

<?php
/* * * EXPLICACIÓN DEL SIDEBAR
 * d-flex           -> Activa el modo Flexbox (caja flexible).
 * flex-column      -> Coloca el contenido en vertical (uno debajo de otro).
 * flex-shrink-0    -> Evita que el menú se encoja si la pantalla es pequeña.
 * p-3              -> Añade un relleno (padding) para que nada toque el borde.
 * bg-dark          -> Le da el fondo oscuro típico de Bootstrap.
 * text-white       -> Pone toda la letra en color blanco para que contraste.
 * sticky-top       -> Pega el menú en la parte superior al hacer scroll.
 * align-self-start -> Evita que el menú se estire hasta el infinito hacia abajo.
 * style="..."      -> Fija el ancho a 260px, altura exacta de 100vh y scroll interno si hace falta.
 * offcanvas-lg     -> Comportamiento híbrido: En móvil es un menú lateral oculto desplegable. En PC es una barra fija.
 */
?>

<div class="offcanvas-lg offcanvas-start bg-dark text-white align-self-start d-lg-flex flex-column flex-shrink-0 sticky-lg-top aqc-sidebar-fixed" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">

    <div class="offcanvas-header border-bottom border-secondary d-lg-none">
        <h5 class="offcanvas-title text-white" id="sidebarMenuLabel"><i class="bi bi-speedometer2 me-2"></i>Menú</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebarMenu" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body flex-column p-3 h-100">

        <div class="d-none d-lg-flex align-items-center mb-3 mb-md-0 me-md-auto text-white text-decoration-none">
            <i class="bi bi-speedometer2 fs-3 me-2"></i>
            <span class="fs-4">Panel de Control</span>
        </div>
        <hr class="d-none d-lg-block">
        
        <ul class="nav nav-pills flex-column mb-auto w-100">
            
            <?php if ($rol === 'admin'): ?>
                <li class="nav-item">
                    <a href="#resumen" class="nav-link text-white text-nowrap">
                        <i class="bi bi-bar-chart-fill me-2"></i> Visión Global
                    </a>
                </li>
                <li>
                    <a href="#pedidos-conflicto" class="nav-link text-white text-nowrap">
                        <i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i> Pedidos en Conflicto
                    </a>
                </li>
                <li>
                    <a href="#liquidaciones" class="nav-link text-white text-nowrap">
                        <i class="bi bi-cash-stack me-2"></i> Liquidaciones
                    </a>
                </li>
                <li>
                    <a href="#usuarios" class="nav-link text-white text-nowrap">
                        <i class="bi bi-people-fill me-2"></i> Gestión Usuarios
                    </a>
                </li>

            <?php elseif ($rol === 'restaurante'): ?>
                <li class="nav-item">
                    <a href="#resumen" class="nav-link text-white text-nowrap">
                        <i class="bi bi-shop me-2"></i> Local
                    </a>
                </li>
                <li>
                    <a href="#monitor-pedidos" class="nav-link text-white text-nowrap">
                        <i class="bi bi-bell-fill me-2 text-danger"></i> Monitor de Pedidos
                    </a>
                </li>
                <li>
                    <a href="#mi-carta" class="nav-link text-white text-nowrap">
                        <i class="bi bi-card-list me-2"></i> Carta / Stock
                    </a>
                </li>
                <li>
                    <a href="#mis-pagos" class="nav-link text-white text-nowrap">
                        <i class="bi bi-wallet2 me-2"></i> Pagos
                    </a>
                </li>
                <li>
                    <a href="#mis-datos" class="nav-link text-white text-nowrap">
                        <i class="bi bi-gear-fill me-2"></i> Ajustes
                    </a>
                </li>

            <?php elseif ($rol === 'repartidor'): ?>
                <li class="nav-item">
                    <a href="#resumen" class="nav-link text-white text-nowrap">
                        <i class="bi bi-bicycle me-2"></i> Resumen de Hoy
                    </a>
                </li>
                <li>
                    <a href="#pedido-actual" class="nav-link text-white text-nowrap">
                        <i class="bi bi-geo-alt-fill me-2 text-primary"></i> Pedido Actual
                    </a>
                </li>
                <li>
                    <a href="#bolsa-trabajo" class="nav-link text-white text-nowrap">
                        <i class="bi bi-box-seam me-2"></i> Bolsa de Trabajo
                    </a>
                </li>
                <li>
                    <a href="#historial" class="nav-link text-white">
                        <i class="bi bi-receipt me-2"></i> Historial de Pedidos
                    </a>
                </li>

        <?php elseif ($rol === 'cliente'): ?>
            <li class="nav-item">
                <a href="#resumen" class="nav-link text-white">
                    <i class="bi bi-clock-history me-2 text-success"></i> Estado del Pedido
                </a>
            </li>
            <li>
                <a href="#pedido-actual-detalle" class="nav-link text-white">
                    <i class="bi bi-bag-check me-2"></i> Pedido Actual
                </a>
            </li>
            <li>
                <a href="#historial" class="nav-link text-white">
                    <i class="bi bi-receipt me-2"></i> Historial de Pedidos
                </a>
            </li>
            <li>
                <a href="#mis-datos" class="nav-link text-white">
                    <i class="bi bi-person-lines-fill me-2"></i> Mis Datos
                </a>
            </li>
        <?php endif; ?>

        </ul>
        
    </div>
</div>