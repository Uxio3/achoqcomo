<?php
// public/api/dashboard_cliente/cancelar_pedido.php

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('cliente');
require_once __DIR__ . '/../../../src/config/conexion-db.php';

$usuario_id = $_SESSION['user_id'];
$redirectTo = '/cliente/dashboard_cliente.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectTo);
    exit;
}

$pedido_id = (int) ($_POST['pedido_id'] ?? 0);

if ($pedido_id <= 0) {
    $_SESSION['error'] = 'Pedido no válido.';
    header('Location: ' . $redirectTo);
    exit;
}

try {
    $stmt = $conn->prepare("
        UPDATE pedidos
        SET estado = 'cancelado'
        WHERE id = :id
        AND id_cliente = :id_cliente
        AND estado = 'pendiente'
    ");
    $stmt->execute([
        'id' => $pedido_id,
        'id_cliente' => $usuario_id,
    ]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['success'] = 'Pedido cancelado correctamente.';
    } else {
        $_SESSION['error'] = 'No se pudo cancelar el pedido (puede que ya haya sido aceptado).';
    }
} catch (Exception $e) {
    error_log('DB Error cancelar_pedido.php: ' . $e->getMessage());
    $_SESSION['error'] = 'Error al cancelar el pedido.';
}

header('Location: ' . $redirectTo);
exit;
?>
