<?php
// Endpoint para cambiar estado de liquidaciones desde el dashboard admin.
// Soporta modo AJAX (JSON) y modo clasico con redireccion.
session_start();
require_once __DIR__ . '/../../../src/lib/auth.php';
// Seguridad: acceso exclusivo para rol admin.
checkRole('admin');
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_admin.php';
require_once __DIR__ . '/../../../src/lib/admin_api_helpers.php';

function respondLiquidacion(bool $isAjax, bool $success, string $ajaxMessage, string $redirectOnFail = '/admin/dashboard_admin.php'): void
{
    if ($isAjax) {
        adminRespondJson($success ? 200 : 500, ['success' => $success, 'message' => $ajaxMessage]);
    }

    adminRedirect($success ? '/admin/dashboard_admin.php?msg=liquidacion_actualizada' : $redirectOnFail);
}

// Detectamos si la peticion viene del frontend con fetch.
$isAjax = adminIsAjaxRequest();
// Este endpoint solo acepta metodo POST.
adminRequireMethod('POST', '/admin/dashboard_admin.php');

// Leemos y validamos parametros de entrada.
$idLiquidacion = (int) ($_POST['id_liquidacion'] ?? 0);
$nuevoEstado = trim($_POST['nuevo_estado'] ?? '');
$idAdmin = (int) ($_SESSION['user_id'] ?? 0);
if ($idLiquidacion <= 0 || $nuevoEstado === '') {
    if ($isAjax) {
        adminRespondJson(422, ['success' => false, 'message' => 'Liquidación inválida']);
    }
    adminRedirect('/admin/dashboard_admin.php?msg=liquidacion_invalida');
}

try {
    // Intentamos actualizar y registramos la accion en auditoria admin.
    $ok = updateEstadoLiquidacionAdmin($conn, $idLiquidacion, $nuevoEstado);
    if ($ok) {
        registrarActividadAdmin($conn, $idAdmin, 'Cambio estado liquidacion', 'Liquidacion ID: ' . $idLiquidacion . ' -> ' . $nuevoEstado);
        respondLiquidacion($isAjax, true, 'Liquidación actualizada');
    }

    // Error controlado para ambos modos de consumo.
    respondLiquidacion($isAjax, false, 'No se pudo actualizar', '/admin/dashboard_admin.php?msg=liquidacion_error');
} catch (Throwable $e) {
    // Log interno para depuracion sin exponer SQL al cliente.
    error_log('dashboard_admin/update_liquidacion error: ' . $e->getMessage());
    respondLiquidacion($isAjax, false, 'Error interno al actualizar liquidación', '/admin/dashboard_admin.php?msg=liquidacion_error');
}
?>
