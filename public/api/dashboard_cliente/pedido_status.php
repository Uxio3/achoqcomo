<?php
// public/cliente/pedido_status.php
// Endpoint para obtener el estado actual del pedido del cliente y la hora estimada de llegada
// Devuelve un JSON con la información del pedido activo (si hay) y la hora estimada de llegada
// NO es código duplicado, es un endpoint específico para el cliente que se consume desde dashboard_cliente.js
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('cliente');
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/data_clientes.php';

// Configurar la respuesta como JSON
header('Content-Type: application/json; charset=utf-8');

$usuario_id = $_SESSION['user_id'];

$pedidosCliente = getPedidosCliente($conn, $usuario_id);
$horaEstimadaDeLlegada = getHoraEstimadaLlegada($conn, $usuario_id);
$pedidoActualDetalle = getPedidoActualDetalle($conn, $usuario_id);

$estadosSecuencia = ['pendiente', 'aceptado_restaurante', 'en_camino', 'entregado'];
$pedidoActual = null;
foreach ($pedidosCliente as $p) {
    $rechazado = ($p['estado_raw'] ?? '') === 'rechazado_restaurante';
    if (!in_array($p['estado'], ['entregado', 'cancelado']) || $rechazado) {
        $pedidoActual = $p;
        break;
    }
}
// Si no hay pedido activo/rechazado, devolvemos null para mostrar "sin pedido en curso".

$horaFormateada = null;
if ($horaEstimadaDeLlegada) {
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $horaEstimadaDeLlegada);
    if (!$dt) {
        $dt = date_create($horaEstimadaDeLlegada);
    }
    if ($dt) {
        $horaFormateada = $dt->format('H:i');
    }
}

$response = [
    'pedidoActual' => null,
    'horaEstimada' => $horaFormateada ?: null,
    'pedidoActualDetalle' => $pedidoActualDetalle,
];

if ($pedidoActual) {
    $estadoRaw = $pedidoActual['estado_raw'] ?? $pedidoActual['estado'];
    $esRechazado = $estadoRaw === 'rechazado_restaurante';
    $pos = $esRechazado ? -1 : array_search($pedidoActual['estado'], $estadosSecuencia);
    $bars = [];
    foreach ($estadosSecuencia as $i => $est) {
        $active = $i <= $pos ? 'bg-info' : 'bg-light';
        $label = match ($est) {
            'pendiente' => 'Pendiente',
            'aceptado_restaurante' => 'Aceptado',
            'en_camino' => 'En camino',
            'entregado' => 'Entregado',
            default => ucfirst(str_replace('_', ' ', $est)),
        };
        $bars[] = [
            'class' => $active,
            'label' => $label,
            'width' => 100 / count($estadosSecuencia),
        ];
    }

    $response['pedidoActual'] = [
        'restaurante' => $pedidoActual['restaurante'],
        'total' => number_format($pedidoActual['total'], 2, ',', '.'),
        'estado' => $pedidoActual['estado'],
        'rechazado' => $esRechazado,
        'barra' => $bars,
    ];
}

// Devolver la respuesta en formato JSON
echo json_encode($response);
