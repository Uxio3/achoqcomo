<?php
// Fragmento HTML del tbody de "Pedidos en conflicto" (misma plantilla que el dashboard).
session_start();

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('admin');

require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_admin.php';

marcarPedidosEnConflictoAutomatico($conn);

$filtroPedido = trim($_GET['filtro_pedido'] ?? 'todos');
$estadosFiltro = ['todos', 'en_revision_admin', 'cancelado'];
if (!in_array($filtroPedido, $estadosFiltro, true)) {
    $filtroPedido = 'todos';
}

$pedidosConflicto = getPedidosConflicto($conn, $filtroPedido);

header('Content-Type: text/html; charset=UTF-8');
require __DIR__ . '/../../../src/views/partials/admin_pedidos_conflicto_tbody.php';
