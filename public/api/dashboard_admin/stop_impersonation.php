<?php
// Endpoint para finalizar la suplantación y restaurar la sesión del admin.
// Se usa desde:
// - botón "Salir del modo admin"
// - guard de navegación en header.php
session_start();

if (!isset($_SESSION['admin_impersonation']) || !is_array($_SESSION['admin_impersonation'])) {
    // Si no hay contexto de suplantación, volvemos al inicio.
    header('Location: /index.php');
    exit;
}

$impersonation = $_SESSION['admin_impersonation'];

// Restauramos sesion original del administrador.
$_SESSION['user_id'] = (int) ($impersonation['admin_id'] ?? 0);
$_SESSION['user_name'] = (string) ($impersonation['admin_name'] ?? '');
$_SESSION['user_role'] = (string) ($impersonation['admin_role'] ?? 'admin');
$_SESSION['user_email'] = (string) ($impersonation['admin_email'] ?? '');

unset($_SESSION['admin_impersonation']);

header('Location: /admin/dashboard_admin.php?seccion=usuarios&msg=impersonacion_finalizada');
exit;
?>
