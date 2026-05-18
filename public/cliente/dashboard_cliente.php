<?php
// public/cliente/dashboard_cliente.php

// Seguridad: Verificar rol
require_once __DIR__ . '/../../src/lib/auth.php';
checkRole('cliente');

// Cargar dependencias
require_once __DIR__ . '/../../src/config/conexion-db.php';
require_once __DIR__ . '/../../src/lib/data_clientes.php';

// Obtener el ID del cliente
$usuario_id = $_SESSION['user_id'];

// Cargar datos para las tarjetas
$pedidosCliente = getPedidosCliente($conn, $usuario_id);
$horaEstimadaDeLlegada = getHoraEstimadaLlegada($conn, $usuario_id);
$historialPedidos = getHistorialPedidos($conn, $usuario_id);
$pedidoActualDetalle = getPedidoActualDetalle($conn, $usuario_id);
$datosUsuario = getDatosUsuario($conn, $usuario_id);


// Cargar la vista pasándole las variables
require_once __DIR__ . '/../../src/views/dashboard_cliente_view.php';
?>