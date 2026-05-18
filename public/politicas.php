<?php
/**
 * Página pública "Políticas y condiciones".
 *
 * Texto legal orientativo (condiciones de uso, privacidad, cookies, propiedad intelectual).
 * El acordeón usa componentes de Bootstrap 5; el JS del acordeón viene del bundle en footer.php.
 *
 * La marca mostrada en los apartados coincide con navbar_brand en site_settings para coherencia.
 * El pie del bloque muestra el año calendario actual como referencia de actualización.
 */

session_start();
require_once __DIR__ . '/../src/includes/header.php';

$marcaBarraNavegacion = (string) ($siteSettings['navbar_brand'] ?? 'Acho Q Como');
$anioActual = (int) date('Y');
?>
<section class="bg-dark text-light py-5">
    <div class="container">
        <h1 class="display-6 fw-bold mb-2">Políticas y condiciones</h1>
        <p class="lead text-white-50 mb-0">Información legal y uso del servicio.</p>
    </div>
</section>

<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <!-- data-bs-parent mantiene un solo panel abierto a la vez -->
            <div class="accordion shadow-sm" id="acordeonPoliticas">
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#seccion-condiciones-plataforma" aria-expanded="true" aria-controls="seccion-condiciones-plataforma">
                            Condiciones de uso de la plataforma
                        </button>
                    </h2>
                    <div id="seccion-condiciones-plataforma" class="accordion-collapse collapse show" data-bs-parent="#acordeonPoliticas">
                        <div class="accordion-body text-muted">
                            <p class="mb-3">
                                El uso de <strong><?php echo htmlspecialchars($marcaBarraNavegacion); ?></strong> implica la aceptación de estas condiciones.
                                La plataforma facilita la intermediación entre usuarios, restaurantes adheridos y, cuando aplique, repartidores.
                                Los pedidos se formalizan con el restaurante; tiempos de preparación y disponibilidad pueden variar.
                            </p>
                            <p class="mb-3">
                                El usuario se compromete a facilitar datos veraces y a mantener la confidencialidad de su cuenta.
                                Nos reservamos la suspensión ante usos fraudulentos, abusivos o contrarios a la ley.
                            </p>
                            <p class="mb-0">
                                Los precios mostrados son responsabilidad del establecimiento salvo error manifestado y corregido con rapidez.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seccion-privacidad-datos" aria-expanded="false" aria-controls="seccion-privacidad-datos">
                            Privacidad y protección de datos
                        </button>
                    </h2>
                    <div id="seccion-privacidad-datos" class="accordion-collapse collapse" data-bs-parent="#acordeonPoliticas">
                        <div class="accordion-body text-muted">
                            <p class="mb-3">
                                Tratamos los datos personales necesarios para registrar usuarios, gestionar pedidos, facturación cuando corresponda
                                y comunicaciones relacionadas con el servicio, conforme a la normativa aplicable (RGPD y LOPDGDD en España).
                            </p>
                            <p class="mb-3">
                                Puedes ejercer los derechos de acceso, rectificación, supresión, oposición, limitación y portabilidad
                                escribiendo al correo de contacto indicado en el sitio, acreditando tu identidad.
                            </p>
                            <p class="mb-0">
                                Conservamos la información el tiempo necesario para cumplir la finalidad y obligaciones legales.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seccion-cookies" aria-expanded="false" aria-controls="seccion-cookies">
                            Cookies
                        </button>
                    </h2>
                    <div id="seccion-cookies" class="accordion-collapse collapse" data-bs-parent="#acordeonPoliticas">
                        <div class="accordion-body text-muted">
                            <p class="mb-3">
                                Este sitio puede utilizar cookies técnicas necesarias para el funcionamiento (por ejemplo, sesión)
                                y, en su caso, cookies analíticas o de preferencias según la configuración mostrada.
                            </p>
                            <p class="mb-0">
                                Puedes configurar tu navegador para rechazar cookies; algunas funciones podrían verse limitadas.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seccion-propiedad-intelectual" aria-expanded="false" aria-controls="seccion-propiedad-intelectual">
                            Propiedad intelectual
                        </button>
                    </h2>
                    <div id="seccion-propiedad-intelectual" class="accordion-collapse collapse" data-bs-parent="#acordeonPoliticas">
                        <div class="accordion-body text-muted">
                            <p class="mb-0">
                                Los contenidos de la web (textos, diseño, marca <?php echo htmlspecialchars($marcaBarraNavegacion); ?> salvo indicación)
                                están protegidos. Queda prohibida la reproducción no autorizada con fines comerciales.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <p class="small text-muted text-center mt-4 mb-0">
                Última actualización: <?php echo $anioActual; ?>. Este texto es orientativo; adapta el documento con asesoramiento legal si lo publicas en producción.
            </p>
        </div>
    </div>
</section>

<?php
require_once __DIR__ . '/../src/includes/footer.php';
