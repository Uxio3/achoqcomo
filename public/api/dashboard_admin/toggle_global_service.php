<?php
// Activa o pausa el servicio global de la plataforma para todos los restaurantes.
session_start();

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('admin');

require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/config/site_settings.php';
require_once __DIR__ . '/../../../src/lib/admin_api_helpers.php';

$isAjax = adminIsAjaxRequest();
adminRequireMethod('POST', '/admin/dashboard_admin.php?seccion=resumen');

$serviceAction = trim((string) ($_POST['service_action'] ?? ''));
if (!in_array($serviceAction, ['open', 'close'], true)) {
    if ($isAjax) {
        adminRespondJson(422, ['success' => false, 'message' => 'Acción de servicio no válida']);
    }
    adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=servicio_global_error');
}

try {
    $settings = loadSiteSettings();
    $serviceEnabled = $serviceAction === 'open';
    $settings['service_enabled'] = $serviceEnabled;

    if (!saveSiteSettings($settings)) {
        if ($isAjax) {
            adminRespondJson(500, ['success' => false, 'message' => 'No se pudo guardar el estado del servicio global']);
        }
        adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=servicio_global_error');
    }

    $restaurantesCerrados = 0;
    if (!$serviceEnabled) {
        // Al cerrar servicio global, todos los restaurantes pasan a "cerrado".
        $stmt = $conn->prepare("UPDATE restaurantes SET estado = 'cerrado' WHERE estado <> 'cerrado'");
        $stmt->execute();
        $restaurantesCerrados = (int) $stmt->rowCount();
    }

    if ($isAjax) {
        adminRespondJson(200, [
            'success' => true,
            'message' => $serviceEnabled
                ? 'Servicio global activado: los restaurantes pueden abrir su local.'
                : 'Servicio global pausado: se han cerrado los locales activos.',
            'service_enabled' => $serviceEnabled,
            'restaurantes_cerrados' => $restaurantesCerrados,
        ]);
    }

    adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=servicio_global_ok');
} catch (Throwable $e) {
    error_log('dashboard_admin/toggle_global_service error: ' . $e->getMessage());
    if ($isAjax) {
        adminRespondJson(500, ['success' => false, 'message' => 'Error interno al actualizar el servicio global']);
    }
    adminRedirect('/admin/dashboard_admin.php?seccion=resumen&msg=servicio_global_error');
}
?>
