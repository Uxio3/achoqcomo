<?php
// Endpoint AJAX del dashboard admin para cargar tablas con filtros + paginacion.
// Devuelve siempre JSON.
session_start();
require_once __DIR__ . '/../../../src/lib/auth.php';
// Seguridad: solo administradores pueden consumir este endpoint.
checkRole('admin');
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_admin.php';
require_once __DIR__ . '/../../../src/lib/admin_api_helpers.php';
// Parametros base compartidos por ambas secciones.
$section = trim($_GET['section'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

try {
    if ($section === 'liquidaciones') {
        // Filtro de busqueda por nombre de restaurante.
        $search = trim($_GET['search'] ?? '');
        $periodo = trim($_GET['periodo'] ?? '');
        $estado = trim($_GET['estado'] ?? 'todos');
        // Calculamos total antes de consultar para ajustar pagina fuera de rango.
        $total = countLiquidacionesAdmin($conn, $search, $periodo, $estado);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        // Cargamos solo la pagina solicitada.
        $rows = getLiquidacionesAdmin($conn, $page, $perPage, $search, $periodo, $estado);
        adminRespondJson(200, ['success' => true, 'section' => 'liquidaciones', 'rows' => $rows, 'current_page' => $page, 'total_pages' => $totalPages]);
    }

    if ($section === 'usuarios') {
        // Filtros de usuarios: busqueda por nombre + estado + rol.
        $search = trim($_GET['search'] ?? '');
        $estadoFiltro = $_GET['estado'] ?? 'todos';
        $rolFiltro = trim((string) ($_GET['rol'] ?? 'todos'));
        // Igual que en liquidaciones, normalizamos pagina segun el total real.
        $total = countUsuariosAdmin($conn, $estadoFiltro, $search, $rolFiltro);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $rows = getUsuariosAdmin($conn, $estadoFiltro, $page, $perPage, $search, $rolFiltro);
        // Lo enviamos para que el frontend bloquee acciones sobre la propia cuenta admin.
        $idAdmin = (int) ($_SESSION['user_id'] ?? 0);
        adminRespondJson(200, ['success' => true, 'section' => 'usuarios', 'rows' => $rows, 'current_page' => $page, 'total_pages' => $totalPages, 'id_admin' => $idAdmin]);
    }

    // Si la seccion no existe, devolvemos error controlado.
    adminRespondJson(400, ['success' => false, 'message' => 'Sección no válida']);
} catch (Throwable $e) {
    error_log('dashboard_admin/get_table_data error: ' . $e->getMessage());
    adminRespondJson(500, ['success' => false, 'message' => 'Error interno al cargar los datos']);
}
?>
