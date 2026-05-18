<?php
/**
 * API ENDPOINT: Notificaciones de Pedidos (Short Polling)
 * * Este archivo está diseñado para ser consultado repetidamente (ej. cada 15 seg)
 * por el frontend (AJAX) para detectar nuevos pedidos entrantes en tiempo real.
 * * Al ser una petición de alta frecuencia, la lógica y la consulta SQL (COUNT) 
 * están optimizadas para consumir los mínimos recursos posibles del servidor.
 * * Ruta: /api/dashboard_restaurante/get_notificaciones.php
 * Método esperado: GET / POST
 */

// SEGURIDAD Y AUTENTICACIÓN
// Bloqueamos el acceso a cualquier petición que no provenga de un restaurante logueado.
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('restaurante');

// DEPENDENCIAS
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_restaurante.php';

// CONFIGURACIÓN DE RESPUESTA
// Preparamos la cabecera para que Javascript interprete correctamente la respuesta nativa.
header('Content-Type: application/json');

// RESOLUCIÓN DE IDENTIDAD (Ciberseguridad)
// IMPORTANTE: No pedimos el id_restaurante por GET/POST, lo deducimos de forma segura
// desde la variable $_SESSION global del servidor. Esto evita ataques de suplantación
// donde un Restaurante A podría intentar consultar las métricas del Restaurante B.
$id_restaurante = getIdRestauranteByUsuario($conn, $_SESSION['user_id']);

// EJECUCIÓN LIGERA
if ($id_restaurante) {
    // Realizamos una consulta ágil (COUNT) en lugar de traernos todos los datos de los pedidos
    $numPendientes = countPedidosPendientes($conn, $id_restaurante);
    
    // Devolvemos el conteo exacto para que el frontend actualice el "Badge" (la bolita roja)
    echo json_encode(['success' => true, 'pendientes' => $numPendientes]);
} else {
    // Fallback: Si el usuario es rol 'restaurante' pero no tiene un local asignado en la BD
    echo json_encode(['success' => false]);
}