<?php
/**
 * Vista principal del dashboard de administración.
 *
 * Propósito:
 * - Estructura y render de todas las secciones del panel admin.
 * - Formularios que disparan endpoints de /api/dashboard_admin/*.
 * - Elementos consumidos por los módulos JS de /assets/js/admin/.
 *
 * Alcance:
 * - No contiene lógica de negocio pesada; solo presentación con datos
 *   ya preparados por public/admin/dashboard_admin.php.
 */
require_once __DIR__ . '/../includes/pagination.php';
include __DIR__ . '/../includes/header.php';

$nombresMeses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
?>

<link rel="stylesheet" href="/assets/css/dashboard_admin.css">

<div class="d-flex w-100">
    <?php include __DIR__ . '/../includes/sidebar_admin.php'; ?>

    <main class="flex-grow-1 p-4 bg-light admin-main">
        <!-- =========================================================
             CABECERA DEL PANEL
             Qué afecta:
             - Título y fecha visible del dashboard.
             ========================================================= -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div class="d-flex align-items-center">
                <button class="btn btn-dark d-lg-none me-3 shadow-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarAdminMenu" aria-controls="sidebarAdminMenu" title="Abrir Menú">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <h2 class="mb-0">Panel de administración</h2>
            </div>
            <span class="badge bg-dark fs-6">Fecha: <?php echo date('d/m/Y'); ?></span>
        </div>

        <!-- =========================================================
             SECCIÓN: VISIÓN GLOBAL
             Qué afecta:
             - Tarjetas de métricas.
             - Tabla "Control de pedidos" con filtros + paginación.
             - Asignación/desasignación de repartidor.
             ========================================================= -->
        <section id="resumen" class="mb-5 js-admin-section">
            <h4 class="mb-3"><i class="bi bi-speedometer2 text-primary"></i> Visión global</h4>

            <div class="row g-4">
                <div class="col-md-6 col-xl-3">
                    <div class="card shadow-sm h-100 border-0 border-start border-5 border-success">
                        <div class="card-body">
                            <h6 class="text-muted">Restaurantes activos</h6>
                            <h2 class="fw-bold mb-0"><?php echo (int) $metricas['restaurantes_activos']; ?></h2>
                            <small class="text-muted">Estado "abierto"</small>
                            <div class="d-flex gap-2 mt-2">
                                <form method="POST" action="/api/dashboard_admin/toggle_global_service.php" class="js-admin-async-form" data-form-type="servicio-global">
                                    <input type="hidden" name="service_action" value="open">
                                    <button type="submit" class="btn btn-sm btn-outline-success">Abrir servicio</button>
                                </form>
                                <form method="POST" action="/api/dashboard_admin/toggle_global_service.php" class="js-admin-async-form" data-form-type="servicio-global">
                                    <input type="hidden" name="service_action" value="close">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Cerrar servicio</button>
                                </form>
                            </div>
                            <small id="admin-global-service-status" class="d-block mt-2 <?php echo $servicioGlobalActivo ? 'text-success' : 'text-danger'; ?>">
                                <?php echo $servicioGlobalActivo ? 'Servicio global activo' : 'Servicio global pausado'; ?>
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="card shadow-sm h-100 border-0 border-start border-5 border-info">
                        <div class="card-body">
                            <h6 class="text-muted">Pedidos (mes actual)</h6>
                            <h2 class="fw-bold mb-0"><?php echo (int) $metricas['pedidos_mes_actual']; ?></h2>
                            <small class="text-muted">Volumen mensual</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="card shadow-sm h-100 border-0 border-start border-5 border-warning">
                        <div class="card-body">
                            <h6 class="text-muted">Ganancias plataforma</h6>
                            <h2 class="fw-bold mb-0"><?php echo number_format((float) $metricas['ganancias_plataforma'], 2, ',', '.'); ?> €</h2>
                            <small class="text-muted">Comisión acumulada</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="card shadow-sm h-100 border-0 border-start border-5 border-secondary">
                        <div class="card-body">
                            <h6 class="text-muted">Usuarios por rol</h6>
                            <p class="mb-1 small"><strong>Clientes:</strong> <?php echo (int) $metricas['usuarios_por_rol']['cliente']; ?></p>
                            <p class="mb-1 small"><strong>Restaurantes:</strong> <?php echo (int) $metricas['usuarios_por_rol']['restaurante']; ?></p>
                            <p class="mb-1 small"><strong>Repartidores:</strong> <?php echo (int) $metricas['usuarios_por_rol']['repartidor']; ?></p>
                            <p class="mb-0 small"><strong>Admins:</strong> <?php echo (int) $metricas['usuarios_por_rol']['admin']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow border-0 mt-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-list-check me-1 text-primary"></i> Control de pedidos</h5>
                    <span class="badge bg-light text-dark border"><?php echo (int) $totalPedidosResumen; ?> pedidos</span>
                </div>

                <!-- Filtros de Control de pedidos -->
                <div class="card-body border-bottom bg-light-subtle py-2">
                    <form method="GET" action="/admin/dashboard_admin.php" class="d-flex flex-wrap align-items-end gap-2">
                        <input type="hidden" name="seccion" value="resumen">

                        <div>
                            <label class="form-label small mb-1">Estado</label>
                            <select name="filtro_resumen_estado" class="form-select form-select-sm admin-w-180">
                                <option value="todos" <?php echo $filtroResumenEstado === 'todos' ? 'selected' : ''; ?>>Todos</option>
                                <option value="pendiente" <?php echo $filtroResumenEstado === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                <option value="en_revision_admin" <?php echo $filtroResumenEstado === 'en_revision_admin' ? 'selected' : ''; ?>>En revisión admin</option>
                                <option value="aceptado_restaurante" <?php echo $filtroResumenEstado === 'aceptado_restaurante' ? 'selected' : ''; ?>>Aceptado restaurante</option>
                                <option value="rechazado_restaurante" <?php echo $filtroResumenEstado === 'rechazado_restaurante' ? 'selected' : ''; ?>>Rechazado restaurante</option>
                                <option value="preparado_restaurante" <?php echo $filtroResumenEstado === 'preparado_restaurante' ? 'selected' : ''; ?>>Preparado restaurante</option>
                                <option value="asignado_repartidor" <?php echo $filtroResumenEstado === 'asignado_repartidor' ? 'selected' : ''; ?>>Asignado repartidor</option>
                                <option value="en_camino" <?php echo $filtroResumenEstado === 'en_camino' ? 'selected' : ''; ?>>En camino</option>
                                <option value="entregado" <?php echo $filtroResumenEstado === 'entregado' ? 'selected' : ''; ?>>Entregado</option>
                                <option value="cancelado" <?php echo $filtroResumenEstado === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label small mb-1">Fecha</label>
                            <select name="filtro_resumen_fecha" class="form-select form-select-sm admin-w-140">
                                <option value="hoy" <?php echo $filtroResumenFecha === 'hoy' ? 'selected' : ''; ?>>Hoy</option>
                                <option value="24h" <?php echo $filtroResumenFecha === '24h' ? 'selected' : ''; ?>>Últimas 24h</option>
                                <option value="7d" <?php echo $filtroResumenFecha === '7d' ? 'selected' : ''; ?>>Últimos 7 días</option>
                                <option value="todos" <?php echo $filtroResumenFecha === 'todos' ? 'selected' : ''; ?>>Todos</option>
                            </select>
                        </div>

                        <div>
                            <label class="form-label small mb-1">Restaurante</label>
                            <select name="filtro_resumen_restaurante" class="form-select form-select-sm admin-w-220">
                                <option value="0">Todos</option>
                                <?php foreach ($restaurantesConPedidos as $restFiltro): ?>
                                    <option value="<?php echo (int) $restFiltro['id']; ?>" <?php echo (int) $filtroResumenRestaurante === (int) $restFiltro['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars((string) $restFiltro['nombre_restaurante']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="form-label small mb-1">Repartidor</label>
                            <select name="filtro_resumen_repartidor" class="form-select form-select-sm admin-w-220">
                                <option value="todos" <?php echo $filtroResumenRepartidor === 'todos' ? 'selected' : ''; ?>>Todos</option>
                                <option value="sin_asignar" <?php echo $filtroResumenRepartidor === 'sin_asignar' ? 'selected' : ''; ?>>Sin asignar</option>
                                <?php foreach ($repartidoresActivos as $repFiltro): ?>
                                    <option value="<?php echo (int) $repFiltro['id']; ?>" <?php echo (string) $filtroResumenRepartidor === (string) $repFiltro['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars((string) $repFiltro['nombre_completo']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-sm btn-primary">Aplicar</button>
                            <a href="/admin/dashboard_admin.php?seccion=resumen" class="btn btn-sm btn-outline-secondary">Reset</a>
                        </div>
                    </form>
                </div>

                <!-- Tabla de pedidos -->
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0">
                            <thead class="table-primary">
                                <tr>
                                    <th class="ps-3">Hora pedido</th>
                                    <th>Cliente</th>
                                    <th>Restaurante</th>
                                    <th>Estado</th>
                                    <th class="admin-col-cambiar-estado">Cambiar estado</th>
                                    <th class="admin-col-repartidor">Repartidor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pedidosResumen)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted p-4">No hay pedidos registrados.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pedidosResumen as $pedidoResumen): ?>
                                        <?php
                                        $estadoPedido = (string) ($pedidoResumen['estado'] ?? '');
                                        $mapEstadoBadge = [
                                            'pendiente' => 'bg-warning text-dark',
                                            'en_revision_admin' => 'bg-warning text-dark',
                                            'aceptado_restaurante' => 'bg-info',
                                            'preparado_restaurante' => 'bg-primary',
                                            'asignado_repartidor' => 'bg-primary',
                                            'en_camino' => 'bg-primary',
                                            'entregado' => 'bg-success',
                                            'rechazado_restaurante' => 'bg-danger',
                                            'cancelado' => 'bg-danger'
                                        ];
                                        $claseBadge = $mapEstadoBadge[$estadoPedido] ?? 'bg-secondary';
                                        $estadoIncResumen = (string) ($pedidoResumen['estado_incidencia'] ?? '');
                                        if ($estadoPedido === 'en_revision_admin' && $estadoIncResumen === 'resuelta') {
                                            $claseBadge = 'bg-success';
                                        }
                                        ?>
                                        <tr data-id-pedido-resumen="<?php echo (int) $pedidoResumen['id']; ?>">
                                            <td class="ps-3">
                                                <span class="badge text-bg-light border">
                                                    <?php echo date('d/m/Y H:i', strtotime((string) $pedidoResumen['fecha_creacion'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="fw-semibold"><?php echo htmlspecialchars((string) $pedidoResumen['cliente']); ?></span>
                                            </td>
                                            <td>
                                                <span class="text-dark"><?php echo htmlspecialchars((string) $pedidoResumen['nombre_restaurante']); ?></span>
                                            </td>
                                            <td>
                                                <span class="badge js-pedido-resumen-estado <?php echo $claseBadge; ?>" <?php echo ($estadoPedido === 'en_revision_admin' && $estadoIncResumen === 'resuelta') ? ' title="Incidencia admin resuelta (sigue en revisión admin)"' : ''; ?>>
                                                    <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $estadoPedido))); ?>
                                                </span>
                                            </td>
                                            <td class="admin-col-cambiar-estado">
                                                <form method="POST" action="/api/dashboard_admin/update_estado_pedido_resumen.php" class="d-flex gap-2 align-items-center js-admin-async-form" data-form-type="estado-pedido-resumen">
                                                    <input type="hidden" name="id_pedido" value="<?php echo (int) $pedidoResumen['id']; ?>">
                                                    <select name="nuevo_estado" class="form-select form-select-sm admin-w-180">
                                                        <option value="pendiente" <?php echo $estadoPedido === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                                        <option value="en_revision_admin" <?php echo $estadoPedido === 'en_revision_admin' ? 'selected' : ''; ?>>En revisión admin</option>
                                                        <option value="aceptado_restaurante" <?php echo $estadoPedido === 'aceptado_restaurante' ? 'selected' : ''; ?>>Aceptado restaurante</option>
                                                        <option value="rechazado_restaurante" <?php echo $estadoPedido === 'rechazado_restaurante' ? 'selected' : ''; ?>>Rechazado restaurante</option>
                                                        <option value="preparado_restaurante" <?php echo $estadoPedido === 'preparado_restaurante' ? 'selected' : ''; ?>>Preparado restaurante</option>
                                                        <option value="asignado_repartidor" <?php echo $estadoPedido === 'asignado_repartidor' ? 'selected' : ''; ?>>Asignado repartidor</option>
                                                        <option value="en_camino" <?php echo $estadoPedido === 'en_camino' ? 'selected' : ''; ?>>En camino</option>
                                                        <option value="entregado" <?php echo $estadoPedido === 'entregado' ? 'selected' : ''; ?>>Entregado</option>
                                                        <option value="cancelado" <?php echo $estadoPedido === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-outline-primary">Cambiar</button>
                                                </form>
                                            </td>
                                            <td>
                                                <form method="POST" action="/api/dashboard_admin/asignar_repartidor_pedido.php" class="d-flex gap-2 js-admin-async-form" data-form-type="asignacion-pedido">
                                                    <input type="hidden" name="id_pedido" value="<?php echo (int) $pedidoResumen['id']; ?>">
                                                    <select name="id_repartidor" class="form-select form-select-sm js-repartidor-select admin-repartidor-select">
                                                        <option value="">Seleccionar repartidor</option>
                                                        <?php foreach ($repartidoresActivos as $repartidor): ?>
                                                            <option value="<?php echo (int) $repartidor['id']; ?>" <?php echo (int) ($pedidoResumen['id_repartidor'] ?? 0) === (int) $repartidor['id'] ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars((string) $repartidor['nombre_completo']); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-primary px-3">Asignar</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Paginación de Control de pedidos -->
                <div class="card-footer bg-white">
                    <?php
                    renderPaginacion($paginaResumen, $totalPaginasResumen, [
                        'tipo' => 'link',
                        'url_base' => '/admin/dashboard_admin.php',
                        'param_pagina' => 'pagina_resumen',
                        'query_extra' => [
                            'seccion' => 'resumen',
                            'filtro_resumen_estado' => $filtroResumenEstado,
                            'filtro_resumen_fecha' => $filtroResumenFecha,
                            'filtro_resumen_restaurante' => $filtroResumenRestaurante,
                            'filtro_resumen_repartidor' => $filtroResumenRepartidor
                        ]
                    ]);
                    ?>
                </div>
            </div>
        </section>

        <!-- =========================================================
             SECCIÓN: PEDIDOS EN CONFLICTO
             Qué afecta:
             - Gestión de incidencias de pedidos.
             - Cancelar/reabrir pedidos en revisión.
             ========================================================= -->
        <section id="pedidos-conflicto" class="mb-5 pt-3 js-admin-section d-none">
            <h4 class="mb-2"><i class="bi bi-exclamation-triangle-fill text-warning"></i> Pedidos en conflicto</h4>

            <form method="GET" action="/admin/dashboard_admin.php" class="d-flex justify-content-start gap-2 mb-3 flex-wrap bg-white border rounded-3 shadow-sm p-2">
                <input type="hidden" name="seccion" value="pedidos-conflicto">
                <input type="hidden" name="filtro_usuario" value="<?php echo htmlspecialchars($filtroUsuario); ?>">
                <select id="filtroPedido" name="filtro_pedido" class="form-select form-select-sm border-primary-subtle admin-w-170" onchange="this.form.submit()">
                    <option value="todos" <?php echo $filtroPedido === 'todos' ? 'selected' : ''; ?>>Todos</option>
                    <option value="en_revision_admin" <?php echo $filtroPedido === 'en_revision_admin' ? 'selected' : ''; ?>>En revisión</option>
                    <option value="cancelado" <?php echo $filtroPedido === 'cancelado' ? 'selected' : ''; ?>>Cancelados</option>
                </select>
            </form>

            <div class="card shadow border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0">
                            <thead class="table-primary">
                                <tr>
                                    <th># Pedido</th>
                                    <th>Fecha</th>
                                    <th>Cliente</th>
                                    <th>Restaurante</th>
                                    <th>Total</th>
                                    <th>Estado pedido</th>
                                    <th>Estado incidencia</th>
                                    <th>Nota admin</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-pedidos-conflicto">
                                <?php require __DIR__ . '/partials/admin_pedidos_conflicto_tbody.php'; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- =========================================================
             SECCIÓN: LIQUIDACIONES
             Qué afecta:
             - Búsqueda/filtro de liquidaciones.
             - Cambio de estado de liquidación.
             - Paginación AJAX (loadLiquidaciones).
             ========================================================= -->
        <section id="liquidaciones" class="mb-5 pt-3 js-admin-section d-flex flex-column d-none admin-section-tall">
            <h4 class="mb-2"><i class="bi bi-cash-stack text-success"></i> Gestión de liquidaciones</h4>

            <form id="form-buscar-liquidaciones" class="d-flex justify-content-start gap-2 mb-3 flex-wrap bg-white border rounded-3 shadow-sm p-2">
                <input id="buscarLiquidacionInput" type="text" class="form-control form-control-sm border-primary-subtle admin-w-220" placeholder="Buscar restaurante..." value="<?php echo htmlspecialchars($buscarLiquidacion); ?>">
                <input id="periodoLiquidacionInput" type="month" class="form-control form-control-sm border-primary-subtle admin-w-170" value="<?php echo htmlspecialchars($periodoLiquidacion ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                <select id="estadoLiquidacionInput" class="form-select form-select-sm border-primary-subtle admin-w-150">
                    <option value="todos" <?php echo ($estadoLiquidacion ?? 'todos') === 'todos' ? 'selected' : ''; ?>>Todos</option>
                    <option value="pendiente" <?php echo ($estadoLiquidacion ?? '') === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                    <option value="cancelada" <?php echo ($estadoLiquidacion ?? '') === 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                    <option value="pagada" <?php echo ($estadoLiquidacion ?? '') === 'pagada' ? 'selected' : ''; ?>>Pagada</option>
                </select>
                <button type="button" id="btnBuscarLiquidaciones" class="btn btn-sm btn-primary shadow-sm">Buscar</button>
                <button type="button" id="btnResetLiquidaciones" class="btn btn-sm btn-light border shadow-sm">Reset</button>
            </form>

            <div class="card shadow border-0 flex-grow-1">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0">
                            <thead class="table-success">
                                <tr>
                                    <th>Periodo</th>
                                    <th>Restaurante</th>
                                    <th>Pedidos</th>
                                    <th>Total generado</th>
                                    <th>Comisión</th>
                                    <th>Estado</th>
                                    <th class="text-end">Acción</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-liquidaciones">
                                <?php if (empty($liquidaciones)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted p-5">No hay liquidaciones registradas.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($liquidaciones as $liq): ?>
                                        <tr>
                                            <td><?php $mes = (int) $liq['mes']; echo $nombresMeses[$mes] . ' ' . (int) $liq['year']; ?></td>
                                            <td><?php echo htmlspecialchars($liq['nombre_restaurante']); ?></td>
                                            <td><?php echo (int) $liq['total_pedidos']; ?></td>
                                            <td><?php echo number_format((float) $liq['total_pagado'], 2, ',', '.'); ?> €</td>
                                            <td class="text-danger"><?php echo number_format((float) $liq['comision_total'], 2, ',', '.'); ?> €</td>
                                            <td>
                                                <?php if ($liq['estado'] === 'pagada'): ?>
                                                    <span class="badge bg-success js-liquidacion-estado">Pagada</span>
                                                <?php elseif ($liq['estado'] === 'pendiente'): ?>
                                                    <span class="badge bg-warning text-dark js-liquidacion-estado">Pendiente</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary js-liquidacion-estado">Cancelada</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <form method="POST" action="/api/dashboard_admin/update_liquidacion.php" class="d-flex gap-2 justify-content-end js-admin-async-form" data-form-type="liquidacion">
                                                    <input type="hidden" name="id_liquidacion" value="<?php echo (int) $liq['id']; ?>">
                                                    <select name="nuevo_estado" class="form-select form-select-sm js-liquidacion-select admin-w-140">
                                                        <option value="pendiente" <?php echo $liq['estado'] === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                                        <option value="pagada" <?php echo $liq['estado'] === 'pagada' ? 'selected' : ''; ?>>Pagada</option>
                                                        <option value="cancelada" <?php echo $liq['estado'] === 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-outline-primary">Guardar</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <nav class="mt-auto pt-3" id="paginacion-liquidaciones">
                <?php
                renderPaginacion($paginaLiquidaciones, $totalPaginasLiquidaciones, [
                    'tipo' => 'ajax',
                    'callback_js' => 'loadLiquidaciones'
                ]);
                ?>
            </nav>
        </section>

        <!-- =========================================================
             SECCIÓN: USUARIOS
             Qué afecta:
             - Activar/desactivar usuarios.
             - Entrada en modo "Editar como admin" (impersonación).
             - Paginación AJAX (loadUsuarios).
             ========================================================= -->
        <section id="usuarios" class="mb-5 pt-3 js-admin-section d-flex flex-column d-none admin-section-tall">
            <h4 class="mb-2"><i class="bi bi-people-fill"></i> Gestión de usuarios</h4>

            <form id="form-buscar-usuarios" class="d-flex justify-content-start gap-2 mb-3 flex-wrap bg-white border rounded-3 shadow-sm p-2">
                <select id="filtroUsuario" class="form-select form-select-sm border-primary-subtle admin-w-150">
                    <option value="todos" <?php echo $filtroUsuario === 'todos' ? 'selected' : ''; ?>>Todos</option>
                    <option value="activos" <?php echo $filtroUsuario === 'activos' ? 'selected' : ''; ?>>Activos</option>
                    <option value="inactivos" <?php echo $filtroUsuario === 'inactivos' ? 'selected' : ''; ?>>Inactivos</option>
                </select>
                <select id="filtroRolUsuario" class="form-select form-select-sm border-primary-subtle admin-w-170">
                    <option value="todos" <?php echo ($filtroRolUsuario ?? 'todos') === 'todos' ? 'selected' : ''; ?>>Todos los roles</option>
                    <option value="cliente" <?php echo ($filtroRolUsuario ?? '') === 'cliente' ? 'selected' : ''; ?>>Cliente</option>
                    <option value="restaurante" <?php echo ($filtroRolUsuario ?? '') === 'restaurante' ? 'selected' : ''; ?>>Restaurante</option>
                    <option value="repartidor" <?php echo ($filtroRolUsuario ?? '') === 'repartidor' ? 'selected' : ''; ?>>Repartidor</option>
                    <option value="admin" <?php echo ($filtroRolUsuario ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
                <input id="buscarUsuarioInput" type="text" class="form-control form-control-sm border-primary-subtle admin-w-220" placeholder="Buscar usuario..." value="<?php echo htmlspecialchars($buscarUsuario); ?>">
                <button type="button" id="btnBuscarUsuarios" class="btn btn-sm btn-primary shadow-sm">Buscar</button>
                <button type="button" id="btnResetUsuarios" class="btn btn-sm btn-light border shadow-sm">Reset</button>
            </form>

            <div class="card shadow border-0 flex-grow-1">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped align-middle mb-0">
                            <thead class="table-info">
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th>Cambiar rol</th>
                                    <th>Estado</th>
                                    <th class="text-end">Acciones</th>
                                    <th class="text-center">Editar</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-usuarios">
                                <?php if (empty($usuarios)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted p-5">No hay usuarios.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($usuarios as $usuario): ?>
                                        <tr>
                                            <td><?php echo (int) $usuario['id']; ?></td>
                                            <td><?php echo htmlspecialchars($usuario['nombre_completo']); ?></td>
                                            <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                            <td>
                                                <?php if ((int) $usuario['id'] === (int) $idAdmin): ?>
                                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($usuario['rol']); ?></span>
                                                <?php else: ?>
                                                    <select name="nuevo_rol" class="form-select form-select-sm js-usuario-rol-select admin-w-170">
                                                        <option value="cliente" <?php echo $usuario['rol'] === 'cliente' ? 'selected' : ''; ?>>Cliente</option>
                                                        <option value="restaurante" <?php echo $usuario['rol'] === 'restaurante' ? 'selected' : ''; ?>>Restaurante</option>
                                                        <option value="repartidor" <?php echo $usuario['rol'] === 'repartidor' ? 'selected' : ''; ?>>Repartidor</option>
                                                        <option value="admin" <?php echo $usuario['rol'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                    </select>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ((int) $usuario['id'] === (int) $idAdmin): ?>
                                                    <span class="text-muted small">-</span>
                                                <?php else: ?>
                                                    <form method="POST" action="/api/dashboard_admin/update_usuario_rol.php" class="d-inline js-admin-async-form" data-form-type="usuario-rol">
                                                        <input type="hidden" name="id_usuario" value="<?php echo (int) $usuario['id']; ?>">
                                                        <input type="hidden" name="nuevo_rol" value="<?php echo htmlspecialchars((string) $usuario['rol'], ENT_QUOTES, 'UTF-8'); ?>" class="js-usuario-rol-hidden">
                                                        <button type="submit" class="btn btn-sm btn-outline-primary js-usuario-rol-btn">Cambiar</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ((int) $usuario['usuario_activo'] === 1): ?>
                                                    <span class="badge bg-success js-usuario-estado">Activo</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger js-usuario-estado">Inactivo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <?php if ((int) $usuario['id'] === (int) $idAdmin): ?>
                                                    <span class="badge bg-dark">Tu cuenta</span>
                                                <?php else: ?>
                                                    <form method="POST" action="/api/dashboard_admin/toggle_usuario.php" class="d-inline js-admin-async-form" data-form-type="usuario">
                                                        <input type="hidden" name="id_usuario" value="<?php echo (int) $usuario['id']; ?>">
                                                        <?php if ((int) $usuario['usuario_activo'] === 1): ?>
                                                            <button type="submit" class="btn btn-sm btn-outline-danger js-usuario-btn">Desactivar</button>
                                                        <?php else: ?>
                                                            <button type="submit" class="btn btn-sm btn-outline-success js-usuario-btn">Activar</button>
                                                        <?php endif; ?>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ((int) $usuario['id'] === (int) $idAdmin): ?>
                                                    <span class="text-muted small">-</span>
                                                <?php else: ?>
                                                    <form method="POST" action="/api/dashboard_admin/start_impersonation.php" class="d-inline">
                                                        <input type="hidden" name="id_usuario" value="<?php echo (int) $usuario['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-primary">Editar como admin</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <nav class="mt-auto pt-3" id="paginacion-usuarios">
                <?php
                renderPaginacion($paginaUsuarios, $totalPaginasUsuarios, [
                    'tipo' => 'ajax',
                    'callback_js' => 'loadUsuarios'
                ]);
                ?>
            </nav>
        </section>

        <!-- =========================================================
             SECCIÓN: AJUSTES DEL SITIO
             Qué afecta:
             - Configuración global visible en header/index/footer.
             - Guardado via /api/dashboard_admin/update_site_settings.php.
             - UI de bloqueo/desbloqueo gestionada por /assets/js/admin/ajustes_admin.js.
             ========================================================= -->
        <section id="ajustes" class="mb-5 pt-3 js-admin-section d-none">
            <h4 class="mb-3"><i class="bi bi-sliders text-primary"></i> Ajustes del sitio</h4>

            <form id="form-ajustes-sitio" method="POST" action="/api/dashboard_admin/update_site_settings.php" enctype="multipart/form-data" class="card shadow border-0">
                <div class="card-body">
                    <div class="ajuste-bloque mb-3">
                        <h5 class="ajuste-titulo"><i class="bi bi-palette me-1"></i> Identidad</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="ajuste-item">
                                    <label class="form-label">Brand del navbar</label>
                                    <input type="text" name="navbar_brand" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['navbar_brand'] ?? 'Acho Q Como')); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="ajuste-item">
                                    <label class="form-label">Logo del sitio</label>
                                    <input type="file" name="logo_file" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                                    <small class="text-muted">Se guardará como <code>/assets/img/logo.jpg</code>.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ajuste-bloque mb-3">
                        <h5 class="ajuste-titulo"><i class="bi bi-megaphone me-1"></i> Hero de portada</h5>
                        <div class="row g-3">
                            <div class="col-12">
                                <div class="ajuste-item">
                                    <label class="form-label">Título principal</label>
                                    <input type="text" name="hero_title" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['hero_title'] ?? '')); ?>">
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="ajuste-item">
                                    <label class="form-label">Subtítulo</label>
                                    <input type="text" name="hero_subtitle" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['hero_subtitle'] ?? '')); ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ajuste-bloque mb-3">
                        <h5 class="ajuste-titulo"><i class="bi bi-layout-text-window-reverse me-1"></i> Footer</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="ajuste-item">
                                    <label class="form-label">Título bloque "Sobre nosotros"</label>
                                    <input type="text" name="footer_about_title" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['footer_about_title'] ?? '')); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="ajuste-item">
                                    <label class="form-label">Título bloque "Contacto"</label>
                                    <input type="text" name="footer_contact_title" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['footer_contact_title'] ?? '')); ?>">
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="ajuste-item">
                                    <label class="form-label">Texto "Sobre nosotros"</label>
                                    <textarea name="footer_about_text" class="form-control" rows="2"><?php echo htmlspecialchars((string) ($siteSettings['footer_about_text'] ?? '')); ?></textarea>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="ajuste-item">
                                    <label class="form-label">Dirección</label>
                                    <input type="text" name="footer_contact_address" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['footer_contact_address'] ?? '')); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="ajuste-item">
                                    <label class="form-label">Teléfono</label>
                                    <input type="text" name="footer_contact_phone" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['footer_contact_phone'] ?? '')); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="ajuste-item">
                                    <label class="form-label">Email</label>
                                    <input type="text" name="footer_contact_email" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['footer_contact_email'] ?? '')); ?>">
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="ajuste-item">
                                    <label class="form-label">Texto de derechos</label>
                                    <input type="text" name="footer_rights_text" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['footer_rights_text'] ?? '')); ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ajuste-bloque mb-3">
                        <h6 class="ajuste-titulo"><i class="bi bi-link-45deg me-1"></i> Enlaces rápidos</h6>
                        <div class="row g-3">
                            <?php for ($i = 0; $i < 4; $i++): ?>
                                <?php $link = $siteSettings['footer_links'][$i] ?? ['label' => '', 'url' => '#']; ?>
                                <div class="col-md-6">
                                    <div class="ajuste-item">
                                        <label class="form-label">Texto enlace <?php echo $i + 1; ?></label>
                                        <input type="text" name="link_<?php echo $i + 1; ?>_label" class="form-control mb-2" value="<?php echo htmlspecialchars((string) ($link['label'] ?? '')); ?>">
                                        <label class="form-label">URL enlace <?php echo $i + 1; ?></label>
                                        <input type="text" name="link_<?php echo $i + 1; ?>_url" class="form-control" value="<?php echo htmlspecialchars((string) ($link['url'] ?? '#')); ?>">
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="ajuste-bloque">
                        <h6 class="ajuste-titulo"><i class="bi bi-share me-1"></i> Redes sociales</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="ajuste-item">
                                    <label class="form-label">Facebook</label>
                                    <input type="text" name="social_facebook" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['footer_social']['facebook'] ?? '')); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="ajuste-item">
                                    <label class="form-label">Twitter/X</label>
                                    <input type="text" name="social_twitter" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['footer_social']['twitter'] ?? '')); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="ajuste-item">
                                    <label class="form-label">Instagram</label>
                                    <input type="text" name="social_instagram" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['footer_social']['instagram'] ?? '')); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="ajuste-item">
                                    <label class="form-label">LinkedIn</label>
                                    <input type="text" name="social_linkedin" class="form-control" value="<?php echo htmlspecialchars((string) ($siteSettings['footer_social']['linkedin'] ?? '')); ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white d-flex justify-content-center">
                    <button type="submit" class="btn btn-primary px-4">Guardar ajustes</button>
                </div>
            </form>
        </section>
    </main>
</div>

<!-- =============================================================
     TOAST GLOBAL DE ACCIONES ADMIN
     Qué afecta:
     - Feedback de éxito/error mostrado por módulos JS de /assets/js/admin/.
     ============================================================= -->
<div class="toast-container position-fixed bottom-0 end-0 p-3 admin-toast-container">
    <div id="adminActionToast" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="2600" data-bs-autohide="true">
        <div class="d-flex">
            <div id="adminActionToastBody" class="toast-body">Acción guardada correctamente.</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<!-- Estado inicial de sección activa para el JS -->
<script>window.ADMIN_ACTIVE_SECTION = "<?php echo htmlspecialchars($seccion, ENT_QUOTES, 'UTF-8'); ?>";</script>
<script src="/assets/js/admin/core_admin.js"></script>
<script src="/assets/js/admin/tablas_admin.js"></script>
<script src="/assets/js/admin/acciones_admin.js"></script>
<script src="/assets/js/admin/filtros_admin.js"></script>
<script src="/assets/js/admin/ajustes_admin.js"></script>
<script src="/assets/js/admin/inicio_admin.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
