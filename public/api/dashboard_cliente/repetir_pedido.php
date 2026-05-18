<?php

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('cliente');
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/data_carrito.php';
require_once __DIR__ . '/../../../src/lib/data_clientes.php';

header('Content-Type: application/json; charset=utf-8');

const COSTE_ENVIO = 2.99;

function responderError(int $codigoHttp, string $mensaje): void
{
    http_response_code($codigoHttp);
    echo json_encode([
        'ok' => false,
        'message' => $mensaje,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$usuarioId = (int)($_SESSION['user_id'] ?? 0);
if ($usuarioId <= 0) {
    responderError(401, 'Sesion no valida.');
}

$cuerpo = json_decode(file_get_contents('php://input'), true);
if (!is_array($cuerpo)) {
    responderError(400, 'Cuerpo de peticion no valido.');
}

$pedidoId = isset($cuerpo['pedido_id']) ? (int)$cuerpo['pedido_id'] : 0;
if ($pedidoId <= 0) {
    responderError(400, 'El pedido recibido no es valido.');
}

$pedidoOriginal = getPedidoEntregadoCliente($conn, $usuarioId, $pedidoId);

if (!$pedidoOriginal) {
    responderError(404, 'No se encontro el pedido para repetir.');
}

$idRestaurante = (int)$pedidoOriginal['id_restaurante'];

$lineas = getLineasPedidoParaRepetir($conn, $pedidoId);

if (!$lineas) {
    responderError(400, 'El pedido original no tiene productos para repetir.');
}

$items = [];
foreach ($lineas as $linea) {
    $items[] = [
        'id' => (int)$linea['id_producto'],
        'cantidad' => (int)$linea['cantidad'],
        'precio' => (float)$linea['precio_unitario'],
    ];
}

$resultadoValidacion = dataCarritoValidarItems($conn, $items, $idRestaurante);
$itemsSaneados = $resultadoValidacion['items_saneados'];
$itemsEliminados = $resultadoValidacion['items_eliminados'];
$subtotal = (float)$resultadoValidacion['subtotal'];

if (count($itemsSaneados) === 0) {
    responderError(400, 'Ningun producto del pedido original sigue disponible.');
}

if (count($itemsEliminados) > 0) {
    responderError(409, 'Algunos productos han cambiado y el pedido no se pudo repetir.');
}

$total = round($subtotal + COSTE_ENVIO, 2);

try {
    $pedidoCreado = dataCarritoCrearPedido($conn, $usuarioId, $idRestaurante, $total, $itemsSaneados);
} catch (Throwable $e) {
    responderError(500, 'No se pudo repetir el pedido.');
}

echo json_encode([
    'ok' => true,
    'pedido' => $pedidoCreado,
    'totals' => [
        'subtotal' => $subtotal,
        'envio' => COSTE_ENVIO,
        'total' => $total,
    ],
], JSON_UNESCAPED_UNICODE);
