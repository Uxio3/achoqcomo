<?php

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('cliente');
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/data_carrito.php';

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

$cuerpo = json_decode(file_get_contents('php://input'), true);
if (!is_array($cuerpo)) {
    responderError(400, 'Cuerpo de petición no válido.');
}

$items = $cuerpo['items'] ?? null;
if (!is_array($items)) {
    responderError(400, 'El carrito recibido no es válido.');
}

$idRestaurante = isset($cuerpo['id_restaurante']) ? (int)$cuerpo['id_restaurante'] : 0;
if ($idRestaurante <= 0) {
    responderError(400, 'El restaurante recibido no es válido.');
}

$usuarioId = (int)($_SESSION['user_id'] ?? 0);
if ($usuarioId <= 0) {
    responderError(401, 'Sesión no válida.');
}

$resultadoValidacion = dataCarritoValidarItems($conn, $items, $idRestaurante);
$itemsSaneados = $resultadoValidacion['items_saneados'];
$itemsEliminados = $resultadoValidacion['items_eliminados'];
$subtotal = (float)$resultadoValidacion['subtotal'];

if (count($itemsSaneados) === 0) {
    responderError(400, 'No hay productos válidos para crear el pedido.');
}

if (count($itemsEliminados) > 0) {
    responderError(409, 'El carrito contiene productos inválidos o alterados. Actualiza el carrito y vuelve a intentarlo.');
}

$total = round($subtotal + COSTE_ENVIO, 2);

try {
    $pedido = dataCarritoCrearPedido($conn, $usuarioId, $idRestaurante, $total, $itemsSaneados);
} catch (Throwable $e) {
    responderError(500, 'No se pudo crear el pedido.');
}

echo json_encode([
    'ok' => true,
    'pedido' => $pedido,
    'totals' => [
        'subtotal' => $subtotal,
        'envio' => COSTE_ENVIO,
        'total' => $total,
    ],
], JSON_UNESCAPED_UNICODE);