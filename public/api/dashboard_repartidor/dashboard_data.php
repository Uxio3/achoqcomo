<?php
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('repartidor');

require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/data_repartidor.php';

header('Content-Type: application/json; charset=utf-8');

$id_repartidor = $_SESSION['user_id'];

// Obtener datos
$pedidosDisponibles = getPedidosDisponibles($conn);
$pedidosActivos = getPedidosActivosRepartidor($conn, $id_repartidor);
$pedidoActual = $pedidosActivos[0] ?? null;
$pedidosEntregadosHoy = getPedidosEntregadosHoy($conn, $id_repartidor);
$gananciasHoy = getGananciasHoy($conn, $id_repartidor);
$pedidosEntregadosListado = getListadoPedidosEntregadosHoy($conn, $id_repartidor);

// Respuesta estructurada
$response = [
    'gananciasHoy' => number_format((float)$gananciasHoy, 2, ',', '.'),
    'pedidosEntregadosHoy' => (int)$pedidosEntregadosHoy,
    'pedidosDisponibles' => $pedidosDisponibles,
    'pedidosActivos' => $pedidosActivos,
    'pedidoActual' => $pedidoActual, // compatibilidad hacia atrás
    'historialHoy' => $pedidosEntregadosListado
];

echo json_encode($response);