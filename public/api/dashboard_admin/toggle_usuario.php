<?php
// Endpoint para activar/desactivar usuarios desde el dashboard admin.
// Soporta respuesta JSON (AJAX) y redireccion clasica (no AJAX).
session_start();
require_once __DIR__ . '/../../../src/lib/auth.php';
// Seguridad: solo administradores pueden ejecutar esta accion.
checkRole('admin');
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_admin.php';
require_once __DIR__ . '/../../../src/lib/admin_api_helpers.php';

function respondToggle(bool $isAjax, bool $success, string $ajaxMessage, string $redirectOnFail = '/admin/dashboard_admin.php'): void
{
    if ($isAjax) {
        adminRespondJson($success ? 200 : 500, ['success' => $success, 'message' => $ajaxMessage]);
    }

    adminRedirect($success ? '/admin/dashboard_admin.php?msg=usuario_actualizado' : $redirectOnFail);
}

// Detectamos si la peticion llega por fetch/AJAX.
$isAjax = adminIsAjaxRequest();
// Este endpoint solo acepta POST.
adminRequireMethod('POST', '/admin/dashboard_admin.php');

// Datos necesarios para ejecutar el cambio.
$idUsuario = (int) ($_POST['id_usuario'] ?? 0);
$idAdmin = (int) ($_SESSION['user_id'] ?? 0);
if ($idUsuario <= 0) {
    if ($isAjax) {
        adminRespondJson(422, ['success' => false, 'message' => 'Usuario inválido']);
    }
    adminRedirect('/admin/dashboard_admin.php?msg=usuario_invalido');
}

try {
    // Hacemos toggle (activo <-> inactivo) y registramos actividad admin.
    $ok = toggleUsuarioActivo($conn, $idUsuario, $idAdmin);
    if ($ok) {
        registrarActividadAdmin($conn, $idAdmin, 'Cambio estado usuario', 'Usuario ID: ' . $idUsuario);
        respondToggle($isAjax, true, 'Usuario actualizado');
    }

    // Si falla, devolvemos mensaje consistente segun tipo de peticion.
    respondToggle($isAjax, false, 'No se pudo actualizar', '/admin/dashboard_admin.php?msg=usuario_error');
} catch (Throwable $e) {
    // Log interno para depuracion sin exponer detalles al cliente.
    error_log('dashboard_admin/toggle_usuario error: ' . $e->getMessage());
    respondToggle($isAjax, false, 'Error interno al actualizar usuario', '/admin/dashboard_admin.php?msg=usuario_error');
}
?>
