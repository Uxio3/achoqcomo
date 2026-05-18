<?php
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('repartidor');

require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/data_repartidor.php';

header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['pedido_id'])) {
    echo json_encode(['error' => 'Falta pedido_id']);
    exit;
}

$id_repartidor = $_SESSION['user_id'];
$pedido_id = (int)$data['pedido_id'];

$result = aceptarPedido($conn, $pedido_id, $id_repartidor);

echo json_encode($result);