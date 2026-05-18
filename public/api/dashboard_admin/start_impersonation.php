<?php
// Endpoint para iniciar "Editar como admin" sobre otro usuario.
// Flujo:
// 1) valida rol admin y método POST
// 2) valida usuario objetivo
// 3) guarda contexto original del admin
// 4) reemplaza sesión por la del usuario objetivo
// 5) redirige a su dashboard según rol
session_start();

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('admin');

require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_admin.php';
require_once __DIR__ . '/../../../src/lib/admin_api_helpers.php';

// Solo POST para evitar activación accidental por URL.
adminRequireMethod('POST', '/admin/dashboard_admin.php?seccion=usuarios&msg=metodo_no_permitido');

$idUsuarioObjetivo = (int) ($_POST['id_usuario'] ?? 0);
$idAdmin = (int) ($_SESSION['user_id'] ?? 0);

if ($idUsuarioObjetivo <= 0 || $idUsuarioObjetivo === $idAdmin) {
    adminRedirect('/admin/dashboard_admin.php?seccion=usuarios&msg=usuario_invalido');
}

try {
    // Verificamos que el usuario exista y esté activo.
    $usuarioObjetivo = getUsuarioById($conn, $idUsuarioObjetivo);
    if (!$usuarioObjetivo) {
        adminRedirect('/admin/dashboard_admin.php?seccion=usuarios&msg=usuario_no_encontrado');
    }

    if ((int) ($usuarioObjetivo['usuario_activo'] ?? 0) !== 1) {
        adminRedirect('/admin/dashboard_admin.php?seccion=usuarios&msg=usuario_inactivo');
    }

    // Guardamos contexto original del admin para poder restaurarlo al salir.
    $_SESSION['admin_impersonation'] = [
        'admin_id' => $idAdmin,
        'admin_name' => $_SESSION['user_name'] ?? '',
        'admin_role' => $_SESSION['user_role'] ?? 'admin',
        'admin_email' => $_SESSION['user_email'] ?? '',
        'target_id' => (int) $usuarioObjetivo['id'],
        'target_name' => (string) $usuarioObjetivo['nombre_completo'],
        'target_role' => (string) $usuarioObjetivo['rol'],
        'started_at' => date('Y-m-d H:i:s'),
    ];

    // Aplicamos sesion del usuario objetivo (modo admin).
    $_SESSION['user_id'] = (int) $usuarioObjetivo['id'];
    $_SESSION['user_name'] = (string) $usuarioObjetivo['nombre_completo'];
    $_SESSION['user_role'] = (string) $usuarioObjetivo['rol'];
    $_SESSION['user_email'] = (string) ($usuarioObjetivo['email'] ?? '');

    adminRedirect(getDashboardPathByRole((string) $usuarioObjetivo['rol']));
} catch (Throwable $e) {
    error_log('dashboard_admin/start_impersonation error: ' . $e->getMessage());
    adminRedirect('/admin/dashboard_admin.php?seccion=usuarios&msg=impersonacion_error');
}
?>
