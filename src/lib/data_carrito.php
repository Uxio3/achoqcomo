<?php

/**
 * Obtiene un producto por id para validacion de carrito.
 */
function dataCarritoObtenerProductoPorId(PDO $conn, int $idProducto): ?array
{
    static $stmt = null;

    if ($stmt === null) {
        $stmt = $conn->prepare(
            "SELECT p.id, p.id_restaurante, p.nombre, p.precio, p.disponible
             FROM productos p
             WHERE p.id = :id_producto
             LIMIT 1"
        );
    }

    $stmt->execute([
        'id_producto' => $idProducto,
    ]);

    $producto = $stmt->fetch(PDO::FETCH_ASSOC);
    return $producto ?: null;
}

/**
 * Valida los items del carrito contra la base de datos.
 */
function dataCarritoValidarItems(PDO $conn, array $items, ?int $idRestaurante = null): array
{
    $itemsSaneados = [];
    $itemsEliminados = [];
    $subtotal = 0.0;

    foreach ($items as $index => $item) {
        if (!is_array($item)) {
            $itemsEliminados[] = [
                'index' => $index,
                'reason' => 'item_no_valido',
            ];
            continue;
        }

        $idProducto = isset($item['id']) ? (int)$item['id'] : 0;
        $precioRecibido = isset($item['precio']) ? (float)$item['precio'] : -1;
        $cantidad = isset($item['cantidad']) ? (int)$item['cantidad'] : 0;

        if ($idProducto <= 0 || $cantidad <= 0) {
            $itemsEliminados[] = [
                'index' => $index,
                'id' => $idProducto,
                'reason' => 'campos_invalidos',
            ];
            continue;
        }

        $producto = dataCarritoObtenerProductoPorId($conn, $idProducto);
        if (!$producto) {
            $itemsEliminados[] = [
                'index' => $index,
                'id' => $idProducto,
                'reason' => 'producto_no_encontrado',
            ];
            continue;
        }

        if ($idRestaurante !== null && (int)$producto['id_restaurante'] !== $idRestaurante) {
            $itemsEliminados[] = [
                'index' => $index,
                'id' => $idProducto,
                'reason' => 'producto_otro_restaurante',
            ];
            continue;
        }

        if ((int)$producto['disponible'] !== 1) {
            $itemsEliminados[] = [
                'index' => $index,
                'id' => $idProducto,
                'reason' => 'producto_no_disponible',
            ];
            continue;
        }

        $precioReal = (float)$producto['precio'];
        if (abs($precioReal - $precioRecibido) > 0.001) {
            $itemsEliminados[] = [
                'index' => $index,
                'id' => $idProducto,
                'reason' => 'precio_alterado',
            ];
            continue;
        }

        $subtotal += ($precioReal * $cantidad);
        $itemsSaneados[] = [
            'id' => $idProducto,
            'nombre' => $producto['nombre'],
            'precio' => $precioReal,
            'cantidad' => $cantidad,
        ];
    }

    return [
        'items_saneados' => $itemsSaneados,
        'items_eliminados' => $itemsEliminados,
        'subtotal' => round($subtotal, 2),
    ];
}

/**
 * Obtiene la direccion de entrega del cliente.
 */
function dataCarritoObtenerDireccionEntrega(PDO $conn, int $id_cliente): string
{
    $stmt = $conn->prepare("SELECT direccion FROM usuarios WHERE id = :id_cliente");
    $stmt->execute(['id_cliente' => $id_cliente]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return isset($fila['direccion']) ? (string)$fila['direccion'] : '';
}

/**
 * Crea un pedido y sus lineas de detalle.
 */
function dataCarritoCrearPedido(PDO $conn, int $id_cliente, int $id_restaurante, float $total, array $items): array
{
    $direccion = dataCarritoObtenerDireccionEntrega($conn, $id_cliente);

    $conn->beginTransaction();
    try {
        $stmtPedido = $conn->prepare(
            "INSERT INTO pedidos (id_cliente, id_restaurante, total, direccion_entrega)
             VALUES (:id_cliente, :id_restaurante, :total, :direccion_entrega)"
        );
        $stmtPedido->execute([
            'id_cliente' => $id_cliente,
            'id_restaurante' => $id_restaurante,
            'total' => $total,
            'direccion_entrega' => $direccion,
        ]);

        $idPedido = (int)$conn->lastInsertId();

        $stmtDetalle = $conn->prepare(
            "INSERT INTO detalles_pedido (id_pedido, id_producto, cantidad, precio_unitario)
             VALUES (:id_pedido, :id_producto, :cantidad, :precio_unitario)"
        );

        foreach ($items as $item) {
            $stmtDetalle->execute([
                'id_pedido' => $idPedido,
                'id_producto' => (int)$item['id'],
                'cantidad' => (int)$item['cantidad'],
                'precio_unitario' => (float)$item['precio'],
            ]);
        }

        $conn->commit();

        return [
            'id_pedido' => $idPedido,
            'id_cliente' => $id_cliente,
            'id_restaurante' => $id_restaurante,
            'total' => round($total, 2),
            'direccion_entrega' => $direccion,
        ];
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $e;
    }
}
