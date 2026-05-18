<?php

    //Obtener los pedidos del cliente
    function getPedidosCliente($conn, $id_cliente) {
        $stmt = $conn->prepare("
            SELECT p.id, p.estado, p.estado AS estado_raw, p.total, p.hora_estimada_recogida, r.nombre_restaurante AS restaurante
            FROM pedidos p
            JOIN restaurantes r ON p.id_restaurante = r.id
            WHERE p.id_cliente = :id_cliente 
            ORDER BY p.fecha_creacion DESC
        ");
        $stmt->execute(['id_cliente' => $id_cliente]);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($result as &$item) {
            $item['estado'] = mapEstadoPedido($item['estado']);
        }
        return $result;
    }

    // Obtener la hora estimada de llegada del pedido activo más reciente
    function getHoraEstimadaLlegada($conn, $id_cliente) { 
        $stmt = $conn->prepare("
            SELECT p.hora_estimada_recogida
            FROM pedidos p
            WHERE p.id_cliente = :id_cliente 
            AND p.estado IN ('pendiente', 'aceptado_restaurante', 'preparado_restaurante', 'asignado_repartidor', 'aceptado_repartidor', 'en_camino')
            ORDER BY p.fecha_creacion DESC
            LIMIT 1
        ");
        $stmt->execute(['id_cliente' => $id_cliente]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultado ? $resultado['hora_estimada_recogida'] : null;
    }

    // Obtener el historial de pedidos (últimos 5)
    function getHistorialPedidos($conn, $id_cliente) { 
        $stmt = $conn->prepare("
            SELECT p.id, p.id_restaurante, p.estado, p.total, p.hora_estimada_recogida, r.nombre_restaurante AS restaurante
            FROM pedidos p
            JOIN restaurantes r ON p.id_restaurante = r.id
            WHERE p.id_cliente = :id_cliente 
            AND p.estado = 'entregado'
            ORDER BY p.fecha_creacion DESC
            LIMIT 5
        ");
        $stmt->execute(['id_cliente' => $id_cliente]);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($result as &$item) {
            $item['estado'] = mapEstadoPedido($item['estado']);
            $item['total'] += 2.99;
        }
        return $result;
    }

    // Obtener el pedido activo más reciente con su detalle de líneas
    function getPedidoActualDetalle($conn, $id_cliente) {
        $stmtPedido = $conn->prepare("
            SELECT p.id, p.estado, p.total, p.fecha_creacion, r.nombre_restaurante AS restaurante
            FROM pedidos p
            JOIN restaurantes r ON p.id_restaurante = r.id
            WHERE p.id_cliente = :id_cliente
            AND p.estado IN ('pendiente', 'aceptado_restaurante', 'preparado_restaurante', 'asignado_repartidor', 'en_camino')
            ORDER BY p.fecha_creacion DESC
            LIMIT 1
        ");
        $stmtPedido->execute(['id_cliente' => $id_cliente]);
        $pedido = $stmtPedido->fetch(PDO::FETCH_ASSOC);

        if (!$pedido) {
            return null;
        }

        $stmtLineas = $conn->prepare("
            SELECT dp.id_producto, p.nombre AS producto, dp.cantidad, dp.precio_unitario
            FROM detalles_pedido dp
            JOIN productos p ON p.id = dp.id_producto
            WHERE dp.id_pedido = :id_pedido
            ORDER BY dp.id ASC
        ");
        $stmtLineas->execute(['id_pedido' => $pedido['id']]);
        $lineas = $stmtLineas->fetchAll(PDO::FETCH_ASSOC);

        $pedido['estado_raw'] = $pedido['estado'];
        $pedido['estado_label'] = mapEstadoPedido($pedido['estado']);
        $pedido['puede_cancelar'] = $pedido['estado_raw'] === 'pendiente';
        $lineas[] = [
            'id_producto' => null,
            'producto' => 'Coste de envío',
            'cantidad' => 1,
            'precio_unitario' => 2.99
        ];
        $pedido['lineas'] = $lineas;

        return $pedido;
    }

    // Obtener un pedido entregado del cliente para repetirlo
    function getPedidoEntregadoCliente($conn, $id_cliente, $id_pedido) {
        $stmt = $conn->prepare("
            SELECT p.id, p.id_restaurante
            FROM pedidos p
            WHERE p.id = :pedido_id
              AND p.id_cliente = :id_cliente
              AND p.estado = 'entregado'
            LIMIT 1
        ");
        $stmt->execute([
            'pedido_id' => $id_pedido,
            'id_cliente' => $id_cliente,
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    // Obtener líneas mínimas de un pedido para repetirlo
    function getLineasPedidoParaRepetir($conn, $id_pedido) {
        $stmt = $conn->prepare("
            SELECT dp.id_producto, dp.cantidad, dp.precio_unitario
            FROM detalles_pedido dp
            WHERE dp.id_pedido = :pedido_id
            ORDER BY dp.id ASC
        ");
        $stmt->execute(['pedido_id' => $id_pedido]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Función para mapear estados internos a estados mostrados al cliente
    function mapEstadoPedido($estado) {
        switch ($estado) {
            case 'rechazado_restaurante':
                return 'cancelado';
            case 'preparado_restaurante':
                return 'aceptado_restaurante';
            case 'asignado_repartidor':
                return 'en_camino';
            default:
                return $estado;
        }
    }

    // Obtener datos del usuario para el formulario de cuenta
    function getDatosUsuario($conn, $id_usuario) {
        $stmt = $conn->prepare("SELECT nombre_completo, email, tlf, direccion FROM usuarios WHERE id = :id");
        $stmt->execute(['id' => $id_usuario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

?>