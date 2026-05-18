<?php

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('cliente');
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/data_checkout.php';

header('Content-Type: application/json; charset=utf-8');

function responderError(int $codigoHttp, string $mensaje): void
{
    http_response_code($codigoHttp);
    echo json_encode([
        'ok' => false,
        'message' => $mensaje,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$metodoHttp = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
if ($metodoHttp !== 'POST') {
    responderError(405, 'Método no permitido.');
}

$cuerpo = json_decode(file_get_contents('php://input'), true);
if (!is_array($cuerpo)) {
    responderError(400, 'Cuerpo de petición no válido.');
}

$idPedido = isset($cuerpo['id_pedido']) ? (int)$cuerpo['id_pedido'] : 0;
$metodoPago = is_string($cuerpo['metodo_pago'] ?? null) ? trim($cuerpo['metodo_pago']) : '';

if ($idPedido <= 0) {
    responderError(400, 'ID de pedido no válido.');
}

if (!in_array($metodoPago, ['efectivo', 'bizum'])) {
    responderError(400, 'Método de pago no válido.');
}

$usuarioId = (int)($_SESSION['user_id'] ?? 0);
if ($usuarioId <= 0) {
    responderError(401, 'Sesión no válida.');
}

try {
    $conn->beginTransaction();

    // Bloqueamos el pedido para evitar carreras (doble confirmación simultánea)
    $stmt = $conn->prepare(
        "SELECT p.id, p.id_cliente, p.id_restaurante, p.total, p.estado
         FROM pedidos p
         WHERE p.id = :id_pedido
         FOR UPDATE"
    );
    $stmt->execute(['id_pedido' => $idPedido]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pedido) {
        $conn->rollBack();
        responderError(404, 'Pedido no encontrado.');
    }

    if ((int)$pedido['id_cliente'] !== $usuarioId) {
        $conn->rollBack();
        responderError(403, 'No tienes permisos para este pedido.');
    }

    if ($pedido['estado'] !== 'pendiente') {
        $conn->rollBack();
        responderError(409, 'El pedido ya ha sido procesado.');
    }

    // Crear el registro de pago. La tabla ya tiene UNIQUE(id_pedido), así que evitamos duplicados.
    try {
        $pago = CrearPago(
            $conn,
            $idPedido,
            $usuarioId,
            (int)$pedido['id_restaurante'],
            (float)$pedido['total'],
            $metodoPago
        );
    } catch (PDOException $e) {
        // Duplicado por carrera / reintento
        if (($e->getCode() ?? '') === '23000') {
            $conn->rollBack();
            responderError(409, 'Ya existe un pago para este pedido.');
        }
        throw $e;
    }

    // No cambiamos el estado del pedido aquí: el flujo arranca en 'pendiente' y lo gestiona el restaurante/repartidor.
    $conn->commit();
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    responderError(500, 'Error al procesar el pago.');
}

echo json_encode([
    'ok' => true,
    'pago' => $pago,
    'message' => 'Pago confirmado exitosamente.',
], JSON_UNESCAPED_UNICODE);