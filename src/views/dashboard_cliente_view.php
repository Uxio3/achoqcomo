<?php 
// src/views//dashboard_cliente_view.php
include __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="/assets/css/dashboard_cliente_styles.css">

<div class="d-flex w-100">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="flex-grow-1 p-3 p-md-4 bg-light w-100 aqc-main-fill">
        
        <div class="sticky-top bg-light pt-2 pb-3 mb-4 aqc-z-1020">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center">
                    <button class="btn btn-dark d-lg-none me-3 shadow-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" title="Abrir Menú">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                    <h2 class="mb-0 fs-3 fs-md-2">Panel de Cliente</h2>
                </div>
                <span class="badge bg-primary fs-6">Fecha: <?php echo date('d/m/Y'); ?></span>
            </div>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['errores'])): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    <?php foreach ($_SESSION['errores'] as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php unset($_SESSION['errores']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <section id="resumen" class="mb-5">
            <div class="row g-3 g-md-4">

                <?php
                // Determinar el pedido actual (no entregado/cancelado) o el último si no hay activo
                // pedidosCliente es un array de pedidos que se obtiene de la función getPedidosCliente de data_clientes.php
                $estadosSecuencia = ['pendiente', 'aceptado_restaurante', 'en_camino', 'entregado'];
                $pedidoActual = null;
                foreach ($pedidosCliente as $p) {
                    $rechazado = ($p['estado_raw'] ?? '') === 'rechazado_restaurante';
                    if (!in_array($p['estado'], ['entregado', 'cancelado']) || $rechazado) {
                        $pedidoActual = $p;
                        break;
                    }
                }

                // Si no hay pedido activo/rechazado, no mostramos ninguno en curso.
                ?>

                <!-- Mostrar el estado del pedido actual, hora estimada de llegada -->
                <div class="col-md-6">
                    <div class="card shadow-sm h-100 border-0 border-start border-5 border-info">
                        <div class="card-body">
                            <h5 class="card-title text-muted mb-3">Estado del pedido</h5>
                            <?php if ($pedidoActual): ?>

                                <!-- Mostrar barra de progreso del estado del pedido -->
                                <?php
                                $estadoRaw = $pedidoActual['estado_raw'] ?? $pedidoActual['estado'];
                                $esRechazado = $estadoRaw === 'rechazado_restaurante';
                                $pos = $esRechazado ? -1 : array_search($pedidoActual['estado'], $estadosSecuencia);
                                ?>

                                    <div id="pedido-estado-progreso" class="progress mb-3 aqc-progress-h-lg">
                            <!-- Recorrer los estados y marcar los completados -->
                            <?php foreach ($estadosSecuencia as $i => $est):

                                            // Determinar clase para barra (completado o no)
                                            $active = $i <= $pos ? 'bg-info' : 'bg-light';
                                            $label = match ($est) {
                                                'pendiente' => 'Pendiente',
                                                'aceptado_restaurante' => 'Aceptado',
                                                'en_camino' => 'En camino',
                                                'entregado' => 'Entregado',
                                                default => ucfirst(str_replace('_', ' ', $est)),
                                            };
                                        ?>

                            <!-- Mostrar cada estado como una sección de la barra de progreso -->
                            <!-- Se divide el ancho entre el número de estados para que se vea proporcional -->
                            <div class="progress-bar <?php echo $active; ?> aqc-progress-step" role="progressbar" title="<?php echo $label; ?>">
                                <span class="pedido-step-label-full"><?php echo $label; ?></span>
                            </div>
                        <?php endforeach; ?>
                        </div>
                                <?php if ($esRechazado): ?>
                                    <p id="pedido-estado-texto" class="mb-2 text-danger fw-bold">Rechazado</p>
                                <?php endif; ?>
                                
                                <!-- Mostrar detalles del pedido actual -->
                                <p class="mb-0"><strong>Restaurante:</strong> <span id="pedido-restaurante"><?php echo htmlspecialchars($pedidoActual['restaurante']); ?></span></p>
                                <p class="mb-0"><strong>Total:</strong> <span id="pedido-total"><?php echo number_format($pedidoActual['total'], 2, ',', '.'); ?>€</span></p>
                            <?php else: ?>
                                <p id="pedido-estado-sin-activo" class="text-muted">No tienes pedidos activos.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card shadow-sm h-100 border-0 border-start border-5 border-primary">
                        <div class="card-body text-center">
                            <h5 class="card-title text-muted mb-3">Hora estimada de entrega</h5>
                            
                            <!-- Mostrar la hora estimada de llegada si hay un pedido activo, o mensaje si no hay pedido activo -->
                            <?php if ($horaEstimadaDeLlegada): ?>
                                <?php
                                    $horaFormateada = null;
                                    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $horaEstimadaDeLlegada);
                                    if ($dt) {
                                        $horaFormateada = $dt->format('H:i');
                                    } else {
                                        // fallback si viene en otro formato
                                        $dt = date_create($horaEstimadaDeLlegada);
                                        $horaFormateada = $dt ? $dt->format('H:i') : $horaEstimadaDeLlegada;
                                    }
                                ?>
                                <h2 id="hora-estimada-texto" class="fw-bold"><?php echo htmlspecialchars($horaFormateada); ?></h2>
                            <?php else: ?>
                                <p id="hora-estimada-texto" class="text-muted">Sin pedido activo u hora estimada disponible</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
        </section>

        <section class="mb-5" id="pedido-actual-detalle">
            <h4 class="mb-3"><i class="bi bi-bag-check text-primary"></i> Pedido actual</h4>
            <div class="card shadow-sm border-0">
                <div id="pedido-actual-detalle-content" class="card-body p-3 p-md-4">
                    <?php if (!empty($pedidoActualDetalle)): ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 gap-md-3 mb-3">
                            <div>
                                <p class="mb-1"><strong>Pedido:</strong> #<?php echo (int) $pedidoActualDetalle['id']; ?></p>
                                <p class="mb-0"><strong>Restaurante:</strong> <?php echo htmlspecialchars($pedidoActualDetalle['restaurante']); ?></p>
                            </div>
                            <div class="text-md-end">
                                <span class="badge bg-secondary"><?php echo ucfirst(str_replace('_', ' ', $pedidoActualDetalle['estado_label'])); ?></span>
                                <p class="mb-0 mt-1"><strong>Total:</strong> <?php echo number_format((float) $pedidoActualDetalle['total'], 2, ',', '.'); ?>€</p>
                            </div>
                        </div>

                        <?php if (!empty($pedidoActualDetalle['lineas'])): ?>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <th class="text-center">Cantidad</th>
                                            <th class="text-end">Precio</th>
                                            <th class="text-end">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pedidoActualDetalle['lineas'] as $linea): ?>
                                            <?php $subtotal = (float) $linea['cantidad'] * (float) $linea['precio_unitario']; ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($linea['producto']); ?></td>
                                                <td class="text-center"><?php echo (int) $linea['cantidad']; ?></td>
                                                <td class="text-end"><?php echo number_format((float) $linea['precio_unitario'], 2, ',', '.'); ?>€</td>
                                                <td class="text-end"><?php echo number_format($subtotal, 2, ',', '.'); ?>€</td>
                                            </tr>
                                        <?php endforeach; ?>
                                            <tr>
                                                <td>Coste de envío</td>
                                                <td class="text-center">1</td>
                                                <td class="text-end"><?php echo number_format(2.99, 2, ',', '.'); ?>€</td>
                                                <td class="text-end"><?php echo number_format(2.99, 2, ',', '.'); ?>€</td>
                                            </tr>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-0">Este pedido no tiene líneas disponibles.</p>
                        <?php endif; ?>

                        <?php if (!empty($pedidoActualDetalle['puede_cancelar'])): ?>
                            <form action="../api/dashboard_cliente/cancelar_pedido.php" method="POST" class="mt-3">
                                <input type="hidden" name="pedido_id" value="<?php echo (int) $pedidoActualDetalle['id']; ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Cancelar pedido</button>
                            </form>
                        <?php else: ?>
                            <p class="text-muted mb-0 mt-2">Ya no puedes cancelar este pedido porque el restaurante lo ha aceptado o está en proceso.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center p-5 text-muted">
                            <p class="mb-0">No hay un pedido activo en este momento.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="mb-5" id="historial">
            <h4 class="mb-3"><i class="bi bi-receipt text-warning"></i> Historial de Pedidos</h4>
            <div class="card shadow-sm border-0">
                <div class="card-body p-3 p-md-4">
                    <!-- Mostrar el historial de pedidos (últimos 5) con restaurante, estado y total -->
                    <?php if (!empty($historialPedidos)): ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($historialPedidos as $h): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2 gap-md-3">
                                    <div>
                                        <!-- Mostrar el ID del pedido y el nombre del restaurante -->
                                        #<?php echo $h['id']; ?>
                                        - <?php echo htmlspecialchars($h['restaurante']); ?>
                                    </div>
                                    <!-- Mostrar el estado del pedido y el total formateado, con botón para repetir pedido -->
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="badge bg-secondary"><?php echo ucfirst($h['estado']); ?></span>
                                        <span><?php echo number_format($h['total'], 2, ',', '.'); ?>€</span>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary js-repetir-y-enviar"
                                            data-pedido-id="<?php echo (int)$h['id']; ?>"
                                        >
                                            Repetir pedido
                                        </button>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="text-center p-5 text-muted">
                            <p class="mb-0">Aún no hay pedidos completados.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

         <section id="mis-datos" class="mb-5">
            <h4 class="mb-3"><i class="bi bi-person-lines-fill text-info"></i> Mis Datos</h4>
            <div class="card shadow-sm border-0">
                <div class="card-body p-3 p-md-4">
                    <!-- Formulario para modificar datos de la cuenta del cliente (nombre, email, teléfono, dirección, contraseña) -->
                    <form action="../api/dashboard_cliente/actualizar_cuenta.php" method="POST">
                        <div class="row g-3 g-md-4">
                            <div class="col-md-6">
                                <label for="nombre_completo" class="form-label">Nombre completo</label>
                                <input type="text" class="form-control" id="nombre_completo" name="nombre_completo" value="<?php echo htmlspecialchars($datosUsuario['nombre_completo'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($datosUsuario['email'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="tlf" class="form-label">Teléfono</label>
                                <input
                                    type="tel"
                                    class="form-control"
                                    id="tlf"
                                    name="tlf"
                                    value="<?php echo htmlspecialchars($datosUsuario['tlf'] ?? ''); ?>"
                                    required
                                    pattern="[0-9+\-\s]{9,20}"
                                    title="Formato de teléfono no válido (usa 9-20 caracteres: números, espacios, + y -)"
                                    minlength="9"
                                    maxlength="20"
                                >
                            </div>
                            <div class="col-md-6">
                                <label for="direccion" class="form-label">Dirección habitual</label>
                                <input type="text" class="form-control" id="direccion" name="direccion" value="<?php echo htmlspecialchars($datosUsuario['direccion'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="nueva_password" class="form-label">Nueva contraseña (opcional)</label>
                                <input type="password" class="form-control" id="nueva_password" name="nueva_password">
                            </div>
                            <div class="col-md-6">
                                <label for="confirmar_password" class="form-label">Confirmar nueva contraseña</label>
                                <input type="password" class="form-control" id="confirmar_password" name="confirmar_password">
                            </div>
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">Actualizar cuenta</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

    </main>
</div>

<!-- Confirmar repetir pedido -->
<div class="modal fade" id="modalConfirmRepetirPedido" tabindex="-1" aria-labelledby="tituloConfirmRepetirPedido" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white" id="modalConfirmRepetirPedidoHeader">
                <h5 class="modal-title" id="tituloConfirmRepetirPedido"><i class="bi bi-arrow-repeat me-2"></i> Repetir pedido</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body fs-5 text-center py-4">
                <span id="text-confirm-repetir-pedido"></span>
                <input type="hidden" id="repetirPedidoId" value="">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btn-confirm-repetir-pedido">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<!-- Errores y avisos de repetir pedido -->
<div class="modal fade" id="modalMensajeCliente" tabindex="-1" aria-labelledby="tituloModalMensajeCliente" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" id="modalMensajeClienteHeader">
                <h5 class="modal-title" id="tituloModalMensajeCliente">Aviso</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="modalMensajeClienteTexto"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Aceptar</button>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/dashboard_cliente.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>