<?php
if (!isset($siteSettings) || !is_array($siteSettings)) {
    require_once __DIR__ . '/../config/site_settings.php';
    $siteSettings = loadSiteSettings();
}

$footerLinks = $siteSettings['footer_links'] ?? [];
$footerSocial = $siteSettings['footer_social'] ?? [];
?>
    <footer class="mt-auto bg-dark text-white pt-4 pb-4">
        <div class="container">
            <div class="row">
                <!-- Información de la empresa -->
                <div class="col-md-3 mb-3">
                    <h5><?php echo htmlspecialchars((string) ($siteSettings['footer_about_title'] ?? 'Sobre Nosotros')); ?></h5>
                    <p><?php echo htmlspecialchars((string) ($siteSettings['footer_about_text'] ?? '')); ?></p>
                </div>

                <!-- Enlaces rápidos -->
                <div class="col-md-3 mb-3">
                    <h5>Enlaces Rápidos</h5>
                    <ul class="list-unstyled">
                        <?php foreach ($footerLinks as $link): ?>
                            <li class="nav-item">
                                <a class="nav-link text-white" href="<?php echo htmlspecialchars((string) ($link['url'] ?? '#')); ?>">
                                    <i class="bi <?php echo htmlspecialchars((string) ($link['icon'] ?? 'bi-link')); ?>"></i>
                                    <?php echo htmlspecialchars((string) ($link['label'] ?? 'Enlace')); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Información de contacto -->
                <div class="col-md-3 mb-3">
                    <h5><?php echo htmlspecialchars((string) ($siteSettings['footer_contact_title'] ?? 'Contacto')); ?></h5>
                    <ul class="list-unstyled">
                        <li><i class="bi bi-geo-alt-fill"></i> <?php echo htmlspecialchars((string) ($siteSettings['footer_contact_address'] ?? '')); ?></li>
                        <li><i class="bi bi-telephone-fill"></i> <?php echo htmlspecialchars((string) ($siteSettings['footer_contact_phone'] ?? '')); ?></li>
                        <li><i class="bi bi-envelope-fill"></i> <?php echo htmlspecialchars((string) ($siteSettings['footer_contact_email'] ?? '')); ?></li>
                    </ul>
                </div>

                <!-- Redes Sociales -->
                <div class="col-md-3 mb-3">
                    <h5>Síguenos</h5>
                    <ul class="list-inline">
                        <li class="list-inline-item"><a href="<?php echo htmlspecialchars((string) ($footerSocial['facebook'] ?? '#')); ?>" class="text-white"><i class="bi bi-facebook fs-4"></i></a></li>
                        <li class="list-inline-item"><a href="<?php echo htmlspecialchars((string) ($footerSocial['twitter'] ?? '#')); ?>" class="text-white"><i class="bi bi-twitter fs-4"></i></a></li>
                        <li class="list-inline-item"><a href="<?php echo htmlspecialchars((string) ($footerSocial['instagram'] ?? '#')); ?>" class="text-white"><i class="bi bi-instagram fs-4"></i></a></li>
                        <li class="list-inline-item"><a href="<?php echo htmlspecialchars((string) ($footerSocial['linkedin'] ?? '#')); ?>" class="text-white"><i class="bi bi-linkedin fs-4"></i></a></li>
                    </ul>
                </div>
            </div>

            <hr class="bg-light">

            <!-- Derechos de autor -->
            <div class="row">
                <div class="col-md-12 text-center">
                    <p class="mb-0"><?php echo htmlspecialchars((string) ($siteSettings['footer_rights_text'] ?? '')); ?></p>
                </div>
            </div>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    <script src="/assets/js/index.js"></script>
    </body>

    </html>