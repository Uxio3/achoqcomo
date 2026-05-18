<?php
// Endpoint de guardado de ajustes globales del sitio (sección "Ajustes").
// Aplica cambios textuales y, opcionalmente, reemplaza el logo principal.
session_start();

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('admin');
require_once __DIR__ . '/../../../src/config/site_settings.php';
require_once __DIR__ . '/../../../src/lib/admin_api_helpers.php';

// Solo POST para evitar cambios por navegación accidental.
adminRequireMethod('POST', '/admin/dashboard_admin.php?seccion=ajustes&msg=metodo_no_permitido');

// Cargamos configuración actual para hacer merge con lo enviado por formulario.
$settings = loadSiteSettings();

$settings['navbar_brand'] = trim((string) ($_POST['navbar_brand'] ?? $settings['navbar_brand']));
$settings['hero_title'] = trim((string) ($_POST['hero_title'] ?? $settings['hero_title']));
$settings['hero_subtitle'] = trim((string) ($_POST['hero_subtitle'] ?? $settings['hero_subtitle']));

$settings['footer_about_title'] = trim((string) ($_POST['footer_about_title'] ?? $settings['footer_about_title']));
$settings['footer_about_text'] = trim((string) ($_POST['footer_about_text'] ?? $settings['footer_about_text']));
$settings['footer_contact_title'] = trim((string) ($_POST['footer_contact_title'] ?? $settings['footer_contact_title']));
$settings['footer_contact_address'] = trim((string) ($_POST['footer_contact_address'] ?? $settings['footer_contact_address']));
$settings['footer_contact_phone'] = trim((string) ($_POST['footer_contact_phone'] ?? $settings['footer_contact_phone']));
$settings['footer_contact_email'] = trim((string) ($_POST['footer_contact_email'] ?? $settings['footer_contact_email']));
$settings['footer_rights_text'] = trim((string) ($_POST['footer_rights_text'] ?? $settings['footer_rights_text']));

$settings['footer_links'] = [
    ['label' => trim((string) ($_POST['link_1_label'] ?? 'Inicio')), 'url' => trim((string) ($_POST['link_1_url'] ?? '/index.php')), 'icon' => 'bi-house'],
    ['label' => trim((string) ($_POST['link_2_label'] ?? 'Nosotros')), 'url' => trim((string) ($_POST['link_2_url'] ?? '/nosotros.php')), 'icon' => 'bi-info-circle'],
    ['label' => trim((string) ($_POST['link_3_label'] ?? 'Contacto')), 'url' => trim((string) ($_POST['link_3_url'] ?? '/contacto.php')), 'icon' => 'bi-envelope'],
    ['label' => trim((string) ($_POST['link_4_label'] ?? 'Políticas')), 'url' => trim((string) ($_POST['link_4_url'] ?? '/politicas.php')), 'icon' => 'bi-shield-lock']
];

$settings['footer_social'] = [
    'facebook' => trim((string) ($_POST['social_facebook'] ?? 'https://www.facebook.com/')),
    'twitter' => trim((string) ($_POST['social_twitter'] ?? 'https://twitter.com/')),
    'instagram' => trim((string) ($_POST['social_instagram'] ?? 'https://www.instagram.com/')),
    'linkedin' => trim((string) ($_POST['social_linkedin'] ?? 'https://www.linkedin.com/'))
];

if (isset($_FILES['logo_file']) && is_array($_FILES['logo_file']) && ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    if (($_FILES['logo_file']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        adminRedirect('/admin/dashboard_admin.php?seccion=ajustes&msg=logo_error');
    }

    $tmpPath = (string) ($_FILES['logo_file']['tmp_name'] ?? '');
    $mimeType = (string) (mime_content_type($tmpPath) ?: '');
    $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($mimeType, $allowedMimeTypes, true)) {
        adminRedirect('/admin/dashboard_admin.php?seccion=ajustes&msg=logo_tipo_invalido');
    }

    // Política actual del proyecto: el logo final se normaliza a logo.jpg.
    $logoDest = __DIR__ . '/../../assets/img/logo.jpg';
    if (!move_uploaded_file($tmpPath, $logoDest)) {
        adminRedirect('/admin/dashboard_admin.php?seccion=ajustes&msg=logo_error');
    }
}

// Persistimos la configuración en JSON.
if (!saveSiteSettings($settings)) {
    adminRedirect('/admin/dashboard_admin.php?seccion=ajustes&msg=save_error');
}

adminRedirect('/admin/dashboard_admin.php?seccion=ajustes&msg=save_ok');
?>
