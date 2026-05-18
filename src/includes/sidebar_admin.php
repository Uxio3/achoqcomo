<?php
// Sidebar exclusivo del dashboard de administracion.
// Solo se incluye desde la vista admin y usa datos preparados en dashboard_admin.php:
// - $totalPedidosConflicto: total actual de pedidos en conflicto.
if (session_status() === PHP_SESSION_NONE) { 
    session_start(); 
}
?>

<?php
/*
 * Sidebar admin responsive:
 * - En lg+ se comporta como barra lateral fija.
 * - En móvil/tablet aparece como offcanvas con botón hamburguesa.
 * - Mantiene enlaces ?seccion=... y badge de conflictos.
 */
$conflictosBadge = (int) ($totalPedidosConflicto ?? 0);
?>
<div class="offcanvas-lg offcanvas-start bg-dark text-white align-self-start d-lg-flex flex-column flex-shrink-0 sticky-lg-top admin-sidebar"
    tabindex="-1"
    id="sidebarAdminMenu"
    aria-labelledby="sidebarAdminMenuLabel">

    <div class="offcanvas-header border-bottom border-secondary d-lg-none">
        <h5 class="offcanvas-title text-white" id="sidebarAdminMenuLabel">
            <i class="bi bi-speedometer2 me-2"></i>Panel de Control
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebarAdminMenu" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body flex-column p-3 h-100">
        <div class="d-none d-lg-flex align-items-center mb-3 mb-md-0 me-md-auto text-white text-decoration-none">
            <i class="bi bi-speedometer2 fs-3 me-2"></i>
            <span class="fs-4">Panel de Control</span>
        </div>
        <hr class="d-none d-lg-block">

        <ul class="nav nav-pills flex-column mb-auto w-100">
            <li class="nav-item">
                <a href="?seccion=resumen" data-section="resumen" class="nav-link text-white active js-admin-nav-link">
                    <i class="bi bi-bar-chart-fill me-2"></i> Visión Global
                </a>
            </li>
            <li>
                <a href="?seccion=pedidos-conflicto" data-section="pedidos-conflicto" class="nav-link text-white js-admin-nav-link d-flex align-items-center justify-content-between">
                    <span class="d-inline-flex align-items-center">
                        <i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i> Pedidos en Conflicto
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="badge rounded-pill bg-danger admin-badge-conflictos js-admin-conflictos-count<?php echo $conflictosBadge <= 0 ? ' d-none' : ''; ?>"><?php echo $conflictosBadge; ?></span>
                    </span>
                </a>
            </li>
            <li>
                <a href="?seccion=liquidaciones" data-section="liquidaciones" class="nav-link text-white js-admin-nav-link">
                    <i class="bi bi-cash-stack me-2"></i> Liquidaciones
                </a>
            </li>
            <li>
                <a href="?seccion=usuarios" data-section="usuarios" class="nav-link text-white js-admin-nav-link">
                    <i class="bi bi-people-fill me-2"></i> Gestión Usuarios
                </a>
            </li>
            <li>
                <a href="?seccion=ajustes" data-section="ajustes" class="nav-link text-white js-admin-nav-link">
                    <i class="bi bi-sliders me-2"></i> Ajustes
                </a>
            </li>
        </ul>
    </div>
</div>