<?php
// src/lib/datos_admin.php

function getTotalRestaurantesActivos($conn)
{
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM restaurantes WHERE estado = 'abierto'");
    $stmt->execute();
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int) ($resultado['total'] ?? 0);
}

function getTotalPedidosMesActual($conn)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM pedidos
        WHERE MONTH(fecha_creacion) = MONTH(CURRENT_DATE())
        AND YEAR(fecha_creacion) = YEAR(CURRENT_DATE())
    ");
    $stmt->execute();
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int) ($resultado['total'] ?? 0);
}

function getGananciasPlataforma($conn)
{
    $stmt = $conn->prepare("SELECT COALESCE(SUM(comision_total), 0) AS total FROM liquidaciones");
    $stmt->execute();
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    return (float) ($resultado['total'] ?? 0);
}

function getUsuariosPorRol($conn)
{
    $usuariosPorRol = [
        'cliente' => 0,
        'restaurante' => 0,
        'repartidor' => 0,
        'admin' => 0
    ];

    $stmt = $conn->prepare("SELECT rol, COUNT(*) AS total FROM usuarios GROUP BY rol");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        if (isset($usuariosPorRol[$row['rol']])) {
            $usuariosPorRol[$row['rol']] = (int) $row['total'];
        }
    }

    return $usuariosPorRol;
}

function getMetricasAdmin($conn)
{
    return [
        'restaurantes_activos' => getTotalRestaurantesActivos($conn),
        'pedidos_mes_actual' => getTotalPedidosMesActual($conn),
        'ganancias_plataforma' => getGananciasPlataforma($conn),
        'usuarios_por_rol' => getUsuariosPorRol($conn)
    ];
}

/**
 * Estado del pedido y de la incidencia admin (si existe tabla/fila).
 * Usado para badges en "Control de pedidos" y respuestas AJAX.
 */
function getPedidoEstadoEIncidenciaAdmin($conn, int $idPedido): ?array
{
    if ($idPedido <= 0) {
        return null;
    }

    $stmt = $conn->prepare('SELECT estado FROM pedidos WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $idPedido]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$p) {
        return null;
    }

    $out = [
        'estado' => (string) ($p['estado'] ?? ''),
        'estado_incidencia' => null,
    ];

    if (adminTableExists($conn, 'admin_incidencias_pedido')) {
        $stmtI = $conn->prepare('SELECT estado_incidencia FROM admin_incidencias_pedido WHERE id_pedido = :id LIMIT 1');
        $stmtI->execute(['id' => $idPedido]);
        $i = $stmtI->fetch(PDO::FETCH_ASSOC);
        if ($i && isset($i['estado_incidencia'])) {
            $out['estado_incidencia'] = (string) $i['estado_incidencia'];
        }
    }

    return $out;
}

/**
 * Devuelve todos los pedidos para la tabla de control rapido en "Vision global".
 * Incluye cliente, restaurante y repartidor (si ya fue asignado).
 */
function getPedidosResumenAdmin($conn, array $filtros = [], int $pagina = 1, int $porPagina = 20)
{
    $estado = trim((string) ($filtros['estado'] ?? 'todos'));
    $fecha = trim((string) ($filtros['fecha'] ?? 'hoy'));
    $idRestaurante = (int) ($filtros['id_restaurante'] ?? 0);
    $idRepartidor = (string) ($filtros['id_repartidor'] ?? 'todos');

    $where = [];
    $params = [];

    $estadosPermitidos = [
        'todos', 'pendiente', 'en_revision_admin', 'aceptado_restaurante',
        'rechazado_restaurante', 'preparado_restaurante', 'asignado_repartidor',
        'en_camino', 'entregado', 'cancelado'
    ];
    if (!in_array($estado, $estadosPermitidos, true)) {
        $estado = 'todos';
    }
    if ($estado !== 'todos') {
        $where[] = "pedidos.estado = :estado";
        $params['estado'] = $estado;
    }

    if ($fecha === 'hoy') {
        $where[] = "DATE(pedidos.fecha_creacion) = CURDATE()";
    } elseif ($fecha === '24h') {
        $where[] = "pedidos.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    } elseif ($fecha === '7d') {
        $where[] = "pedidos.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    }

    if ($idRestaurante > 0) {
        $where[] = "pedidos.id_restaurante = :id_restaurante";
        $params['id_restaurante'] = $idRestaurante;
    }

    if ($idRepartidor === 'sin_asignar') {
        $where[] = "pedidos.id_repartidor IS NULL";
    } elseif (ctype_digit($idRepartidor) && (int) $idRepartidor > 0) {
        $where[] = "pedidos.id_repartidor = :id_repartidor";
        $params['id_repartidor'] = (int) $idRepartidor;
    }

    $whereClause = '';
    if (!empty($where)) {
        $whereClause = 'WHERE ' . implode(' AND ', $where);
    }

    $offset = max(0, ($pagina - 1) * $porPagina);

    if (adminTableExists($conn, 'admin_incidencias_pedido')) {
        $sqlSelectInc = ', admin_incidencias_pedido.estado_incidencia AS estado_incidencia';
        $sqlJoinInc = 'LEFT JOIN admin_incidencias_pedido ON admin_incidencias_pedido.id_pedido = pedidos.id';
    } else {
        $sqlSelectInc = ', NULL AS estado_incidencia';
        $sqlJoinInc = '';
    }

    $stmt = $conn->prepare("
        SELECT
            pedidos.id,
            pedidos.fecha_creacion,
            pedidos.estado,
            pedidos.id_repartidor,
            clientes.nombre_completo AS cliente,
            restaurantes.nombre_restaurante,
            repartidores.nombre_completo AS repartidor_nombre
            {$sqlSelectInc}
        FROM pedidos
        JOIN usuarios AS clientes ON pedidos.id_cliente = clientes.id
        JOIN restaurantes ON pedidos.id_restaurante = restaurantes.id
        LEFT JOIN usuarios AS repartidores ON pedidos.id_repartidor = repartidores.id
        {$sqlJoinInc}
        $whereClause
        ORDER BY pedidos.fecha_creacion DESC
        LIMIT :limite OFFSET :offset
    ");

    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function countPedidosResumenAdmin($conn, array $filtros = []): int
{
    $estado = trim((string) ($filtros['estado'] ?? 'todos'));
    $fecha = trim((string) ($filtros['fecha'] ?? 'hoy'));
    $idRestaurante = (int) ($filtros['id_restaurante'] ?? 0);
    $idRepartidor = (string) ($filtros['id_repartidor'] ?? 'todos');

    $where = [];
    $params = [];

    $estadosPermitidos = [
        'todos', 'pendiente', 'en_revision_admin', 'aceptado_restaurante',
        'rechazado_restaurante', 'preparado_restaurante', 'asignado_repartidor',
        'en_camino', 'entregado', 'cancelado'
    ];
    if (!in_array($estado, $estadosPermitidos, true)) {
        $estado = 'todos';
    }
    if ($estado !== 'todos') {
        $where[] = "pedidos.estado = :estado";
        $params['estado'] = $estado;
    }

    if ($fecha === 'hoy') {
        $where[] = "DATE(pedidos.fecha_creacion) = CURDATE()";
    } elseif ($fecha === '24h') {
        $where[] = "pedidos.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    } elseif ($fecha === '7d') {
        $where[] = "pedidos.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    }

    if ($idRestaurante > 0) {
        $where[] = "pedidos.id_restaurante = :id_restaurante";
        $params['id_restaurante'] = $idRestaurante;
    }

    if ($idRepartidor === 'sin_asignar') {
        $where[] = "pedidos.id_repartidor IS NULL";
    } elseif (ctype_digit($idRepartidor) && (int) $idRepartidor > 0) {
        $where[] = "pedidos.id_repartidor = :id_repartidor";
        $params['id_repartidor'] = (int) $idRepartidor;
    }

    $whereClause = '';
    if (!empty($where)) {
        $whereClause = 'WHERE ' . implode(' AND ', $where);
    }

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM pedidos
        JOIN usuarios AS clientes ON pedidos.id_cliente = clientes.id
        JOIN restaurantes ON pedidos.id_restaurante = restaurantes.id
        LEFT JOIN usuarios AS repartidores ON pedidos.id_repartidor = repartidores.id
        $whereClause
    ");
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int) ($row['total'] ?? 0);
}

/**
 * Lista repartidores activos para asignaciones manuales de pedidos.
 */
function getRepartidoresActivosAdmin($conn)
{
    $stmt = $conn->prepare("
        SELECT id, nombre_completo
        FROM usuarios
        WHERE rol = 'repartidor' AND usuario_activo = 1
        ORDER BY nombre_completo ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getRestaurantesConPedidosAdmin($conn)
{
    $stmt = $conn->prepare("
        SELECT DISTINCT restaurantes.id, restaurantes.nombre_restaurante
        FROM pedidos
        JOIN restaurantes ON pedidos.id_restaurante = restaurantes.id
        ORDER BY restaurantes.nombre_restaurante ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Marca automaticamente pedidos en conflicto con reglas basicas:
 * 1) Pedido pendiente con mas de 10 minutos sin gestion.
 * 2) Pedido con pago en estado "fallido".
 *
 * Nota operativa:
 * - Para evitar que pedidos historicos (muy antiguos) entren solos en conflicto
 *   al abrir el dashboard, la regla de tiempo se aplica solo a pedidos recientes.
 */
function marcarPedidosEnConflictoAutomatico($conn): void
{
    // Regla 1: pendientes sin gestionar > 10 min (solo ventana reciente) -> revision admin.
    $stmtPendientes = $conn->prepare("
        UPDATE pedidos
        SET estado = 'en_revision_admin'
        WHERE estado = 'pendiente'
          AND fecha_creacion <= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
          AND fecha_creacion >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $stmtPendientes->execute();

    // Regla 2: pagos fallidos relacionados -> en revision de admin.
    $stmtPagosFallidos = $conn->prepare("
        UPDATE pedidos
        INNER JOIN pagos ON pagos.id_pedido = pedidos.id
        SET pedidos.estado = 'en_revision_admin'
        WHERE pagos.estado_pago = 'fallido'
          AND pedidos.estado NOT IN ('entregado', 'cancelado')
    ");
    $stmtPagosFallidos->execute();

    // Sincronización: cualquier pedido que quede en revisión admin debe tener
    // una incidencia asociada para su seguimiento operativo.
    ensureIncidenciasParaPedidosEnRevisionAdmin($conn, 'Generada automáticamente por regla de conflicto');
}

/**
 * Verifica si una tabla existe en el esquema activo.
 * Evitamos DDL en runtime (CREATE TABLE) para que la estructura
 * de BD se gestione por migraciones controladas.
 */
function adminTableExists($conn, string $tableName): bool
{
    static $cache = [];
    if (isset($cache[$tableName])) {
        return $cache[$tableName];
    }

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = :table_name
    ");
    $stmt->execute(['table_name' => $tableName]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $cache[$tableName] = ((int) ($row['total'] ?? 0)) > 0;

    return $cache[$tableName];
}

/**
 * Garantiza fila en admin_incidencias_pedido para pedidos en revision admin.
 * - Inserta con estado "abierta" solo si no habia incidencia.
 * - Si ya existe, no toca estado_incidencia (evita reabrir "resuelta" al cargar el dashboard).
 * - Rellena nota solo cuando esta vacia.
 */
function ensureIncidenciasParaPedidosEnRevisionAdmin($conn, string $notaPorDefecto = 'Incidencia abierta por sistema'): bool
{
    if (!adminTableExists($conn, 'admin_incidencias_pedido')) {
        return false;
    }

    $stmt = $conn->prepare("
        INSERT INTO admin_incidencias_pedido (id_pedido, estado_incidencia, nota_admin)
        SELECT pedidos.id, 'abierta', :nota_admin
        FROM pedidos
        WHERE pedidos.estado = 'en_revision_admin'
        ON DUPLICATE KEY UPDATE
            estado_incidencia = admin_incidencias_pedido.estado_incidencia,
            nota_admin = CASE
                WHEN admin_incidencias_pedido.nota_admin IS NULL OR admin_incidencias_pedido.nota_admin = ''
                    THEN VALUES(nota_admin)
                ELSE admin_incidencias_pedido.nota_admin
            END
    ");

    return $stmt->execute([
        'nota_admin' => $notaPorDefecto,
    ]);
}

/**
 * Fragmento SQL: pedido en "conflicto operativo" (requiere tabla admin_incidencias_pedido).
 * - Incidencia abierta o en proceso; o
 * - Pedido en revision admin sin fila de incidencia (pendiente de sincronizar).
 */
function adminSqlWherePedidoConflictoOperativo(string $aliasPedido = 'pedidos'): string
{
    $p = $aliasPedido;
    $tablaInc = 'admin_incidencias_pedido';

    // Hay ticket admin todavia abierto o en curso.
    $sqlIncidenciaActiva =
        "EXISTS (\n"
        . "    SELECT 1\n"
        . "    FROM {$tablaInc} inc_activa\n"
        . "    WHERE inc_activa.id_pedido = {$p}.id\n"
        . "      AND inc_activa.estado_incidencia IN ('abierta', 'en_proceso')\n"
        . ')';

    // Revision admin pero aun sin fila en admin_incidencias_pedido (sync pendiente).
    $sqlRevisionSinTicket =
        "(\n"
        . "    {$p}.estado = 'en_revision_admin'\n"
        . "    AND NOT EXISTS (\n"
        . "        SELECT 1\n"
        . "        FROM {$tablaInc} inc_row\n"
        . "        WHERE inc_row.id_pedido = {$p}.id\n"
        . "    )\n"
        . ')';

    return '(' . $sqlIncidenciaActiva . ' OR ' . $sqlRevisionSinTicket . ')';
}

/**
 * Lista pedidos en conflicto: solo cola operativa (incidencia activa o revision sin ticket).
 * Si no existe la tabla de incidencias, se mantiene el criterio historico por estado de pedido.
 */
function getPedidosConflicto($conn, $estadoFiltro = 'todos')
{
    $estadosPermitidos = ['todos', 'en_revision_admin', 'cancelado'];
    if (!in_array($estadoFiltro, $estadosPermitidos, true)) {
        $estadoFiltro = 'todos';
    }
    $incidenciasDisponibles = adminTableExists($conn, 'admin_incidencias_pedido');

    if ($incidenciasDisponibles) {
        $whereOperativo = adminSqlWherePedidoConflictoOperativo('pedidos');
        $filtraPorEstadoPedido = in_array($estadoFiltro, ['en_revision_admin', 'cancelado'], true);
        $whereFiltroEstado = $filtraPorEstadoPedido ? ' AND pedidos.estado = :estado' : '';

        $stmt = $conn->prepare("
            SELECT
                pedidos.id,
                pedidos.estado,
                pedidos.total,
                pedidos.fecha_creacion,
                pedidos.direccion_entrega,
                usuarios.nombre_completo AS cliente,
                restaurantes.nombre_restaurante,
                COALESCE(admin_incidencias_pedido.estado_incidencia, 'abierta') AS estado_incidencia,
                COALESCE(admin_incidencias_pedido.nota_admin, '') AS nota_admin
            FROM pedidos
            JOIN usuarios ON pedidos.id_cliente = usuarios.id
            JOIN restaurantes ON pedidos.id_restaurante = restaurantes.id
            LEFT JOIN admin_incidencias_pedido ON admin_incidencias_pedido.id_pedido = pedidos.id
            WHERE {$whereOperativo}{$whereFiltroEstado}
            ORDER BY pedidos.fecha_creacion DESC
        ");

        $stmt->execute($filtraPorEstadoPedido ? ['estado' => $estadoFiltro] : []);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $whereEstado = "pedidos.estado IN ('en_revision_admin', 'cancelado')";
    if ($estadoFiltro !== 'todos') {
        $whereEstado = "pedidos.estado = :estado";
    }

    $stmt = $conn->prepare("
        SELECT
            pedidos.id,
            pedidos.estado,
            pedidos.total,
            pedidos.fecha_creacion,
            pedidos.direccion_entrega,
            usuarios.nombre_completo AS cliente,
            restaurantes.nombre_restaurante,
            'abierta' AS estado_incidencia,
            '' AS nota_admin
        FROM pedidos
        JOIN usuarios ON pedidos.id_cliente = usuarios.id
        JOIN restaurantes ON pedidos.id_restaurante = restaurantes.id
        WHERE $whereEstado
        ORDER BY pedidos.fecha_creacion DESC
    ");

    if ($estadoFiltro === 'todos') {
        $stmt->execute();
    } else {
        $stmt->execute(['estado' => $estadoFiltro]);
    }

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Cuenta pedidos visibles en "Pedidos en conflicto" (misma regla que getPedidosConflicto).
 * Se usa para badges y alertas de navegación.
 */
function countPedidosConflicto($conn): int
{
    if (adminTableExists($conn, 'admin_incidencias_pedido')) {
        $whereOperativo = adminSqlWherePedidoConflictoOperativo('pedidos');
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM pedidos
            WHERE {$whereOperativo}
        ");
    } else {
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM pedidos
            WHERE estado IN ('en_revision_admin', 'cancelado')
        ");
    }
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int) ($row['total'] ?? 0);
}

/**
 * Marca temporal del conflicto más reciente para badges de "nuevo".
 */
function getUltimoCambioPedidosConflicto($conn): ?string
{
    $stmt = $conn->prepare("
        SELECT MAX(COALESCE(updated_at, fecha_creacion)) AS ultimo_cambio
        FROM pedidos
        WHERE estado IN ('en_revision_admin', 'cancelado')
    ");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $ultimoCambio = $row['ultimo_cambio'] ?? null;
    return $ultimoCambio !== null ? (string) $ultimoCambio : null;
}

function getLiquidacionesAdmin($conn, $pagina = 1, $porPagina = 20, $busqueda = '', $periodo = '', $estado = 'todos')
{
    $offset = max(0, ((int) $pagina - 1) * (int) $porPagina);
    $busqueda = trim((string) $busqueda);
    $periodo = trim((string) $periodo);
    $estado = trim((string) $estado);
    $where = [];
    $params = [];

    if ($busqueda !== '') {
        $where[] = "restaurantes.nombre_restaurante LIKE :busqueda";
        $params['busqueda'] = '%' . $busqueda . '%';
    }

    if ($periodo !== '' && preg_match('/^\d{4}-\d{2}$/', $periodo)) {
        [$year, $mes] = explode('-', $periodo);
        $where[] = "liquidaciones.`year` = :filtro_year AND liquidaciones.mes = :filtro_mes";
        $params['filtro_year'] = (int) $year;
        $params['filtro_mes'] = (int) $mes;
    }

    $estadosPermitidos = ['todos', 'pendiente', 'cancelada', 'pagada'];
    if (!in_array($estado, $estadosPermitidos, true)) {
        $estado = 'todos';
    }
    if ($estado !== 'todos') {
        $where[] = "liquidaciones.estado = :filtro_estado";
        $params['filtro_estado'] = $estado;
    }

    $whereClause = '';
    if (!empty($where)) {
        $whereClause = 'WHERE ' . implode(' AND ', $where);
    }

    $stmt = $conn->prepare("
        SELECT
            liquidaciones.id,
            liquidaciones.id_restaurante,
            liquidaciones.mes,
            liquidaciones.`year`,
            liquidaciones.total_pedidos,
            liquidaciones.total_pagado,
            liquidaciones.comision_porcentaje,
            liquidaciones.comision_total,
            liquidaciones.estado,
            liquidaciones.fecha_creacion,
            liquidaciones.fecha_pago,
            restaurantes.nombre_restaurante
        FROM liquidaciones
        JOIN restaurantes ON liquidaciones.id_restaurante = restaurantes.id
        $whereClause
        ORDER BY
            CASE
                WHEN liquidaciones.`year` = YEAR(CURRENT_DATE()) AND liquidaciones.mes = MONTH(CURRENT_DATE()) THEN 0
                ELSE 1
            END ASC,
            liquidaciones.`year` DESC,
            liquidaciones.mes DESC,
            CASE liquidaciones.estado
                WHEN 'pendiente' THEN 1
                WHEN 'cancelada' THEN 2
                WHEN 'pagada' THEN 3
                ELSE 4
            END ASC,
            restaurantes.nombre_restaurante ASC
        LIMIT :limite OFFSET :offset
    ");

    foreach ($params as $key => $value) {
        $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $stmt->bindValue(':' . $key, $value, $paramType);
    }
    $stmt->bindValue(':limite', (int) $porPagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getUsuariosAdmin($conn, $estadoFiltro = 'todos', $pagina = 1, $porPagina = 20, $busqueda = '', $rolFiltro = 'todos')
{
    $filtrosPermitidos = ['todos', 'activos', 'inactivos'];
    if (!in_array($estadoFiltro, $filtrosPermitidos, true)) {
        $estadoFiltro = 'todos';
    }
    $rolesPermitidos = ['todos', 'cliente', 'restaurante', 'repartidor', 'admin'];
    if (!in_array($rolFiltro, $rolesPermitidos, true)) {
        $rolFiltro = 'todos';
    }

    $where = [];
    $params = [];
    $offset = max(0, ((int) $pagina - 1) * (int) $porPagina);

    if ($estadoFiltro === 'activos') {
        $where[] = "usuarios.usuario_activo = 1";
    } elseif ($estadoFiltro === 'inactivos') {
        $where[] = "usuarios.usuario_activo = 0";
    }

    $busqueda = trim((string) $busqueda);
    if ($busqueda !== '') {
        $where[] = "usuarios.nombre_completo LIKE :busqueda";
        $params['busqueda'] = '%' . $busqueda . '%';
    }
    if ($rolFiltro !== 'todos') {
        $where[] = "usuarios.rol = :rol_filtro";
        $params['rol_filtro'] = $rolFiltro;
    }

    $whereClause = '';
    if (!empty($where)) {
        $whereClause = 'WHERE ' . implode(' AND ', $where);
    }

    $stmt = $conn->prepare("
        SELECT
            usuarios.id,
            usuarios.email,
            usuarios.nombre_completo,
            usuarios.rol,
            usuarios.usuario_activo
        FROM usuarios
        $whereClause
        ORDER BY usuarios.rol ASC, usuarios.nombre_completo ASC
        LIMIT :limite OFFSET :offset
    ");

    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limite', (int) $porPagina, PDO::PARAM_INT);
    $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtiene la ficha minima del usuario para suplantacion admin segura.
 */
function getUsuarioById($conn, $idUsuario)
{
    $stmt = $conn->prepare("
        SELECT id, nombre_completo, email, rol, usuario_activo
        FROM usuarios
        WHERE id = :id_usuario
        LIMIT 1
    ");
    $stmt->execute(['id_usuario' => (int) $idUsuario]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function toggleUsuarioActivo($conn, $idUsuario, $idAdminLogueado)
{
    if ((int) $idUsuario === (int) $idAdminLogueado) {
        return false;
    }

    $stmt = $conn->prepare("
        UPDATE usuarios
        SET usuario_activo = CASE WHEN usuario_activo = 1 THEN 0 ELSE 1 END
        WHERE id = :id_usuario
    ");

    return $stmt->execute(['id_usuario' => $idUsuario]);
}

function updateUsuarioRol($conn, $idUsuario, $nuevoRol, $idAdminLogueado)
{
    if ((int) $idUsuario === (int) $idAdminLogueado) {
        return false;
    }

    $rolesPermitidos = ['cliente', 'restaurante', 'repartidor', 'admin'];
    if (!in_array($nuevoRol, $rolesPermitidos, true)) {
        return false;
    }

    try {
        $conn->beginTransaction();

        $stmtRolActual = $conn->prepare("
            SELECT rol
            FROM usuarios
            WHERE id = :id_usuario
            LIMIT 1
        ");
        $stmtRolActual->execute(['id_usuario' => $idUsuario]);
        $usuarioActual = $stmtRolActual->fetch(PDO::FETCH_ASSOC);
        $rolActual = (string) ($usuarioActual['rol'] ?? '');

        $stmt = $conn->prepare("
            UPDATE usuarios
            SET rol = :rol
            WHERE id = :id_usuario
        ");

        $okUpdateRol = $stmt->execute([
            'rol' => $nuevoRol,
            'id_usuario' => $idUsuario
        ]);

        if (!$okUpdateRol) {
            $conn->rollBack();
            return false;
        }

        // Si el nuevo rol es restaurante, garantizamos su fila en `restaurantes`.
        if ($nuevoRol === 'restaurante') {
            $stmtExiste = $conn->prepare("
                SELECT id
                FROM restaurantes
                WHERE usuario_id = :usuario_id
                LIMIT 1
            ");
            $stmtExiste->execute(['usuario_id' => $idUsuario]);
            $restauranteExistente = $stmtExiste->fetch(PDO::FETCH_ASSOC);

            if (!$restauranteExistente) {
                $stmtUsuario = $conn->prepare("
                    SELECT nombre_completo
                    FROM usuarios
                    WHERE id = :id_usuario
                    LIMIT 1
                ");
                $stmtUsuario->execute(['id_usuario' => $idUsuario]);
                $usuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

                $nombreBase = trim((string) ($usuario['nombre_completo'] ?? 'Nuevo Restaurante'));
                if ($nombreBase === '') {
                    $nombreBase = 'Nuevo Restaurante';
                }

                $stmtInsert = $conn->prepare("
                    INSERT INTO restaurantes (usuario_id, nombre_restaurante, direccion, estado)
                    VALUES (:usuario_id, :nombre_restaurante, :direccion, 'cerrado')
                ");
                $okInsert = $stmtInsert->execute([
                    'usuario_id' => $idUsuario,
                    'nombre_restaurante' => 'Restaurante de ' . $nombreBase,
                    'direccion' => 'Dirección pendiente de completar'
                ]);

                if (!$okInsert) {
                    $conn->rollBack();
                    return false;
                }
            }
        }

        // Si deja de ser restaurante, eliminamos su fila del catálogo de restaurantes.
        if ($rolActual === 'restaurante' && $nuevoRol !== 'restaurante') {
            $stmtDelete = $conn->prepare("
                DELETE FROM restaurantes
                WHERE usuario_id = :usuario_id
            ");
            $okDelete = $stmtDelete->execute(['usuario_id' => $idUsuario]);
            if (!$okDelete) {
                $conn->rollBack();
                return false;
            }
        }

        $conn->commit();
        return true;
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('updateUsuarioRol error: ' . $e->getMessage());
        return false;
    }
}

function updateEstadoLiquidacionAdmin($conn, $idLiquidacion, $nuevoEstado)
{
    $estadosPermitidos = ['pendiente', 'pagada', 'cancelada'];
    if (!in_array($nuevoEstado, $estadosPermitidos, true)) {
        return false;
    }

    $stmt = $conn->prepare("
        UPDATE liquidaciones
        SET estado = :estado,
            fecha_pago = CASE WHEN :estado = 'pagada' THEN NOW() ELSE NULL END
        WHERE id = :id_liquidacion
    ");

    return $stmt->execute([
        'estado' => $nuevoEstado,
        'id_liquidacion' => $idLiquidacion
    ]);
}

/**
 * Actualiza estado manual de un pedido en conflicto.
 * Estados permitidos: en_revision_admin y cancelado.
 */
function updateEstadoPedidoConflictoAdmin($conn, $idPedido, $nuevoEstado)
{
    $estadosPermitidos = ['en_revision_admin', 'cancelado', 'pendiente'];
    if (!in_array($nuevoEstado, $estadosPermitidos, true)) {
        return false;
    }

    $stmt = $conn->prepare("
        UPDATE pedidos
        SET estado = :estado
        WHERE id = :id_pedido
    ");

    $ok = $stmt->execute([
        'estado' => $nuevoEstado,
        'id_pedido' => $idPedido
    ]);
    if (!$ok) {
        return false;
    }

    // Sincronización con incidencias: si entra en revisión abrimos incidencia;
    // si sale del flujo de conflicto, la marcamos como resuelta.
    if (adminTableExists($conn, 'admin_incidencias_pedido')) {
        if ($nuevoEstado === 'en_revision_admin') {
            updateIncidenciaPedidoAdmin($conn, (int) $idPedido, 'abierta', 'Estado movido a revisión admin');
        } elseif (in_array($nuevoEstado, ['cancelado', 'pendiente'], true)) {
            updateIncidenciaPedidoAdmin($conn, (int) $idPedido, 'resuelta', 'Incidencia cerrada por cambio de estado');
        }
    }

    return true;
}

/**
 * Asigna un repartidor a un pedido y ajusta estado operativo.
 * - Si se selecciona repartidor, el pedido pasa a "asignado_repartidor"
 *   salvo que ya este en un estado final/no asignable.
 */
function asignarRepartidorPedidoAdmin($conn, $idPedido, $idRepartidor): array
{
    $stmtPedido = $conn->prepare("
        SELECT id, estado
        FROM pedidos
        WHERE id = :id_pedido
        LIMIT 1
    ");
    $stmtPedido->execute(['id_pedido' => (int) $idPedido]);
    $pedido = $stmtPedido->fetch(PDO::FETCH_ASSOC);
    if (!$pedido) {
        return ['ok' => false, 'message' => 'Pedido no encontrado'];
    }

    $estadoActual = (string) ($pedido['estado'] ?? '');
    $estadosFinales = ['cancelado', 'entregado'];
    if ((int) $idRepartidor <= 0) {
        // Si se elimina la asignacion, el pedido vuelve a estado de espera de reparto.
        if (in_array($estadoActual, $estadosFinales, true)) {
            $nuevoEstado = $estadoActual;
        } elseif (in_array($estadoActual, ['asignado_repartidor', 'en_camino'], true)) {
            $nuevoEstado = 'preparado_restaurante';
        } else {
            $nuevoEstado = $estadoActual;
        }

        $stmtUnassign = $conn->prepare("
            UPDATE pedidos
            SET id_repartidor = NULL, estado = :estado
            WHERE id = :id_pedido
        ");
        $ok = $stmtUnassign->execute([
            'estado' => $nuevoEstado,
            'id_pedido' => (int) $idPedido
        ]);

        if (!$ok) {
            return ['ok' => false, 'message' => 'No se pudo quitar la asignación'];
        }

        return [
            'ok' => true,
            'estado' => $nuevoEstado,
            'repartidor_nombre' => ''
        ];
    }

    $stmtRepartidor = $conn->prepare("
        SELECT id, nombre_completo
        FROM usuarios
        WHERE id = :id_repartidor AND rol = 'repartidor' AND usuario_activo = 1
        LIMIT 1
    ");
    $stmtRepartidor->execute(['id_repartidor' => (int) $idRepartidor]);
    $repartidor = $stmtRepartidor->fetch(PDO::FETCH_ASSOC);
    if (!$repartidor) {
        return ['ok' => false, 'message' => 'Repartidor no válido'];
    }

    $nuevoEstado = in_array($estadoActual, $estadosFinales, true) ? $estadoActual : 'asignado_repartidor';

    $stmtUpdate = $conn->prepare("
        UPDATE pedidos
        SET id_repartidor = :id_repartidor, estado = :estado
        WHERE id = :id_pedido
    ");
    $ok = $stmtUpdate->execute([
        'id_repartidor' => (int) $idRepartidor,
        'estado' => $nuevoEstado,
        'id_pedido' => (int) $idPedido
    ]);

    if (!$ok) {
        return ['ok' => false, 'message' => 'No se pudo asignar repartidor'];
    }

    return [
        'ok' => true,
        'estado' => $nuevoEstado,
        'repartidor_nombre' => (string) $repartidor['nombre_completo']
    ];
}

/**
 * Permite al admin cambiar manualmente el estado de un pedido
 * desde el bloque "Control de pedidos".
 *
 * Nota:
 * - Es una acción excepcional de soporte operativo, por eso se valida
 *   estrictamente contra la lista de estados soportados en BD.
 */
function updateEstadoPedidoResumenAdmin($conn, int $idPedido, string $nuevoEstado): array
{
    $estadosPermitidos = [
        'pendiente',
        'en_revision_admin',
        'aceptado_restaurante',
        'rechazado_restaurante',
        'preparado_restaurante',
        'asignado_repartidor',
        'en_camino',
        'entregado',
        'cancelado'
    ];

    if ($idPedido <= 0) {
        return ['ok' => false, 'message' => 'Pedido inválido'];
    }
    if (!in_array($nuevoEstado, $estadosPermitidos, true)) {
        return ['ok' => false, 'message' => 'Estado de pedido no válido'];
    }

    $stmtPedido = $conn->prepare("
        SELECT id
        FROM pedidos
        WHERE id = :id_pedido
        LIMIT 1
    ");
    $stmtPedido->execute(['id_pedido' => $idPedido]);
    if (!$stmtPedido->fetch(PDO::FETCH_ASSOC)) {
        return ['ok' => false, 'message' => 'Pedido no encontrado'];
    }

    $stmtUpdate = $conn->prepare("
        UPDATE pedidos
        SET estado = :estado
        WHERE id = :id_pedido
    ");
    $ok = $stmtUpdate->execute([
        'estado' => $nuevoEstado,
        'id_pedido' => $idPedido
    ]);

    if (!$ok) {
        return ['ok' => false, 'message' => 'No se pudo actualizar el estado del pedido'];
    }

    // Sincronización automática con incidencias al cambiar estado manualmente
    // desde la tabla de Control de pedidos.
    if (adminTableExists($conn, 'admin_incidencias_pedido')) {
        if ($nuevoEstado === 'en_revision_admin') {
            updateIncidenciaPedidoAdmin($conn, $idPedido, 'abierta', 'Cambio manual a revisión admin');
        } elseif (in_array($nuevoEstado, ['pendiente', 'entregado', 'cancelado'], true)) {
            updateIncidenciaPedidoAdmin($conn, $idPedido, 'resuelta', 'Incidencia cerrada por salida de flujo de conflicto');
        }
    }

    return ['ok' => true, 'estado' => $nuevoEstado];
}

/**
 * Inserta/actualiza la incidencia administrativa asociada al pedido.
 * Si la tabla de incidencias no existe, no realiza cambios.
 */
function updateIncidenciaPedidoAdmin($conn, $idPedido, $estadoIncidencia, $notaAdmin): bool
{
    // Si falta la tabla, esta accion debe bloquearse hasta ejecutar migraciones.
    if (!adminTableExists($conn, 'admin_incidencias_pedido')) {
        return false;
    }

    $estadosPermitidos = ['abierta', 'en_proceso', 'resuelta'];
    if (!in_array($estadoIncidencia, $estadosPermitidos, true)) {
        return false;
    }

    $stmt = $conn->prepare("
        INSERT INTO admin_incidencias_pedido (id_pedido, estado_incidencia, nota_admin)
        VALUES (:id_pedido, :estado_incidencia, :nota_admin)
        ON DUPLICATE KEY UPDATE
            estado_incidencia = VALUES(estado_incidencia),
            nota_admin = VALUES(nota_admin)
    ");

    $ok = $stmt->execute([
        'id_pedido' => (int) $idPedido,
        'estado_incidencia' => $estadoIncidencia,
        'nota_admin' => $notaAdmin !== '' ? $notaAdmin : null,
    ]);
    if (!$ok) {
        return false;
    }

    // Si la incidencia está activa, el pedido debe permanecer en revisión admin.
    // Si la incidencia se resuelve, NO cambiamos el estado del pedido:
    // se mantiene como esté (p.ej. en_revision_admin) para diferenciarlo por color en UI.
    if (in_array($estadoIncidencia, ['abierta', 'en_proceso'], true)) {
        $stmtEstado = $conn->prepare("
            UPDATE pedidos
            SET estado = 'en_revision_admin'
            WHERE id = :id_pedido
              AND estado <> 'cancelado'
              AND estado <> 'entregado'
        ");
        $stmtEstado->execute(['id_pedido' => (int) $idPedido]);
    }

    return true;
}

function registrarActividadAdmin($conn, $idAdmin, $accion, $detalle = null)
{
    // Registro no bloqueante: si la tabla no existe, no rompemos el flujo principal.
    if (!adminTableExists($conn, 'admin_actividad')) {
        return false;
    }
    $stmt = $conn->prepare("
        INSERT INTO admin_actividad (id_admin, accion, detalle)
        VALUES (:id_admin, :accion, :detalle)
    ");

    return $stmt->execute([
        'id_admin' => $idAdmin,
        'accion' => $accion,
        'detalle' => $detalle
    ]);
}


function countLiquidacionesAdmin($conn, $busqueda = '', $periodo = '', $estado = 'todos')
{
    $busqueda = trim((string) $busqueda);
    $periodo = trim((string) $periodo);
    $estado = trim((string) $estado);
    $where = [];
    $params = [];

    if ($busqueda !== '') {
        $where[] = "restaurantes.nombre_restaurante LIKE :busqueda";
        $params['busqueda'] = '%' . $busqueda . '%';
    }

    if ($periodo !== '' && preg_match('/^\d{4}-\d{2}$/', $periodo)) {
        [$year, $mes] = explode('-', $periodo);
        $where[] = "liquidaciones.`year` = :filtro_year AND liquidaciones.mes = :filtro_mes";
        $params['filtro_year'] = (int) $year;
        $params['filtro_mes'] = (int) $mes;
    }

    $estadosPermitidos = ['todos', 'pendiente', 'cancelada', 'pagada'];
    if (!in_array($estado, $estadosPermitidos, true)) {
        $estado = 'todos';
    }
    if ($estado !== 'todos') {
        $where[] = "liquidaciones.estado = :filtro_estado";
        $params['filtro_estado'] = $estado;
    }

    $whereClause = '';
    if (!empty($where)) {
        $whereClause = 'WHERE ' . implode(' AND ', $where);
    }

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM liquidaciones
        JOIN restaurantes ON liquidaciones.id_restaurante = restaurantes.id
        $whereClause
    ");

    foreach ($params as $key => $value) {
        $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $stmt->bindValue(':' . $key, $value, $paramType);
    }

    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int) ($row['total'] ?? 0);
}

function countUsuariosAdmin($conn, $estadoFiltro = 'todos', $busqueda = '', $rolFiltro = 'todos')
{
    $filtrosPermitidos = ['todos', 'activos', 'inactivos'];
    if (!in_array($estadoFiltro, $filtrosPermitidos, true)) {
        $estadoFiltro = 'todos';
    }
    $rolesPermitidos = ['todos', 'cliente', 'restaurante', 'repartidor', 'admin'];
    if (!in_array($rolFiltro, $rolesPermitidos, true)) {
        $rolFiltro = 'todos';
    }

    $where = [];
    $params = [];

    if ($estadoFiltro === 'activos') {
        $where[] = "usuarios.usuario_activo = 1";
    } elseif ($estadoFiltro === 'inactivos') {
        $where[] = "usuarios.usuario_activo = 0";
    }

    $busqueda = trim((string) $busqueda);
    if ($busqueda !== '') {
        $where[] = "usuarios.nombre_completo LIKE :busqueda";
        $params['busqueda'] = '%' . $busqueda . '%';
    }
    if ($rolFiltro !== 'todos') {
        $where[] = "usuarios.rol = :rol_filtro";
        $params['rol_filtro'] = $rolFiltro;
    }

    $whereClause = '';
    if (!empty($where)) {
        $whereClause = 'WHERE ' . implode(' AND ', $where);
    }

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM usuarios
        $whereClause
    ");

    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
    }

    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int) ($row['total'] ?? 0);
}

?>