<?php
// public/checkout.php

require_once __DIR__ . '/../src/lib/auth.php';
checkRole('cliente');

require_once __DIR__ . '/../src/config/conexion-db.php';
require_once __DIR__ . '/../src/lib/data_checkout.php';

$usuarioId = (int)($_SESSION['user_id'] ?? 0);
if ($usuarioId <= 0) {
    header('Location: /login.php');
    exit;
}

// Obtener datos del usuario
$usuario = ObtenerUsuario($conn, $usuarioId);
if (!$usuario) {
    header('Location: /login.php');
    exit;
}

// Obtener el pedido pendiente más reciente del usuario
$pedido = ObtenerPedidoPendiente($conn, $usuarioId);
if (!$pedido) {
    // Si no hay pedido pendiente, redirigir al carrito
    header('Location: /carrito.php');
    exit;
}

// Obtener detalles del pedido
$detalles = ObtenerDetallesPedido($conn, $pedido['id']);

// Pasar datos a la vista
$datosVista = [
    'usuario' => $usuario,
    'pedido' => $pedido,
    'detalles' => $detalles,
];

require_once __DIR__ . '/../src/views/checkout_view.php';
?>