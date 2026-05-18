<?php
/**
 * Pinta un bloque de paginacion reutilizable para cualquier tabla.
 *
 * @param int   $paginaActual  Pagina en la que estamos (empieza en 1).
 * @param int   $totalPaginas  Total de paginas calculado en el controlador.
 * @param array $config        Configuracion extra:
 *                             - tipo: "ajax" o "link" (por defecto "ajax")
 *                             - callback_js: nombre de funcion JS para modo ajax
 *                             - url_base: URL base para modo link
 *                             - param_pagina: nombre del parametro de pagina en la URL
 *                             - query_extra: parametros adicionales para mantener filtros/seccion
 */
function renderPaginacion(int $paginaActual, int $totalPaginas, array $config = []): void
{
    // Aseguramos valores validos para evitar paginas 0 o negativas.
    $paginaActual = max(1, $paginaActual);
    $totalPaginas = max(1, $totalPaginas);

    // Calculamos paginas vecinas.
    $paginaAnterior = max(1, $paginaActual - 1);
    $paginaSiguiente = min($totalPaginas, $paginaActual + 1);

    // Leemos configuracion con valores por defecto simples.
    $tipo = $config['tipo'] ?? 'ajax'; // "ajax" o "link"
    $callbackJs = $config['callback_js'] ?? '';
    $urlBase = $config['url_base'] ?? '';
    $paramPagina = $config['param_pagina'] ?? 'page';
    $queryExtra = $config['query_extra'] ?? [];

    // Estado de botones.
    $anteriorDeshabilitado = $paginaActual <= 1;
    $siguienteDeshabilitado = $paginaActual >= $totalPaginas;

    // En modo enlace construimos URLs completas.
    $urlAnterior = '#';
    $urlSiguiente = '#';

    if ($tipo === 'link') {
        $queryAnterior = array_merge($queryExtra, [$paramPagina => $paginaAnterior]);
        $querySiguiente = array_merge($queryExtra, [$paramPagina => $paginaSiguiente]);
        $urlAnterior = $urlBase . '?' . http_build_query($queryAnterior);
        $urlSiguiente = $urlBase . '?' . http_build_query($querySiguiente);
    }
    ?>
    <ul class="pagination pagination-sm mb-0 justify-content-end">
        <li class="page-item <?php echo $anteriorDeshabilitado ? 'disabled' : ''; ?>">
            <?php if ($tipo === 'ajax'): ?>
                <a
                    class="page-link js-admin-ajax-page"
                    href="#"
                    data-page="<?php echo (int) $paginaAnterior; ?>"
                    <?php // ENT_QUOTES escapa comillas simples y dobles para que el atributo HTML sea seguro y no se rompa. ?>
                    data-callback="<?php echo htmlspecialchars($callbackJs, ENT_QUOTES, 'UTF-8'); ?>"
                >Anterior</a>
            <?php else: ?>
                <?php // Aqui tambien escapamos la URL dinamica para evitar HTML invalido o inyeccion en href. ?>
                <a class="page-link" href="<?php echo htmlspecialchars($urlAnterior, ENT_QUOTES, 'UTF-8'); ?>">Anterior</a>
            <?php endif; ?>
        </li>

        <li class="page-item disabled">
            <span class="page-link">Página <?php echo (int) $paginaActual; ?> de <?php echo (int) $totalPaginas; ?></span>
        </li>

        <li class="page-item <?php echo $siguienteDeshabilitado ? 'disabled' : ''; ?>">
            <?php if ($tipo === 'ajax'): ?>
                <a
                    class="page-link js-admin-ajax-page"
                    href="#"
                    data-page="<?php echo (int) $paginaSiguiente; ?>"
                    <?php // Mismo motivo: al ir dentro de un atributo HTML, escapamos con ENT_QUOTES + UTF-8. ?>
                    data-callback="<?php echo htmlspecialchars($callbackJs, ENT_QUOTES, 'UTF-8'); ?>"
                >Siguiente</a>
            <?php else: ?>
                <?php // Enlaces de paginacion seguros aunque llegue texto especial en query params. ?>
                <a class="page-link" href="<?php echo htmlspecialchars($urlSiguiente, ENT_QUOTES, 'UTF-8'); ?>">Siguiente</a>
            <?php endif; ?>
        </li>
    </ul>
    <?php
}
?>
