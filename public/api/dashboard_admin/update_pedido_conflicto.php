<?php
// Endpoint de pedidos en conflicto:
// - Actualiza estado del pedido (cancelar/reabrir)
// - O actualiza datos de incidencia (estado + nota)
// Responde en JSON si es AJAX, o con redireccion en modo clasico.
session_start();
require_once __DIR__ . '/../../../src/lib/auth.php';
// Seguridad: solo administradores pueden usar este endpoint.
checkRole('admin');
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_admin.php';
require_once __DIR__ . '/../../../src/lib/admin_api_helpers.php';

function respondPedidoConflicto(bool $isAjax, bool $success, string $ajaxMessage, string $redirectOnFail = '/admin/dashboard_admin.php', array $jsonExtra = []): void
{
    if ($isAjax) {
        $payload = array_merge(['success' => $success, 'message' => $ajaxMessage], $jsonExtra);
        adminRespondJson($success ? 200 : 500, $payload);
    }

    adminRedirect($success ? '/admin/dashboard_admin.php?msg=pedido_actualizado' : $redirectOnFail);
}

// Detectamos si se llama desde fetch/AJAX.
$isAjax = adminIsAjaxRequest();
// Endpoint solo valido por POST.
adminRequireMethod('POST', '/admin/dashboard_admin.php');

// Datos comunes para ambos tipos de accion.
$idPedido = (int) ($_POST['id_pedido'] ?? 0);
$nuevoEstado = trim($_POST['nuevo_estado'] ?? '');
$estadoIncidencia = trim($_POST['estado_incidencia'] ?? '');
$notaIncidencia = trim($_POST['nota_incidencia'] ?? '');
$idAdmin = (int) ($_SESSION['user_id'] ?? 0);
if ($idPedido <= 0) {
    if ($isAjax) {
        adminRespondJson(422, ['success' => false, 'message' => 'Pedido inválido']);
    }
    adminRedirect('/admin/dashboard_admin.php?msg=pedido_invalido');
}

try {
    // Helper local para mantener respuesta AJAX consistente en ambos casos.
    $buildAjaxConflictPayload = static function (int $pedidoId, ?string $conflictoAlerta = null) use ($conn): array {
        $snap = getPedidoEstadoEIncidenciaAdmin($conn, $pedidoId);
        return [
            'pedidos_conflicto_count' => countPedidosConflicto($conn),
            'conflicto_alerta' => $conflictoAlerta,
            'id_pedido' => $pedidoId,
            'estado' => $snap['estado'] ?? null,
            'estado_incidencia' => $snap['estado_incidencia'] ?? null,
        ];
    };

    // Caso A: actualizar estado del pedido (cancelar / reabrir).
    if ($nuevoEstado !== '') {
        $ok = updateEstadoPedidoConflictoAdmin($conn, $idPedido, $nuevoEstado);
        if ($ok) {
            // Dejamos trazabilidad de la accion administrativa.
            registrarActividadAdmin($conn, $idAdmin, 'Cambio estado pedido conflicto', 'Pedido ID: ' . $idPedido . ' -> ' . $nuevoEstado);
            $alerta = null;
            if ($nuevoEstado === 'en_revision_admin') {
                $alerta = 'entrada_revision';
            } elseif ($nuevoEstado === 'cancelado') {
                $alerta = 'salida_conflicto';
            }
            respondPedidoConflicto($isAjax, true, 'Pedido actualizado', '/admin/dashboard_admin.php?msg=pedido_error', [
                ...$buildAjaxConflictPayload($idPedido, $alerta),
            ]);
        }

        respondPedidoConflicto($isAjax, false, 'No se pudo actualizar', '/admin/dashboard_admin.php?msg=pedido_error');
    }

    // Caso B: actualizar datos de incidencia (estado + nota admin).
    if ($estadoIncidencia !== '') {
        $ok = updateIncidenciaPedidoAdmin($conn, $idPedido, $estadoIncidencia, $notaIncidencia);
        if ($ok) {
            // Tambien registramos cambios de seguimiento de incidencia.
            registrarActividadAdmin($conn, $idAdmin, 'Actualizacion incidencia pedido', 'Pedido ID: ' . $idPedido . ' -> ' . $estadoIncidencia);
            if ($isAjax) {
                $alerta = ($estadoIncidencia === 'resuelta') ? 'salida_conflicto' : null;
                adminRespondJson(200, [
                    'success' => true,
                    'message' => 'Incidencia actualizada',
                    ...$buildAjaxConflictPayload($idPedido, $alerta),
                ]);
            }
            adminRedirect('/admin/dashboard_admin.php?msg=incidencia_actualizada');
        }

        if ($isAjax) {
            adminRespondJson(500, ['success' => false, 'message' => 'No se pudo actualizar la incidencia']);
        }
        adminRedirect('/admin/dashboard_admin.php?msg=incidencia_error');
    }

    // Si no llega ni estado de pedido ni estado de incidencia, devolvemos error de entrada.
    if ($isAjax) {
        adminRespondJson(422, ['success' => false, 'message' => 'Datos incompletos']);
    }
    adminRedirect('/admin/dashboard_admin.php?msg=datos_incompletos');
} catch (Throwable $e) {
    // Log interno para evitar romper el contrato JSON del frontend.
    error_log('dashboard_admin/update_pedido_conflicto error: ' . $e->getMessage());
    if ($isAjax) {
        adminRespondJson(500, ['success' => false, 'message' => 'Error interno al actualizar pedido']);
    }
    adminRedirect('/admin/dashboard_admin.php?msg=pedido_error');
}
?>
