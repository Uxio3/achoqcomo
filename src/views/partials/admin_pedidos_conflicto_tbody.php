<?php
/**
 * Partial: admin_pedidos_conflicto_tbody
 * Propósito:
 * - Renderizar únicamente el <tbody> de la tabla "Pedidos en conflicto".
 * - Permitir recarga parcial por AJAX sin volver a renderizar toda la vista.
 * Alcance:
 * - Requiere $pedidosConflicto (array) preparado por controlador/API.
 */
if (empty($pedidosConflicto)): ?>
    <!-- Estado vacío cuando no hay elementos en la cola de conflicto -->
    <tr>
        <td colspan="9" class="text-center text-muted p-5">No hay pedidos en conflicto.</td>
    </tr>
<?php else: ?>
    <!-- Cada fila representa un pedido y sus acciones de incidencia/estado -->
    <?php foreach ($pedidosConflicto as $pedido): ?>
        <tr>
            <!-- Datos base del pedido -->
            <td>#<?php echo (int) $pedido['id']; ?></td>
            <td><?php echo date('d/m/Y H:i', strtotime($pedido['fecha_creacion'])); ?></td>
            <td><?php echo htmlspecialchars($pedido['cliente']); ?></td>
            <td><?php echo htmlspecialchars($pedido['nombre_restaurante']); ?></td>
            <td><?php echo number_format((float) $pedido['total'], 2, ',', '.'); ?> €</td>
            <td>
                <!-- Estado visual del pedido dentro del flujo de conflicto -->
                <?php if ($pedido['estado'] === 'en_revision_admin'): ?>
                    <span class="badge bg-warning text-dark js-pedido-estado">En revisión</span>
                <?php else: ?>
                    <span class="badge bg-danger js-pedido-estado">Cancelado</span>
                <?php endif; ?>
            </td>
            <td>
                <!-- Select vinculado al form de incidencia mediante atributo form -->
                <select form="form-incidencia-<?php echo (int) $pedido['id']; ?>" name="estado_incidencia" class="form-select form-select-sm js-incidencia-select admin-w-140">
                    <option value="abierta" <?php echo ($pedido['estado_incidencia'] ?? 'abierta') === 'abierta' ? 'selected' : ''; ?>>Abierta</option>
                    <option value="en_proceso" <?php echo ($pedido['estado_incidencia'] ?? '') === 'en_proceso' ? 'selected' : ''; ?>>En proceso</option>
                    <option value="resuelta" <?php echo ($pedido['estado_incidencia'] ?? '') === 'resuelta' ? 'selected' : ''; ?>>Resuelta</option>
                </select>
            </td>
            <td>
                <!-- Nota administrativa libre para seguimiento del caso -->
                <input form="form-incidencia-<?php echo (int) $pedido['id']; ?>" type="text" name="nota_incidencia" class="form-control form-control-sm js-incidencia-nota" placeholder="Escribe una nota..." value="<?php echo htmlspecialchars($pedido['nota_admin'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            </td>
            <td class="text-end">
                <!-- Form principal para guardar estado y nota de incidencia -->
                <form id="form-incidencia-<?php echo (int) $pedido['id']; ?>" method="POST" action="/api/dashboard_admin/update_pedido_conflicto.php" class="d-inline js-admin-async-form" data-form-type="incidencia">
                    <input type="hidden" name="id_pedido" value="<?php echo (int) $pedido['id']; ?>">
                    <button type="submit" class="btn btn-sm btn-outline-primary me-1 admin-btn-w-150">Guardar incidencia</button>
                </form>
                <!-- Form secundario para cambiar estado operativo del pedido -->
                <form method="POST" action="/api/dashboard_admin/update_pedido_conflicto.php" class="d-inline js-admin-async-form mt-1" data-form-type="pedido">
                    <input type="hidden" name="id_pedido" value="<?php echo (int) $pedido['id']; ?>">
                    <?php if ($pedido['estado'] === 'en_revision_admin'): ?>
                        <input type="hidden" name="nuevo_estado" value="cancelado">
                        <button type="submit" class="btn btn-sm btn-outline-danger js-pedido-btn admin-btn-w-150">Cancelar pedido</button>
                    <?php else: ?>
                        <input type="hidden" name="nuevo_estado" value="en_revision_admin">
                        <button type="submit" class="btn btn-sm btn-outline-warning js-pedido-btn admin-btn-w-150">Reabrir pedido</button>
                    <?php endif; ?>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
<?php endif; ?>
