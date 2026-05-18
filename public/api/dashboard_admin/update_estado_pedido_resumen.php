<?php
// Endpoint para cambio manual de estado desde "Control de pedidos" (Visión global).
session_start();

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('admin');

require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_admin.php';
require_once __DIR__ . '/../../../src/lib/admin_api_helpers.php';

$isAjax = adminIsAjaxRequest();
adminRequireMethod('POST', '/admin/dashboard_admin.php?seccion=resumen');

$idPedido = (int) ($_POST['id_pedido'] ?? 0);
$nuevoEstado = trim((string) ($_POST['nuevo_estado'] ?? ''));
$idAdmin = (int) ($_SESSION['user_id'] ?? 0);

if ($idPedido <= 0 || $nuevoEstado === '') {
    if ($isAjax) {
        adminRespondJson(422, ['success' => false, 'message' => 'Datos incompletos para actualizar estado']);
    }
    adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=estado_pedido_invalido');
}

try {
    $snapshotAnterior = getPedidoEstadoEIncidenciaAdmin($conn, $idPedido);
    $estadoAnterior = (string) ($snapshotAnterior['estado'] ?? '');

    $resultado = updateEstadoPedidoResumenAdmin($conn, $idPedido, $nuevoEstado);
    if (!$resultado['ok']) {
        if ($isAjax) {
            adminRespondJson(422, ['success' => false, 'message' => $resultado['message'] ?? 'No se pudo actualizar estado']);
        }
        adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=estado_pedido_error');
    }

    registrarActividadAdmin($conn, $idAdmin, 'Cambio manual estado pedido', 'Pedido ID: ' . $idPedido . ' -> ' . $nuevoEstado);

    $pedidosConflictoCount = countPedidosConflicto($conn);
    $conflictoAlerta = null;
    if ($nuevoEstado === 'en_revision_admin') {
        $conflictoAlerta = 'entrada_revision';
    } elseif ($estadoAnterior === 'en_revision_admin' && $nuevoEstado !== 'en_revision_admin') {
        $conflictoAlerta = 'salida_conflicto';
    }

    if ($isAjax) {
        $snap = getPedidoEstadoEIncidenciaAdmin($conn, $idPedido);
        adminRespondJson(200, [
            'success' => true,
            'message' => 'Estado del pedido actualizado correctamente',
            'id_pedido' => $idPedido,
            'estado' => $snap['estado'] ?? ($resultado['estado'] ?? $nuevoEstado),
            'estado_incidencia' => $snap['estado_incidencia'] ?? null,
            'pedidos_conflicto_count' => $pedidosConflictoCount,
            'conflicto_alerta' => $conflictoAlerta,
        ]);
    }

    adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=estado_pedido_ok');
} catch (Throwable $e) {
    error_log('dashboard_admin/update_estado_pedido_resumen error: ' . $e->getMessage());
    if ($isAjax) {
        adminRespondJson(500, ['success' => false, 'message' => 'Error interno al actualizar estado del pedido']);
    }
    adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=estado_pedido_error');
}
?>
