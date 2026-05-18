<?php

function obtenerComisionLiquidacionRestaurante($conn, $idRestaurante) {
    $stmt = $conn->prepare("
        SELECT comision_porcentaje
        FROM liquidaciones
        WHERE id_restaurante = :id_restaurante
        ORDER BY `year` DESC, mes DESC
        LIMIT 1
    ");
    $stmt->execute(['id_restaurante' => $idRestaurante]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Si no existe histórico, usamos la comisión base de la plataforma.
    return isset($row['comision_porcentaje']) ? (float) $row['comision_porcentaje'] : 12.0;
}

function registrarLiquidacionPedidoEntregado($conn, $idRestaurante, $totalPedido) {
    $mesActual = (int) date('n');
    $yearActual = (int) date('Y');
    $comisionPorcentaje = obtenerComisionLiquidacionRestaurante($conn, $idRestaurante);
    $comisionTotalPedido = round(((float) $totalPedido * $comisionPorcentaje) / 100, 2);

    $stmt = $conn->prepare("
        INSERT INTO liquidaciones (
            id_restaurante,
            mes,
            `year`,
            total_pedidos,
            total_pagado,
            comision_porcentaje,
            comision_total,
            estado,
            fecha_creacion,
            fecha_pago
        ) VALUES (
            :id_restaurante,
            :mes,
            :year,
            1,
            :total_pagado,
            :comision_porcentaje,
            :comision_total,
            'pendiente',
            NOW(),
            NULL
        )
        ON DUPLICATE KEY UPDATE
            total_pedidos = total_pedidos + 1,
            total_pagado = total_pagado + VALUES(total_pagado),
            comision_total = comision_total + VALUES(comision_total),
            estado = 'pendiente',
            fecha_pago = NULL
    ");

    return $stmt->execute([
        'id_restaurante' => (int) $idRestaurante,
        'mes' => $mesActual,
        'year' => $yearActual,
        'total_pagado' => round((float) $totalPedido, 2),
        'comision_porcentaje' => $comisionPorcentaje,
        'comision_total' => $comisionTotalPedido
    ]);
}

// Obtener pedidos disponibles (bolsa de trabajo)
function getPedidosDisponibles($conn) {
    $stmt = $conn->prepare("
        SELECT p.id, r.nombre_restaurante AS restaurante, r.direccion AS direccion_restaurante,
           p.direccion_entrega, p.total
        FROM pedidos p
        JOIN restaurantes r ON p.id_restaurante = r.id
        WHERE p.estado IN ('aceptado_restaurante','preparado_restaurante')
        AND p.id_repartidor IS NULL
        ORDER BY p.fecha_creacion ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Obtener pedido actual del repartidor
function getPedidoActualRepartidor($conn, $id_repartidor) {
    $stmt = $conn->prepare("
        SELECT p.id, p.estado, p.direccion_entrega,
               r.nombre_restaurante AS restaurante, r.direccion AS direccion_restaurante,
               u.nombre_completo AS cliente, p.total
        FROM pedidos p
        JOIN restaurantes r ON p.id_restaurante = r.id
        JOIN usuarios u ON p.id_cliente = u.id
        WHERE p.id_repartidor = :id_repartidor
        AND p.estado IN ('asignado_repartidor', 'en_camino')
        ORDER BY p.fecha_creacion DESC
        LIMIT 1
    ");
    $stmt->execute(['id_repartidor' => $id_repartidor]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Obtener pedidos activos del repartidor (puede tener varios a la vez)
function getPedidosActivosRepartidor($conn, $id_repartidor) {
    $stmt = $conn->prepare("
        SELECT p.id, p.estado, p.direccion_entrega,
               r.nombre_restaurante AS restaurante, r.direccion AS direccion_restaurante,
               u.nombre_completo AS cliente, p.total
        FROM pedidos p
        JOIN restaurantes r ON p.id_restaurante = r.id
        JOIN usuarios u ON p.id_cliente = u.id
        WHERE p.id_repartidor = :id_repartidor
        AND p.estado IN ('asignado_repartidor', 'en_camino')
        ORDER BY 
            CASE p.estado 
                WHEN 'en_camino' THEN 0
                WHEN 'asignado_repartidor' THEN 1
                ELSE 2
            END ASC,
            p.fecha_creacion ASC
    ");
    $stmt->execute(['id_repartidor' => $id_repartidor]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Obtener pedidos entregados hoy
function getPedidosEntregadosHoy($conn, $id_repartidor) {
    $stmt = $conn->prepare("
        SELECT COUNT(*) as total
        FROM pedidos
        WHERE id_repartidor = :id_repartidor
        AND estado = 'entregado'
    ");
    $stmt->execute(['id_repartidor' => $id_repartidor]);

    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

// Calcular ganancias del día
function getGananciasHoy($conn, $id_repartidor) {
    $stmt = $conn->prepare("
        SELECT SUM(total * 0.3) as ganancias
        FROM pedidos
        WHERE id_repartidor = :id_repartidor
        AND estado = 'entregado'
    ");
    $stmt->execute(['id_repartidor' => $id_repartidor]);

    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    return $res['ganancias'] ?? 0;
}

// Obtener historial de pedidos entregados hoy
function getListadoPedidosEntregadosHoy($conn, $id_repartidor) {
    $stmt = $conn->prepare("
        SELECT p.id, r.nombre_restaurante AS restaurante,
               p.direccion_entrega, p.total, p.updated_at
        FROM pedidos p
        JOIN restaurantes r ON p.id_restaurante = r.id
        WHERE p.id_repartidor = :id_repartidor
        AND p.estado = 'entregado'
        AND DATE(p.updated_at) = CURDATE()
        ORDER BY p.updated_at DESC
    ");

    $stmt->execute(['id_repartidor' => $id_repartidor]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function aceptarPedido($conn, $pedido_id, $id_repartidor) {

    $stmt = $conn->prepare("
        UPDATE pedidos
        SET id_repartidor = :id_repartidor,
            estado = 'asignado_repartidor'
        WHERE id = :pedido_id
        AND id_repartidor IS NULL
        AND estado IN ('aceptado_restaurante', 'preparado_restaurante')
    ");

    $stmt->execute([
        'id_repartidor' => $id_repartidor,
        'pedido_id' => $pedido_id
    ]);

    // Si no se ha actualizado ninguna fila → alguien lo cogió antes
    if ($stmt->rowCount() === 0) {
        return [
            'success' => false,
            'error' => 'El pedido ya no está disponible'
        ];
    }

    return ['success' => true];
}

function cambiarEstadoPedido($conn, $pedido_id, $id_repartidor, $estado) {

    // 1. Verificar que el pedido pertenece al repartidor
    $stmtCheck = $conn->prepare("
        SELECT id_repartidor, estado, id_restaurante, total
        FROM pedidos 
        WHERE id = :id
    ");
    
    $stmtCheck->execute(['id' => $pedido_id]);
    $pedido = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if (!$pedido || $pedido['id_repartidor'] != $id_repartidor) {
        return ['success' => false, 'error' => 'No autorizado'];
    }

    // 2. Validar transición de estado (MUY importante)
    $estadoActual = $pedido['estado'];

    $transicionesValidas = [
        'asignado_repartidor' => ['en_camino'],
        'en_camino' => ['entregado']
    ];

    if (!isset($transicionesValidas[$estadoActual]) || 
        !in_array($estado, $transicionesValidas[$estadoActual])) {
        return ['success' => false, 'error' => 'Transición inválida'];
    }

    // 3. Usar transacción para actualizar pedido y pago simultáneamente
    $conn->beginTransaction();
    try {
        // 3a. Construir query para actualizar pedido
        $sql = "
            UPDATE pedidos
            SET estado = :estado
        ";

        if ($estado === 'entregado') {
            $sql .= ", updated_at = NOW()";
        }

        $sql .= "
            WHERE id = :pedido_id
            AND id_repartidor = :id_repartidor
        ";

        $stmt = $conn->prepare($sql);
        $ok = $stmt->execute([
            'estado' => $estado,
            'pedido_id' => $pedido_id,
            'id_repartidor' => $id_repartidor
        ]);

        if (!$ok) {
            $conn->rollBack();
            return ['success' => false, 'error' => 'Error al actualizar pedido'];
        }

        // 3b. Si el pedido se marca como entregado, marcar el pago como completado
        if ($estado === 'entregado') {
            $stmtPago = $conn->prepare("
                UPDATE pagos
                SET estado_pago = 'completado'
                WHERE id_pedido = :pedido_id
            ");
            
            $ok2 = $stmtPago->execute(['pedido_id' => $pedido_id]);
            
            if (!$ok2) {
                $conn->rollBack();
                return ['success' => false, 'error' => 'Error al actualizar pago'];
            }

            // 3c. Reflejar inmediatamente la liquidación del pedido en admin/restaurante.
            $ok3 = registrarLiquidacionPedidoEntregado(
                $conn,
                (int) $pedido['id_restaurante'],
                (float) $pedido['total']
            );
            if (!$ok3) {
                $conn->rollBack();
                return ['success' => false, 'error' => 'Error al actualizar liquidación'];
            }
        }

        $conn->commit();
        return ['success' => true];

    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        return ['success' => false, 'error' => 'Error en la transacción: ' . $e->getMessage()];
    }
}