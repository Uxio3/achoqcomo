<?php
// Endpoint para actualizar rol de usuarios desde el dashboard admin.
// Soporta respuesta JSON (AJAX) y redirección clásica (no AJAX).
session_start();
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('admin');
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_admin.php';
require_once __DIR__ . '/../../../src/lib/admin_api_helpers.php';

function respondRolUpdate(bool $isAjax, bool $success, string $ajaxMessage, string $redirectOnFail = '/admin/dashboard_admin.php'): void
{
    if ($isAjax) {
        adminRespondJson($success ? 200 : 500, ['success' => $success, 'message' => $ajaxMessage]);
    }

    adminRedirect($success ? '/admin/dashboard_admin.php?msg=usuario_actualizado' : $redirectOnFail);
}

$isAjax = adminIsAjaxRequest();
adminRequireMethod('POST', '/admin/dashboard_admin.php');

$idUsuario = (int) ($_POST['id_usuario'] ?? 0);
$idAdmin = (int) ($_SESSION['user_id'] ?? 0);
$nuevoRol = trim((string) ($_POST['nuevo_rol'] ?? ''));

if ($idUsuario <= 0) {
    if ($isAjax) {
        adminRespondJson(422, ['success' => false, 'message' => 'Usuario inválido']);
    }
    adminRedirect('/admin/dashboard_admin.php?msg=usuario_invalido');
}

try {
    $ok = updateUsuarioRol($conn, $idUsuario, $nuevoRol, $idAdmin);
    if ($ok) {
        registrarActividadAdmin($conn, $idAdmin, 'Cambio rol usuario', 'Usuario ID: ' . $idUsuario . ' | Nuevo rol: ' . $nuevoRol);
        respondRolUpdate($isAjax, true, 'Rol de usuario actualizado');
    }

    respondRolUpdate($isAjax, false, 'No se pudo actualizar el rol', '/admin/dashboard_admin.php?msg=usuario_error');
} catch (Throwable $e) {
    error_log('dashboard_admin/update_usuario_rol error: ' . $e->getMessage());
    respondRolUpdate($isAjax, false, 'Error interno al actualizar rol', '/admin/dashboard_admin.php?msg=usuario_error');
}
?>
