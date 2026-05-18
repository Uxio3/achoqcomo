<?php
/**
 * Página pública "Nosotros".
 *
 * Muestra información institucional de la plataforma. Parte del contenido proviene de los
 * ajustes globales del sitio (site_settings), igual que el bloque "Sobre nosotros" del footer,
 * para mantener coherencia entre pie de página y esta vista.
 *
 * Flujo: sesión → cabecera común (carga $siteSettings) → contenido → pie común.
 */

session_start();
require_once __DIR__ . '/../src/includes/header.php';

// Textos configurables desde el panel admin (Ajustes) o desde site_settings.json
$tituloSobreNosotros = (string) ($siteSettings['footer_about_title'] ?? 'Sobre nosotros');
$textoSobreNosotros = (string) ($siteSettings['footer_about_text'] ?? '');
// Nombre comercial que aparece en la barra de navegación (misma clave en toda la app)
$marcaBarraNavegacion = (string) ($siteSettings['navbar_brand'] ?? 'Acho Q Como');
?>
<!-- Franja superior alineada con la home (hero oscuro) -->
<section class="bg-dark text-light py-5">
    <div class="container">
        <h1 class="display-6 fw-bold mb-2">Nosotros</h1>
        <p class="lead text-white-50 mb-0">La comida que te gusta, sin complicaciones.</p>
    </div>
</section>

<!-- Cuerpo: una tarjeta centrada con texto estático + datos del sitio -->
<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4 p-md-5">
                    <h2 class="h4 mb-3"><?php echo htmlspecialchars($tituloSobreNosotros); ?></h2>
                    <?php if ($textoSobreNosotros !== ''): ?>
                        <p class="text-muted mb-4"><?php echo nl2br(htmlspecialchars($textoSobreNosotros)); ?></p>
                    <?php endif; ?>
                    <p class="mb-3">
                        En <strong><?php echo htmlspecialchars($marcaBarraNavegacion); ?></strong> conectamos a personas con restaurantes de la zona
                        para que puedas pedir cuando quieras y recibir tu pedido en casa con la máxima comodidad.
                    </p>
                    <p class="mb-3">
                        Trabajamos para que la experiencia sea clara y rápida: explorar cartas, elegir platos y seguir el estado
                        del pedido sin fricción. Nuestro equipo impulsa una plataforma pensada para usuarios, cocinas y reparto.
                    </p>
                    <p class="mb-0">
                        Si tienes dudas o sugerencias, visita la página de
                        <a href="/contacto.php" class="link-primary">contacto</a>
                        o revisa nuestras
                        <a href="/politicas.php" class="link-primary">políticas y condiciones</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
require_once __DIR__ . '/../src/includes/footer.php';
