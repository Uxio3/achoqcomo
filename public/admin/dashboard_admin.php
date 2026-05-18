<?php
// Punto de entrada del dashboard de administracion.
// Aqui se valida el rol, se cargan filtros/paginacion y se prepara toda la data para la vista.

session_start();

// Seguridad: solo usuarios con rol admin pueden entrar.
require_once __DIR__ . '/../../src/lib/auth.php';
checkRole('admin');

// Dependencias principales: conexion y funciones del modulo admin.
require_once __DIR__ . '/../../src/config/conexion-db.php';
require_once __DIR__ . '/../../src/lib/datos_admin.php';
require_once __DIR__ . '/../../src/config/site_settings.php';

// Tarjetas de la parte superior (resumen general).
$metricas = getMetricasAdmin($conn);
$siteSettings = loadSiteSettings();
$servicioGlobalActivo = (bool) ($siteSettings['service_enabled'] ?? true);

// Filtros y estado de UI que llegan por query params.
$filtroPedido = trim((string) ($_GET['filtro_pedido'] ?? 'todos'));
$filtroUsuario = trim((string) ($_GET['filtro_usuario'] ?? 'todos'));
$seccion = trim((string) ($_GET['seccion'] ?? 'resumen'));
$buscarLiquidacion = trim($_GET['buscar_liq'] ?? '');
$periodoLiquidacion = trim($_GET['periodo_liq'] ?? '');
$estadoLiquidacion = trim($_GET['estado_liq'] ?? 'todos');
$buscarUsuario = trim($_GET['buscar_usr'] ?? '');
$filtroRolUsuario = trim((string) ($_GET['filtro_rol_usuario'] ?? 'todos'));
$filtroResumenEstado = trim($_GET['filtro_resumen_estado'] ?? 'todos');
$filtroResumenFecha = trim($_GET['filtro_resumen_fecha'] ?? 'hoy');
$filtroResumenRestaurante = (int) ($_GET['filtro_resumen_restaurante'] ?? 0);
$filtroResumenRepartidor = trim($_GET['filtro_resumen_repartidor'] ?? 'todos');

// Configuracion de paginacion (20 por pagina).
$porPagina = 20;
$paginaLiquidaciones = max(1, (int) ($_GET['pagina_liq'] ?? 1));
$paginaUsuarios = max(1, (int) ($_GET['pagina_usr'] ?? 1));
$paginaResumen = max(1, (int) ($_GET['pagina_resumen'] ?? 1));

// Evita repetir ifs de "si la pagina supera total, ajusta al maximo".
$normalizarPagina = static function (int $paginaSolicitada, int $totalItems, int $tamPagina): int {
    $totalPaginas = max(1, (int) ceil($totalItems / $tamPagina));
    return min(max(1, $paginaSolicitada), $totalPaginas);
};

// Carga de datasets para cada bloque del dashboard.
// Reglas de conflicto automaticas al cargar el dashboard admin.
marcarPedidosEnConflictoAutomatico($conn);
$pedidosConflicto = getPedidosConflicto($conn, $filtroPedido);
$filtrosResumen = [
    'estado' => $filtroResumenEstado,
    'fecha' => $filtroResumenFecha,
    'id_restaurante' => $filtroResumenRestaurante,
    'id_repartidor' => $filtroResumenRepartidor
];
$totalPedidosResumen = countPedidosResumenAdmin($conn, $filtrosResumen);
$paginaResumen = $normalizarPagina($paginaResumen, $totalPedidosResumen, $porPagina);
$totalPaginasResumen = max(1, (int) ceil($totalPedidosResumen / $porPagina));
$pedidosResumen = getPedidosResumenAdmin($conn, $filtrosResumen, $paginaResumen, $porPagina);
$repartidoresActivos = getRepartidoresActivosAdmin($conn);
$restaurantesConPedidos = getRestaurantesConPedidosAdmin($conn);

// Contador global de pedidos en conflicto para badges (navbar + sidebar).
$totalPedidosConflicto = countPedidosConflicto($conn);

// Detectamos conflictos nuevos por marca de tiempo (mas fiable que comparar IDs).
$ultimoCambioConflicto = getUltimoCambioPedidosConflicto($conn);
if (!isset($_SESSION['admin_conflicto_ultimo_visto_at'])) {
    $_SESSION['admin_conflicto_ultimo_visto_at'] = $ultimoCambioConflicto;
}

$ultimoVistoConflicto = $_SESSION['admin_conflicto_ultimo_visto_at'] ?? null;
$hayNuevoPedidoConflicto = false;
if ($ultimoCambioConflicto !== null && $ultimoVistoConflicto !== null) {
    $hayNuevoPedidoConflicto = strtotime($ultimoCambioConflicto) > strtotime((string) $ultimoVistoConflicto);
}

// Al entrar en la seccion "Pedidos en conflicto", lo marcamos como visto.
if ($seccion === 'pedidos-conflicto') {
    $_SESSION['admin_conflicto_ultimo_visto_at'] = $ultimoCambioConflicto;
    $hayNuevoPedidoConflicto = false;
}

// Totales para construir la paginacion de cada tabla.
$totalLiquidaciones = countLiquidacionesAdmin($conn, $buscarLiquidacion, $periodoLiquidacion, $estadoLiquidacion);
$totalUsuarios = countUsuariosAdmin($conn, $filtroUsuario, $buscarUsuario, $filtroRolUsuario);

$paginaLiquidaciones = $normalizarPagina($paginaLiquidaciones, $totalLiquidaciones, $porPagina);
$paginaUsuarios = $normalizarPagina($paginaUsuarios, $totalUsuarios, $porPagina);
$totalPaginasLiquidaciones = max(1, (int) ceil($totalLiquidaciones / $porPagina));
$totalPaginasUsuarios = max(1, (int) ceil($totalUsuarios / $porPagina));
$liquidaciones = getLiquidacionesAdmin($conn, $paginaLiquidaciones, $porPagina, $buscarLiquidacion, $periodoLiquidacion, $estadoLiquidacion);
$usuarios = getUsuariosAdmin($conn, $filtroUsuario, $paginaUsuarios, $porPagina, $buscarUsuario, $filtroRolUsuario);

// ID del admin logueado para reglas de UI/acciones (ej. no desactivar su propia cuenta).
$idAdmin = (int) $_SESSION['user_id'];

// Render final de la vista.
require_once __DIR__ . '/../../src/views/dashboard_admin_view.php';
?>
