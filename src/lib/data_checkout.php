<?php
// src/lib/data_checkout.php

/**
 * Obtener usuario completo por ID para checkout.
 */
function ObtenerUsuario(PDO $conn, int $idUsuario): ?array
{
    $stmt = $conn->prepare(
        "SELECT id, email, nombre_completo, tlf, direccion, rol, usuario_activo
         FROM usuarios
         WHERE id = :id_usuario
         LIMIT 1"
    );
    $stmt->execute(['id_usuario' => $idUsuario]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    return $usuario ?: null;
}

/**
 * Obtener pedido pendiente más reciente del usuario para checkout.
 */
function ObtenerPedidoPendiente(PDO $conn, int $idCliente): ?array
{
    $stmt = $conn->prepare(
        "SELECT p.id, p.id_restaurante, p.total, p.direccion_entrega, r.nombre_restaurante
         FROM pedidos p
         JOIN restaurantes r ON p.id_restaurante = r.id
         WHERE p.id_cliente = :id_cliente AND p.estado = 'pendiente'
         ORDER BY p.fecha_creacion DESC
         LIMIT 1"
    );
    $stmt->execute(['id_cliente' => $idCliente]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

/**
 * Obtener detalles del pedido.
 */
function ObtenerDetallesPedido(PDO $conn, int $idPedido): array
{
    $stmt = $conn->prepare(
        "SELECT dp.cantidad, dp.precio_unitario, pr.nombre
         FROM detalles_pedido dp
         JOIN productos pr ON dp.id_producto = pr.id
         WHERE dp.id_pedido = :id_pedido
         ORDER BY dp.id ASC"
    );
    $stmt->execute(['id_pedido' => $idPedido]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Crear un registro de pago para un pedido.
 */
function CrearPago(PDO $conn, int $id_pedido, int $id_cliente, int $id_restaurante, float $pago, string $metodo_pago): array
{
    $stmt = $conn->prepare(
        "INSERT INTO pagos (id_pedido, id_cliente, id_restaurante, pago, metodo_pago, estado_pago)
         VALUES (:id_pedido, :id_cliente, :id_restaurante, :pago, :metodo_pago, 'pendiente')"
    );
    $stmt->execute([
        'id_pedido' => $id_pedido,
        'id_cliente' => $id_cliente,
        'id_restaurante' => $id_restaurante,
        'pago' => $pago,
        'metodo_pago' => $metodo_pago,
    ]);

    $idPago = (int)$conn->lastInsertId();

    return [
        'id_pago' => $idPago,
        'id_pedido' => $id_pedido,
        'id_cliente' => $id_cliente,
        'id_restaurante' => $id_restaurante,
        'pago' => round($pago, 2),
        'metodo_pago' => $metodo_pago,
        'estado_pago' => 'pendiente',
    ];
}