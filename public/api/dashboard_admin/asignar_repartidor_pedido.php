<?php
// Endpoint para asignar o desasignar repartidor desde "Control de pedidos".
// Contrato:
// - POST + id_pedido obligatorio.
// - id_repartidor puede venir vacío/0 para quitar asignación.
// - Responde JSON en AJAX y redirige en navegación clásica.
session_start();

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('admin');

require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_admin.php';
require_once __DIR__ . '/../../../src/lib/admin_api_helpers.php';

$isAjax = adminIsAjaxRequest();

// Seguridad de método: solo POST.
adminRequireMethod('POST', '/admin/dashboard_admin.php?seccion=resumen');

$idPedido = (int) ($_POST['id_pedido'] ?? 0);
$idRepartidor = (int) ($_POST['id_repartidor'] ?? 0);
$idAdmin = (int) ($_SESSION['user_id'] ?? 0);

if ($idPedido <= 0) {
    if ($isAjax) {
        adminRespondJson(422, ['success' => false, 'message' => 'Datos incompletos para asignación']);
    }
    adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=asignacion_invalida');
}

try {
    // Delegamos la lógica de transición de estado en la capa de datos.
    $resultado = asignarRepartidorPedidoAdmin($conn, $idPedido, $idRepartidor);
    if (!$resultado['ok']) {
        if ($isAjax) {
            adminRespondJson(422, ['success' => false, 'message' => $resultado['message'] ?? 'No se pudo asignar']);
        }
        adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=asignacion_error');
    }

    // Auditoría: dejamos rastro de quién asigna/desasigna.
    registrarActividadAdmin(
        $conn,
        $idAdmin,
        'Asignación repartidor',
        'Pedido ID: ' . $idPedido . ' -> ' . (($resultado['repartidor_nombre'] ?? '') !== '' ? $resultado['repartidor_nombre'] : 'Sin asignar')
    );

    if ($isAjax) {
        adminRespondJson(200, [
            'success' => true,
            'message' => (($resultado['repartidor_nombre'] ?? '') !== '') ? 'Repartidor asignado correctamente' : 'Asignación eliminada correctamente',
            'estado' => $resultado['estado'] ?? '',
            'repartidor_nombre' => $resultado['repartidor_nombre'] ?? ''
        ]);
    }

    adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=asignacion_ok');
} catch (Throwable $e) {
    error_log('dashboard_admin/asignar_repartidor_pedido error: ' . $e->getMessage());
    if ($isAjax) {
        adminRespondJson(500, ['success' => false, 'message' => 'Error interno al asignar repartidor']);
    }
    adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=asignacion_error');
}
?>
