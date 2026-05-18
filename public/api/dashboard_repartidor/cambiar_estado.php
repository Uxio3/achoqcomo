<?php
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('repartidor');

require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/data_repartidor.php';

header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['pedido_id'], $data['estado'])) {
    echo json_encode(['error' => 'Datos incompletos']);
    exit;
}

$id_repartidor = $_SESSION['user_id'];
$pedido_id = (int)$data['pedido_id'];
$estado = $data['estado'];

// Validación de estado
$estadosPermitidos = ['en_camino', 'entregado'];

if (!in_array($estado, $estadosPermitidos)) {
    echo json_encode(['error' => 'Estado inválido']);
    exit;
}

// Llamada a la lógica real
$result = cambiarEstadoPedido($conn, $pedido_id, $id_repartidor, $estado);

echo json_encode($result);