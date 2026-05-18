<?php
/**
 * Página pública "Contacto".
 *
 * Presenta dirección, teléfono y correo según site_settings, con enlaces tel: y mailto:.
 * Las redes sociales reutilizan la misma estructura que el footer (footer_social).
 *
 * No incluye formulario de envío al servidor: el contacto directo es por teléfono/correo
 * o redes; las incidencias de pedidos se gestionan desde el área de usuario según el texto informativo.
 */

session_start();
require_once __DIR__ . '/../src/includes/header.php';

/**
 * Normaliza el número para el atributo href de enlaces tel: (elimina espacios).
 * El texto visible puede seguir mostrando espacio para legibilidad.
 */
function normalizarTelefonoParaEnlace(string $telefono): string
{
    return (string) preg_replace('/\s+/', '', $telefono);
}

$tituloContacto = (string) ($siteSettings['footer_contact_title'] ?? 'Contacto');
$direccionContacto = (string) ($siteSettings['footer_contact_address'] ?? '');
$telefonoContacto = (string) ($siteSettings['footer_contact_phone'] ?? '');
$correoContacto = (string) ($siteSettings['footer_contact_email'] ?? '');
// Misma fuente que footer.php: claves facebook, twitter, instagram, linkedin
$redesSocialesAjustes = is_array($siteSettings['footer_social'] ?? null) ? $siteSettings['footer_social'] : [];

$telefonoParaHref = $telefonoContacto !== '' ? normalizarTelefonoParaEnlace($telefonoContacto) : '';
?>
<section class="bg-dark text-light py-5">
    <div class="container">
        <h1 class="display-6 fw-bold mb-2"><?php echo htmlspecialchars($tituloContacto); ?></h1>
        <p class="lead text-white-50 mb-0">Estamos aquí para ayudarte.</p>
    </div>
</section>

<section class="container py-5">
    <div class="row g-4 justify-content-center">
        <!-- Columna izquierda: datos postales y directos -->
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3"><i class="bi bi-send me-2 text-primary"></i>Datos de contacto</h2>
                    <ul class="list-unstyled mb-0">
                        <?php if ($direccionContacto !== ''): ?>
                            <li class="mb-3">
                                <i class="bi bi-geo-alt-fill text-primary me-2"></i>
                                <span><?php echo htmlspecialchars($direccionContacto); ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if ($telefonoContacto !== ''): ?>
                            <li class="mb-3">
                                <i class="bi bi-telephone-fill text-primary me-2"></i>
                                <a href="tel:<?php echo htmlspecialchars($telefonoParaHref); ?>" class="link-dark"><?php echo htmlspecialchars($telefonoContacto); ?></a>
                            </li>
                        <?php endif; ?>
                        <?php if ($correoContacto !== ''): ?>
                            <li class="mb-0">
                                <i class="bi bi-envelope-fill text-primary me-2"></i>
                                <a href="mailto:<?php echo htmlspecialchars($correoContacto); ?>" class="link-dark"><?php echo htmlspecialchars($correoContacto); ?></a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
        <!-- Columna derecha: enlaces a redes (URLs configurables en admin) -->
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3"><i class="bi bi-share me-2 text-primary"></i>Redes sociales</h2>
                    <p class="text-muted small mb-3">Síguenos para novedades y promociones.</p>
                    <ul class="list-inline mb-0 d-flex flex-wrap gap-2">
                        <li class="list-inline-item m-0">
                            <a href="<?php echo htmlspecialchars((string) ($redesSocialesAjustes['facebook'] ?? '#')); ?>" class="btn btn-outline-dark btn-sm rounded-pill" target="_blank" rel="noopener noreferrer" title="Facebook">
                                <i class="bi bi-facebook"></i>
                            </a>
                        </li>
                        <li class="list-inline-item m-0">
                            <a href="<?php echo htmlspecialchars((string) ($redesSocialesAjustes['twitter'] ?? '#')); ?>" class="btn btn-outline-dark btn-sm rounded-pill" target="_blank" rel="noopener noreferrer" title="X (Twitter)">
                                <i class="bi bi-twitter"></i>
                            </a>
                        </li>
                        <li class="list-inline-item m-0">
                            <a href="<?php echo htmlspecialchars((string) ($redesSocialesAjustes['instagram'] ?? '#')); ?>" class="btn btn-outline-dark btn-sm rounded-pill" target="_blank" rel="noopener noreferrer" title="Instagram">
                                <i class="bi bi-instagram"></i>
                            </a>
                        </li>
                        <li class="list-inline-item m-0">
                            <a href="<?php echo htmlspecialchars((string) ($redesSocialesAjustes['linkedin'] ?? '#')); ?>" class="btn btn-outline-dark btn-sm rounded-pill" target="_blank" rel="noopener noreferrer" title="LinkedIn">
                                <i class="bi bi-linkedin"></i>
                            </a>
                        </li>
                    </ul>
                    <p class="small text-muted mt-3 mb-0">
                        Horario de atención sujeto a disponibilidad. Para incidencias con un pedido, usa tu área de cliente o contacta con el restaurante desde el detalle del pedido.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
require_once __DIR__ . '/../src/includes/footer.php';
