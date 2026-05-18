<?php

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('cliente');
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/data_carrito.php';

header('Content-Type: application/json; charset=utf-8');

const COSTE_ENVIO = 2.99;

// Respuesta estandar para errores de validacion del endpoint.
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

$idRestaurante = null;
if (isset($cuerpo['id_restaurante'])) {
    $idRestaurante = (int)$cuerpo['id_restaurante'];
    if ($idRestaurante <= 0) {
        responderError(400, 'El restaurante recibido no es válido.');
    }
}

// Si llega vacio, devolvemos totales en cero para simplificar el flujo del frontend.
if (count($items) === 0) {
    echo json_encode([
        'ok' => true,
        'items' => [],
        'removed_items' => [],
        'totals' => [
            'subtotal' => 0,
            'envio' => 0,
            'total' => 0,
        ],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$resultadoValidacion = dataCarritoValidarItems($conn, $items, $idRestaurante);
$itemsSaneados = $resultadoValidacion['items_saneados'];
$itemsEliminados = $resultadoValidacion['items_eliminados'];
$subtotal = $resultadoValidacion['subtotal'];
$envio = count($itemsSaneados) > 0 ? COSTE_ENVIO : 0;
$total = round($subtotal + $envio, 2);

echo json_encode([
    'ok' => true,
    'items' => $itemsSaneados,
    'removed_items' => $itemsEliminados,
    'totals' => [
        'subtotal' => $subtotal,
        'envio' => $envio,
        'total' => $total,
    ],
], JSON_UNESCAPED_UNICODE);
