<?php

/**
 * Devuelve el esquema por defecto de configuración del sitio.
 * Se usa como fallback cuando no existe JSON o está corrupto.
 */
function getDefaultSiteSettings(): array
{
    return [
        // Interruptor global: cuando está a false, ningún restaurante puede abrir su local.
        'service_enabled' => true,
        'navbar_brand' => 'Acho Q Como',
        'hero_title' => 'Acho, qué hambre... ¡Acho Q Como lo soluciona!',
        'hero_subtitle' => 'De tu restaurante a tu puerta, sin moverte del sofá.',
        'footer_about_title' => 'Sobre Nosotros',
        'footer_about_text' => 'Acho Q Como: pide, disfruta y repite. La comida que te encanta, llevada a tu puerta sin complicaciones.',
        'footer_contact_title' => 'Contacto',
        'footer_contact_address' => 'C. Santomera, 22, 30850 Totana, Murcia, Spain',
        'footer_contact_phone' => '+34 968424909',
        'footer_contact_email' => 'achoqcomo@gmail.com',
        'footer_rights_text' => '© 2025 Acho Q Como. Todos los derechos reservados.',
        'footer_links' => [
            ['label' => 'Inicio', 'url' => '/index.php', 'icon' => 'bi-house'],
            ['label' => 'Nosotros', 'url' => '/nosotros.php', 'icon' => 'bi-info-circle'],
            ['label' => 'Contacto', 'url' => '/contacto.php', 'icon' => 'bi-envelope'],
            ['label' => 'Políticas', 'url' => '/politicas.php', 'icon' => 'bi-shield-lock']
        ],
        'footer_social' => [
            'facebook' => 'https://www.facebook.com/',
            'twitter' => 'https://twitter.com/',
            'instagram' => 'https://www.instagram.com/',
            'linkedin' => 'https://www.linkedin.com/'
        ]
    ];
}

/**
 * Ruta física del archivo JSON de configuración.
 */
function getSiteSettingsPath(): string
{
    return __DIR__ . '/site_settings.json';
}

/**
 * Carga ajustes desde JSON y los fusiona con defaults.
 * Esto evita romper la app si faltan claves nuevas.
 */
function loadSiteSettings(): array
{
    $defaults = getDefaultSiteSettings();
    $path = getSiteSettingsPath();
    if (!is_file($path)) {
        return $defaults;
    }

    $raw = file_get_contents($path);
    if ($raw === false) {
        return $defaults;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $defaults;
    }
    // función nativa de php:
    // Sustituye recursivamente en el primer array los elementos de los otros arrays proporcionados
    return array_replace_recursive($defaults, $decoded);
}

/**
 * Guarda ajustes en formato JSON legible.
 * Devuelve false si falla serialización o escritura.
 */
function saveSiteSettings(array $settings): bool
{
    $path = getSiteSettingsPath();
    $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return false;
    }

    return file_put_contents($path, $json) !== false;
}
?>
