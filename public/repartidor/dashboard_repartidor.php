<?php
// public/cliente/dashboard_cliente.php

// Seguridad: Verificar rol
require_once __DIR__ . '/../../src/lib/auth.php';
checkRole('repartidor');

// Cargar dependencias
require_once __DIR__ . '/../../src/config/conexion-db.php';
require_once __DIR__ . '/../../src/lib/data_repartidor.php';

// Obtener el ID del repartidor
$usuario_id = $_SESSION['user_id'];

// Cargar datos para las tarjetas
$pedidosRepartidor = getPedidosDisponibles($conn);
$horaEstimadaDeLlegada = getPedidoActualRepartidor($conn, $usuario_id);
$historialPedidos = getPedidosEntregadosHoy($conn, $usuario_id);
$gananciasHoy = getGananciasHoy($conn, $usuario_id);
//$datosUsuario = getDatosUsuario($conn, $usuario_id);


// Cargar la vista pasándole las variables
require_once __DIR__ . '/../../src/views/dashboard_repartidor_view.php';
?>