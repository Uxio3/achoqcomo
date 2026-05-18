<!--Codifiquen perrus-->
<?php
    session_start();
    require_once('../src/includes/header.php');
    $heroTitle = (string) ($siteSettings['hero_title'] ?? 'Acho, qué hambre... ¡Acho Q Como lo soluciona!');
    $heroSubtitle = (string) ($siteSettings['hero_subtitle'] ?? 'De tu restaurante a tu puerta, sin moverte del sofá.');

    $decorarTextoHero = static function (string $texto): string {
        $textoSeguro = htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');

        // Resaltamos la marca completa con hover (sin forzar color fijo).
        $textoDecorado = preg_replace('/Acho Q Como/u', '<span class="aqc-marca-destacada">$0</span>', $textoSeguro) ?? $textoSeguro;

        // Aplicamos el mismo hover a la primera palabra "Acho".
        $textoDecorado = preg_replace('/\bAcho\b/u', '<span class="aqc-palabra-hover">$0</span>', $textoDecorado, 1) ?? $textoDecorado;

        // Aplicamos el mismo hover a la primera aparición de "hambre".
        $textoDecorado = preg_replace('/hambre/u', '<span class="aqc-palabra-hover">$0</span>', $textoDecorado, 1) ?? $textoDecorado;

        // Aplicamos el mismo hover a la primera aparición de "soluciona".
        $textoDecorado = preg_replace('/soluciona/u', '<span class="aqc-palabra-hover">$0</span>', $textoDecorado, 1) ?? $textoDecorado;

        return $textoDecorado;
    };

    $heroTitleDecorado = $decorarTextoHero($heroTitle);
    $heroSubtitleDecorado = $decorarTextoHero($heroSubtitle);
?>
<section class="bg-dark text-light p-5 text-center text-sm-start">
    <div class="container">
        <div class="d-sm-flex align-items-center justify-content-between">
            <img class="img-fluid logo-redondo d-none d-md-block mx-4" src="./assets/img/logo.jpg" alt="logo">
            <div>
                <h1 class="aqc-hero-title"><?php echo $heroTitleDecorado; ?></h1>
                <p class="lead my-4 aqc-hero-subtitle"><?php echo $heroSubtitleDecorado; ?></p>
            </div>
        </div>
    </div>
</section>



<!-- Contenedor principal: Filtros + Cards -->
    <section class="container pt-5 pb-5 aqc-home-section">
        <div class="row g-4">

            <!-- TODO: Agregar funcionalidad de la columna de filtros-->
            <!-- Columna izquierda: Filtros -->
            <div class="col-md-3 col-lg-3">
                <div class="card shadow-sm sticky-top aqc-filtros-card aqc-sticky-top-20">
                    <div class="card-body">
                        <h5 class="card-title mb-4 aqc-filtros-title">FILTROS</h5>

                        <!-- Filtro de Disponibilidad -->
                        <div class="mb-4">
                            <h6 class="fw-bold mb-3">Disponibilidad</h6>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="filtro-disponibilidad"
                                    id="disponibilidad-abiertos" value="abiertos" checked>
                                <label class="form-check-label" for="disponibilidad-abiertos">
                                    Abiertos
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="filtro-disponibilidad"
                                    id="disponibilidad-todos" value="todos">
                                <label class="form-check-label" for="disponibilidad-todos">
                                    Todos
                                </label>
                            </div>
                        </div>

                        <!-- Filtro de Tipo de restaurante -->
                        <div class="mb-4">
                            <h6 class="fw-bold mb-3">Tipos</h6>
                            <div id="filtro-categorias-container">
                                <!-- Aquí se insertarán dinámicamente las categorías -->
                            </div>
                        </div>

                        <!-- Botón limpiar filtros -->
                        <button type="button" class="btn btn-outline-secondary w-100" id="btn-limpiar-filtros">
                            Limpiar Filtros
                        </button>
                    </div>
                </div>
            </div>

            <!-- Columna derecha: Cards de restaurantes -->
            <div class="col-md-9 col-lg-9">
                <!-- Barra de búsqueda, solo ocupa el ancho de las cards -->
                <div class="input-group mb-4 aqc-buscador-wrap">
                    <input type="search" id="busqueda-restaurantes" class="form-control"
                        placeholder="Buscar restaurante por nombre..." aria-label="Buscar restaurante" value="">
                    <button type="button" id="btn-buscar" class="btn btn-primary">
                        Buscar
                    </button>
                </div>

                <div id="restaurantes-container" class="row g-4 aqc-restaurantes-grid aqc-minh-50vh">

                    <!-- Card 1: Pizzería Margherita 
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm">
                            <div class="position-relative">
                                <img src="./assets/img/cheespa_logo.jpg" class="card-img-top" alt="Pizzería Margherita"
                                    class="aqc-rest-card-img">
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">María González - Pizzería Margherita</h5>
                                <p class="card-text flex-grow-1 aqc-minh-60">
                                    Especialidad: Pizzas
                                </p>
                                <div class="mt-auto">
                                    <span class="badge bg-success">
                                        Abierto
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>-->
                </div>
            </div>

        </div>
    </section>


<?php

    require_once('../src/includes/footer.php');
    
?>