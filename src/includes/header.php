<!DOCTYPE html>
<html lang="en">
<?php
require_once __DIR__ . '/../config/site_settings.php';
$siteSettings = loadSiteSettings();
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="/assets/img/logo.jpg" type="image/jpeg">
    <title><?php echo htmlspecialchars((string) ($siteSettings['navbar_brand'] ?? 'Acho Q Como')); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/assets/css/theme_achoqcomo.css">
</head>
<body class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-xl bg-dark navbar-dark py-3">
        <div class="container-fluid px-4 px-lg-5">
            <a href="/index.php" class="navbar-brand"><?php echo htmlspecialchars((string) ($siteSettings['navbar_brand'] ?? 'Acho Q Como')); ?></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navmenu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navmenu">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a href="/index.php" class="nav-link">Inicio</a></li>
                    <li class="nav-item"><a href="/index.php#restaurantes-container" class="nav-link">Restaurantes</a></li>
                    <?php
                    if (!isset($_SESSION['user_name'])) {
                        echo '<li class="nav-item"><a href="/login.php" class="nav-link">Iniciar Sesión</a></li>';
                        echo '<li class="nav-item"><a href="/register.php" class="nav-link">Registrarse</a></li>';
                        echo '<li class="nav-item"><a href="/carrito.php" class="nav-link">Carrito</a></li>';
                    } else if ($_SESSION['user_role'] === "cliente") {
                        echo '<li class="nav-item"><a href="/cliente/dashboard_cliente.php" class="nav-link">' . $_SESSION['user_name'] . '</a></li>';
                        echo '<li class="nav-item"><a href="/carrito.php" class="nav-link">Carrito</a></li>';
                        echo '<li class="nav-item"><a href="/logOut.php" class="nav-link">Cerrar Sesión</a></li>';
                    } else if ($_SESSION['user_role'] === "restaurante") {
                        echo '<li class="nav-item"><a href="/restaurante/dashboard_restaurante.php" class="nav-link"><i class="bi bi-shop me-1"></i> ' . $_SESSION['user_name'] . '</a></li>';
                        // Solo añadimos el ID "badge-pedidos" y la clase "d-none" para que esté oculto al inicio
                        echo '<li class="nav-item"><a href="/restaurante/dashboard_restaurante.php#monitor-pedidos" class="nav-link">Notificaciones <span id="badge-pedidos" class="badge bg-danger rounded-pill d-none">0</span></a></li>';
                        echo '<li class="nav-item"><a href="/logOut.php" class="nav-link">Cerrar Sesión</a></li>';
                    } else if ($_SESSION['user_role'] === "repartidor") {
                        echo '<li class="nav-item"><a href="/repartidor/dashboard_repartidor.php" class="nav-link">' . $_SESSION['user_name'] . '</a></li>';
                        echo '<li class="nav-item"><a href="/notificaciones.php" class="nav-link">Notificaciones</a></li>';
                        echo '<li class="nav-item"><a href="/logOut.php" class="nav-link">Cerrar Sesión</a></li>';
                    } else { // Admin
                        $conflictosNavbar = (int) ($totalPedidosConflicto ?? 0);
                        echo '<li class="nav-item"><a href="/admin/dashboard_admin.php" class="nav-link">' . $_SESSION['user_name'] . '</a></li>';
                        echo '<li class="nav-item">';
                        echo '<a href="/notificaciones.php" class="nav-link">';
                        echo 'Notificaciones';
                        echo ' <span class="badge rounded-pill bg-danger js-admin-conflictos-count' . ($conflictosNavbar <= 0 ? ' d-none' : '') . '">' . $conflictosNavbar . '</span>';
                        echo '</a>';
                        echo '</li>';
                        echo '<li class="nav-item"><a href="/logOut.php" class="nav-link">Cerrar Sesión</a></li>';
                    }
                    ?>
                </ul>
            </div>
        </div>
        <script src="/assets/js/notificaciones.js" defer></script>
        <!--El atributo defer es clave: hace que el script se cargue en segundo plano y no bloquee el renderizado de la página.-->
    </nav>
    <?php if (isset($_SESSION['admin_impersonation']) && is_array($_SESSION['admin_impersonation'])): ?>
        <div class="alert alert-danger rounded-0 border-0 mb-0 py-2 px-3 d-flex justify-content-between align-items-center" role="alert">
            <div>
                <strong>MODO ADMIN ACTIVO:</strong>
                Estás editando la cuenta de <strong><?php echo htmlspecialchars((string) ($_SESSION['admin_impersonation']['target_name'] ?? 'usuario')); ?></strong>
                (rol: <?php echo htmlspecialchars((string) ($_SESSION['admin_impersonation']['target_role'] ?? 'desconocido')); ?>).
            </div>
            <form method="POST" action="/api/dashboard_admin/stop_impersonation.php" class="ms-3">
                <button type="submit" class="btn btn-sm btn-light border-danger text-danger fw-semibold">
                    Salir del modo admin
                </button>
            </form>
        </div>
        <script>
            // Si el admin pulsa "atrás" durante suplantación, pedimos confirmación
            // para salir correctamente del modo admin y restaurar su sesión original.
            (function () {
                const stopUrl = '/api/dashboard_admin/stop_impersonation.php';
                const guardState = { adminImpersonationGuard: true };
                let ignorarGuardHasta = 0;

                try {
                    window.history.pushState(guardState, '', window.location.href);
                } catch (e) {
                    return;
                }

                // Si se navega por anclas internas del sidebar (#seccion), no queremos
                // disparar el confirm de salida del modo admin.
                document.addEventListener('click', function (event) {
                    const enlaceSidebar = event.target.closest('#sidebarMenu .nav-link[href^="#"]');
                    if (enlaceSidebar) {
                        ignorarGuardHasta = Date.now() + 800;
                    }
                });

                window.addEventListener('popstate', function () {
                    if (Date.now() < ignorarGuardHasta) {
                        return;
                    }

                    if (window.location.hash && window.location.hash.startsWith('#')) {
                        return;
                    }

                    const shouldExit = window.confirm(
                        'Estás en modo admin editando otro usuario. ¿Quieres salir de este modo y volver a tu panel?'
                    );

                    if (shouldExit) {
                        window.location.href = stopUrl;
                        return;
                    }

                    // Si cancela, reponemos el estado para mantener el guard activo.
                    window.history.pushState(guardState, '', window.location.href);
                });
            })();
        </script>
    <?php endif; ?>