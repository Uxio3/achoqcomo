<?php 
// src/views/dashboard_repartidor_view.php
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="../assets/css/dashboard_repartidor_styles.css">

<div class="d-flex">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="flex-grow-1 p-4 bg-light aqc-minh-100vh">

        <!-- HEADER -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Panel de Repartidor</h2>
            <span class="badge bg-primary fs-6">Fecha: <?php echo date('d/m/Y'); ?></span>
        </div>

        <!-- RESUMEN -->
        <section id="resumen" class="mb-5">
            <div class="row g-4">

                <!-- GANANCIAS -->
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 border-start border-5 border-success">
                        <div class="card-body text-center">
                            <h5 class="text-muted">Ganancias de hoy</h5>
                            <h2 id="gananciasHoy" class="fw-bold"> €</h2>
                            <p id="pedidosHoy"> pedidos</p>
                        </div>
                    </div>
                </div>

                <!-- DISPONIBLES -->
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 border-start border-5 border-warning">
                        <div class="card-body text-center">
                            <h5 class="text-muted">Pedidos disponibles</h5>
                            <h2 id="pedidosDisponiblesCount" class="fw-bold">--</h2>
                        </div>
                    </div>
                </div>

                <!-- ESTADO -->
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 border-start border-5 border-info">
                        <div class="card-body text-center">
                            <h5 class="text-muted">Estado</h5>
                            <h2 id="estadoRepartidor" class="fw-bold"></h2>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <!-- PEDIDO ACTUAL -->
        <section class="mb-5" id="pedido-actual">
            <h4 class="mb-3">
                <i class="bi bi-bicycle text-primary"></i> Pedidos activos
            </h4>

            <div class="card shadow-sm border-0">
                <div id="pedido-actual-content" class="card-body p-4 text-center text-muted">
                    
                </div>
            </div>
        </section>

        <!-- BOLSA DE TRABAJO -->
        <section class="mb-5" id="bolsa">
            <h4 class="mb-3">
                <i class="bi bi-list-task text-warning"></i> Bolsa de trabajo
            </h4>

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    
                    <div id="bolsa-list" class="list-group">
                        <div class="text-center text-muted">
                            
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- HISTORIAL DE PEDIDOS -->
        <section class="mt-4" id="historial">
            <h4>📦 Pedidos entregados hoy</h4>
            <div class="card">
                <div class="card-body">
                    <div id="historial-list" class="list-group">
                        <div class="text-muted text-center">Cargando...</div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

<!-- JS -->
<script src="../assets/js/dashboard_repartidor.js?v=3"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>