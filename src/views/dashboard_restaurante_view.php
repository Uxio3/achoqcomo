<?php 
/**
 * VISTA: Dashboard del Restaurante
 * Este archivo es puramente visual (Capa de Presentación).
 * No ejecuta consultas SQL ni lógica de negocio compleja. Se limita a 
 * "imprimir" las variables que le ha pasado el Controlador mediante 
 * estructuras de control básicas (if, foreach).
 */

// src/views/dashboard_restaurante_view.php
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex w-100">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="flex-grow-1 p-3 p-md-4 bg-light w-100 aqc-main-fill">
        
        <div class="sticky-top bg-light pt-2 pb-3 mb-4 aqc-z-1020">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center">
                    
                    <button class="btn btn-dark d-lg-none me-3 shadow-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" title="Abrir Menú">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                    
                    <h2 class="mb-0 fs-3 fs-md-2">Panel de mi Restaurante</h2>
                </div>
                
                <span class="badge bg-primary fs-6">Fecha: <?php echo date('d/m/Y'); ?></span>
            </div>
        </div>

        <section id="resumen" class="mb-5">
            <div class="row g-4">
                
                <div class="col-md-4">
                    <div id="card-estado-local" class="card shadow-sm h-100 border-0 border-start border-5 <?php echo $estadoLocal === 'abierto' ? 'border-success' : 'border-danger'; ?>">
                        <div class="card-body d-flex flex-column justify-content-center align-items-center text-center">
                            <h5 class="card-title text-muted mb-3">Estado del Local</h5>
                            
                            <h2 id="texto-estado" class="mb-3 <?php echo $estadoLocal === 'abierto' ? 'text-success' : 'text-danger'; ?>">
                                <i class="bi <?php echo $estadoLocal === 'abierto' ? 'bi-door-open-fill' : 'bi-door-closed-fill'; ?>"></i> 
                                <?php echo strtoupper($estadoLocal); ?>
                            </h2>
                            
                            <button
                                id="btn-toggle-estado"
                                class="btn btn-sm <?php echo $estadoLocal === 'abierto' ? 'btn-outline-danger' : 'btn-outline-success'; ?> <?php echo $servicioGlobalActivo ? '' : 'disabled'; ?>"
                                data-estado="<?php echo $estadoLocal; ?>"
                                data-service-enabled="<?php echo $servicioGlobalActivo ? '1' : '0'; ?>"
                                aria-disabled="<?php echo $servicioGlobalActivo ? 'false' : 'true'; ?>"
                            >
                                <i class="bi <?php echo $estadoLocal === 'abierto' ? 'bi-lock-fill' : 'bi-unlock-fill'; ?>"></i> 
                                <?php echo $estadoLocal === 'abierto' ? 'Cerrar local' : 'Abrir local'; ?>
                            </button>
                            <small id="servicio-global-nota" class="d-block mt-2 <?php echo $servicioGlobalActivo ? 'text-muted' : 'text-danger'; ?>">
                                <?php echo $servicioGlobalActivo ? 'Servicio global disponible.' : 'Servicio global pausado por administración.'; ?>
                            </small>
                            
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm h-100 border-0 border-start border-5 border-primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="card-title text-muted">Ingresos de Hoy</h5>
                                    <h2 class="mb-0 fw-bold"><?php echo number_format($ingresosHoy, 2, ',', '.'); ?> €</h2>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded-circle text-primary">
                                    <i class="bi bi-cash-coin fs-1"></i>
                                </div>
                            </div>
                            <p class="text-muted mt-3 mb-0 fs-6">Solo pedidos entregados</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm h-100 border-0 border-start border-5 border-warning">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="card-title text-muted">Plato más vendido</h5>
                                    <?php if ($platoEstrella): ?>
                                        <h4 class="mb-0 fw-bold"><?php echo htmlspecialchars($platoEstrella['nombre']); ?></h4>
                                    <?php else: ?>
                                        <h4 class="mb-0 text-muted">Sin datos aún</h4>
                                    <?php endif; ?>
                                </div>
                                <div class="bg-warning bg-opacity-10 p-3 rounded-circle text-warning">
                                    <i class="bi bi-star-fill fs-1"></i>
                                </div>
                            </div>
                            <?php if ($platoEstrella): ?>
                                <p class="text-muted mt-3 mb-0 fs-6">
                                    <span class="fw-bold text-dark"><?php echo $platoEstrella['total_vendido']; ?></span> unidades servidas
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
        </section>

        <section id="monitor-pedidos" class="mb-5">
            <h4 class="mb-3"><i class="bi bi-bell-fill text-danger"></i> Monitor de Pedidos en curso</h4>
            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th># Pedido</th>
                                    <th>Cliente</th>
                                    <th>Total</th>
                                    <th>Estado</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-pedidos">
                                <?php if (empty($pedidosActivos)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center p-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                                            No hay pedidos nuevos en este momento.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($pedidosActivos as $pedido): ?>
                                        <tr>
                                            <td class="fw-bold">
                                                #<?php 
                                                // Rellena el ID con '0' a la izquierda hasta alcanzar 5 cifras (ej: 14 -> 00014) para que la tabla quede alineada
                                                echo str_pad($pedido['id'], 5, '0', STR_PAD_LEFT); 
                                                ?>
                                            </td>
                                            <td><i class="bi bi-person-circle me-2"></i> <?php echo htmlspecialchars($pedido['cliente']); ?></td>
                                            <td class="fw-bold text-success"><?php echo number_format($pedido['total'], 2, ',', '.'); ?> €</td>
                                            <td>
                                                <?php if ($pedido['estado'] === 'pendiente'): ?>
                                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Nuevo</span>
                                                <?php elseif ($pedido['estado'] === 'aceptado_restaurante'): ?>
                                                    <span class="badge bg-info text-dark"><i class="bi bi-fire"></i> En Cocina</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <?php if ($pedido['estado'] === 'pendiente'): ?>
                                                    <button class="btn btn-success btn-sm btn-update-pedido shadow-sm me-1" data-id="<?php echo $pedido['id']; ?>" data-estado="aceptado_restaurante">
                                                        <i class="bi bi-check-lg"></i> Aceptar
                                                    </button>
                                                    <button class="btn btn-danger btn-sm btn-update-pedido shadow-sm" data-id="<?php echo $pedido['id']; ?>" data-estado="rechazado_restaurante">
                                                        <i class="bi bi-x-lg"></i> Rechazar
                                                    </button>
                                                <?php elseif ($pedido['estado'] === 'aceptado_restaurante'): ?>
                                                    <button class="btn btn-primary btn-sm btn-update-pedido shadow-sm" data-id="<?php echo $pedido['id']; ?>" data-estado="preparado_restaurante">
                                                        <i class="bi bi-box-seam"></i> ¡Listo!
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <section id="mi-carta" class="mb-5 pt-3">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0"><i class="bi bi-card-list text-success"></i> Mi Carta / Stock</h4>
                <button class="btn btn-success btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAddPlato">
                    <i class="bi bi-plus-lg"></i> Añadir Plato
                </button>
            </div>
            
            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Plato</th>
                                    <th>Categoría</th>
                                    <th>Precio</th>
                                    <th class="text-center">Disponible</th>
                                    <th class="text-end text-nowrap">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($miCarta)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center p-5 text-muted">
                                            <i class="bi bi-egg-fried fs-1 d-block mb-3"></i>
                                            Aún no tienes platos en tu carta.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($miCarta as $plato): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <!-- Imagen del plato -->
                                                    <img src="<?php echo htmlspecialchars($plato['imagen'] ?? '/assets/img/logo.jpg'); ?>"
                                                        alt="Foto plato"
                                                        class="rounded shadow-sm me-3"
                                                        style="width: 55px; height: 55px; object-fit: cover;">

                                                    <div>
                                                        <div class="fw-bold"><?php echo htmlspecialchars($plato['nombre']); ?></div>
                                                        <small class="text-muted text-truncate d-inline-block aqc-maxw-250">
                                                            <?php echo htmlspecialchars($plato['descripcion'] ?? 'Sin descripción'); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">
                                                    <?php echo htmlspecialchars($plato['categoria'] ?? 'Sin categoría'); ?>
                                                </span>
                                            </td>
                                            <td class="fw-bold"><?php echo number_format($plato['precio'], 2, ',', '.'); ?> €</td>
                                            
                                            <td class="text-center">
                                                <div class="form-check form-switch d-inline-block fs-5 mb-0">
                                                    <input class="form-check-input toggle-stock" type="checkbox" role="switch" 
                                                        data-id="<?php echo $plato['id']; ?>"
                                                        <?php echo $plato['disponible'] ? 'checked' : ''; ?>
                                                        title="<?php echo $plato['disponible'] ? 'En stock' : 'Agotado'; ?>">
                                                </div>
                                            </td>
                                            
                                            <td class="text-end text-nowrap">
                                                <button class="btn btn-outline-primary btn-sm me-1 btn-edit-plato" 
                                                    data-id="<?php echo $plato['id']; ?>"
                                                    data-nombre="<?php echo htmlspecialchars($plato['nombre']); ?>"
                                                    data-categoria="<?php echo $plato['id_categoria']; ?>"
                                                    data-descripcion="<?php echo htmlspecialchars($plato['descripcion'] ?? ''); ?>"
                                                    data-precio="<?php echo $plato['precio']; ?>"
                                                    title="Editar plato"><i class="bi bi-pencil"></i></button>
                                                    
                                                <button class="btn btn-outline-danger btn-sm btn-delete-plato" 
                                                    data-id="<?php echo $plato['id']; ?>"
                                                    title="Eliminar plato"><i class="bi bi-trash"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <section id="mis-pagos" class="mb-5 pt-3">
            <h4 class="mb-3"><i class="bi bi-wallet2 text-primary"></i> Mis Pagos y Liquidaciones</h4>
            <div class="card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-start">Periodo</th>
                                    <th>Nº Pedidos</th>
                                    <th>Total Generado</th>
                                    <th>Comisión App</th>
                                    <th>Neto a Ingresar</th>
                                    <th class="text-end">Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($misPagos)): ?>
                                    <tr>
                                        <td colspan="6" class="p-5 text-muted">
                                            <i class="bi bi-receipt fs-1 d-block mb-3"></i>
                                            Aún no hay liquidaciones generadas para tu restaurante.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php 
                                    // Utilidad de presentación: Mapeamos el índice numérico del mes a su nombre en español
                                    $nombresMeses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
                                    
                                    foreach ($misPagos as $pago): 
                                        // Lógica de Presentación: Calculamos el neto al vuelo para no almacenar datos redundantes en BD
                                        $neto = $pago['total_pagado'] - $pago['comision_total'];
                                    ?>
                                        <tr>
                                            <td class="text-start fw-bold">
                                                <i class="bi bi-calendar3 me-2 text-muted"></i>
                                                <?php echo $nombresMeses[$pago['mes']] . ' ' . $pago['año']; ?>
                                            </td>
                                            <td><?php echo $pago['total_pedidos']; ?></td>
                                            <td><?php echo number_format($pago['total_pagado'], 2, ',', '.'); ?> €</td>
                                            <td class="text-danger">-<?php echo number_format($pago['comision_total'], 2, ',', '.'); ?> €</td>
                                            <td class="fw-bold text-success"><?php echo number_format($neto, 2, ',', '.'); ?> €</td>
                                            <td class="text-end">
                                                <?php if ($pago['estado'] === 'pagada'): ?>
                                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Pagada</span>
                                                    <?php if($pago['fecha_pago']): ?>
                                                        <div class="text-muted mt-1 aqc-text-xs">el <?php echo date('d/m/Y', strtotime($pago['fecha_pago'])); ?></div>
                                                    <?php endif; ?>
                                                <?php elseif ($pago['estado'] === 'pendiente'): ?>
                                                    <span class="badge bg-warning text-dark"><i class="bi bi-clock"></i> Pendiente</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Cancelada</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <section id="mis-datos" class="mb-5 pt-3">
            <h4 class="mb-3"><i class="bi bi-gear-fill text-secondary"></i> Configuración del Local</h4>
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <form id="form-perfil-restaurante" enctype="multipart/form-data">
                        <div class="row g-3">
                            <div class="col-12 d-flex align-items-center mb-3 bg-light p-3 rounded">
                                <div class="me-4">
                                    <img id="preview-logo" src="<?php echo htmlspecialchars($miPerfil['logo'] ?: '/assets/img/default-logo.png'); ?>" alt="Logo actual" class="img-thumbnail shadow-sm aqc-thumb-100">
                                </div>
                                <div class="flex-grow-1">
                                    <label for="perfilLogo" class="form-label fw-bold">Logo del Restaurante</label>
                                    <input type="file" class="form-control" id="perfilLogo" name="logo" accept="image/png, image/jpeg, image/webp">
                                    <small class="text-muted">Formatos recomendados: JPG, PNG o WEBP. Tamaño ideal 500x500px.</small>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="perfilNombre" class="form-label">Nombre del Restaurante *</label>
                                <input type="text" class="form-control" id="perfilNombre" name="nombre_restaurante" value="<?php echo htmlspecialchars($miPerfil['nombre_restaurante'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="perfilTlf" class="form-label">Teléfono de contacto</label>
                                <input type="text" class="form-control" id="perfilTlf" name="tlf" value="<?php echo htmlspecialchars($miPerfil['tlf'] ?? ''); ?>">
                            </div>
                            <div class="col-12">
                                <label for="perfilDireccion" class="form-label">Dirección del Local *</label>
                                <input type="text" class="form-control" id="perfilDireccion" name="direccion" value="<?php echo htmlspecialchars($miPerfil['direccion'] ?? ''); ?>" required>
                            </div>
                            <div class="col-12">
                                <label for="perfilDesc" class="form-label">Descripción (Aparecerá a los clientes)</label>
                                <textarea class="form-control" id="perfilDesc" name="descripcion" rows="3"><?php echo htmlspecialchars($miPerfil['descripcion'] ?? ''); ?></textarea>
                            </div>
                            <div class="col-12 text-end mt-4">
                                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save"></i> Guardar Cambios</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>

<div class="modal fade" id="modalAddPlato" tabindex="-1" aria-labelledby="modalAddPlatoLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title aqc-modal-title-white" id="modalAddPlatoLabel"><i class="bi bi-plus-circle me-2"></i>Añadir Nuevo Plato</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="form-add-plato" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nombrePlato" class="form-label">Nombre del plato *</label>
                        <input type="text" class="form-control" id="nombrePlato" name="nombre" required>
                    </div>
                    <div class="mb-3">
                        <label for="catPlato" class="form-label">Categoría *</label>
                        <select class="form-select" id="catPlato" name="id_categoria" required>
                            <option value="">Selecciona una categoría...</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nombre']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="descPlato" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descPlato" name="descripcion" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="imgPlato" class="form-label">Imagen del plato</label>
                        <input class="form-control" type="file" id="imgPlato" name="imagen" accept="image/png, image/jpeg, image/webp">
                        <small class="text-muted">Si no subes nada, se pondrá una imagen por defecto.</small>
                    </div>
                    <div class="mb-3">
                        <label for="precioPlato" class="form-label">Precio (€) *</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="precioPlato" name="precio" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Guardar Plato</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditPlato" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title aqc-modal-title-white"><i class="bi bi-pencil-square me-2"></i>Editar Plato</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="form-edit-plato">
                <div class="modal-body">
                    <input type="hidden" id="editIdPlato" name="id_producto">
                    
                    <div class="mb-3">
                        <label class="form-label">Nombre del plato *</label>
                        <input type="text" class="form-control" id="editNombrePlato" name="nombre" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Categoría *</label>
                        <select class="form-select" id="editCatPlato" name="id_categoria" required>
                            <option value="">Selecciona una categoría...</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nombre']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" id="editDescPlato" rows="2" name="descripcion"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Imagen del plato</label>
                        <input class="form-control" type="file" id="editImgPlato" name="imagen" accept="image/png, image/jpeg, image/webp">
                        <small class="text-muted">Si no seleccionas un archivo nuevo, se mantendrá la imagen actual.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Precio (€) *</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="editPrecioPlato" name="precio" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="restauranteActionToast" class="toast align-items-center text-bg-danger border-0" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="2600" data-bs-autohide="true">
        <div class="d-flex">
            <div id="restauranteActionToastBody" class="toast-body">Acho Q Como aún no está disponible.</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
        </div>
    </div>
</div>

<div class="modal fade" id="modalConfirmDelete" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title aqc-modal-title-white"><i class="bi bi-exclamation-triangle-fill me-2"></i>Confirmar Eliminación</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                ¿Estás seguro de que quieres eliminar este plato? <strong>Esta acción no se puede deshacer.</strong>
                <input type="hidden" id="deleteIdPlato">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="btn-confirm-delete">Sí, eliminar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalConfirmOrder" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white" id="modalConfirmOrderHeader">
                <h5 class="modal-title"><i class="bi bi-question-circle-fill me-2"></i>Confirmar Acción</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body fs-5 text-center py-4">
                <span id="text-confirm-order"></span>
                <input type="hidden" id="orderId">
                <input type="hidden" id="orderNewState">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btn-confirm-order">Confirmar</button>
            </div>
        </div>
    </div>
</div>

<!-- CONTENEDOR DE TOASTS PARA NOTIFICACIONES PROFESIONALES -->
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;">
    <div id="appToast" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body fs-6" id="toastMessage">
                <!-- El mensaje dinámico irá aquí -->
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<script src="/assets/js/dashboard_restaurante.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>