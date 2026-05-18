<?php
/**
 * API ENDPOINT: Obtener Pedidos Activos (Monitor)
 * * Este archivo es el núcleo del sistema de "Short Polling" de la tabla de pedidos.
 * El frontend (JS) lo consulta periódicamente para obtener la lista actualizada de 
 * pedidos 'pendientes' o 'aceptados' y redibujar la interfaz sin recargar la página.
 * * Ruta: /api/dashboard_restaurante/get_pedidos.php
 * Método esperado: GET
 */

// SEGURIDAD Y CONTROL DE ACCESO
// Verificamos la sesión activa y forzamos que solo los usuarios con rol 'restaurante' 
// puedan ejecutar este script. Previene accesos no autorizados.
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('restaurante');

// IMPORTACIÓN DE DEPENDENCIAS (Arquitectura por capas)
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_restaurante.php';

// CABECERA HTTP
// Definimos explícitamente el Content-Type para que el navegador 
// procese la respuesta directamente como un objeto JSON y no como texto plano.
header('Content-Type: application/json');

// IDENTIFICACIÓN SEGURA DEL NEGOCIO
// Obtenemos el ID del restaurante vinculado a esta sesión (Server-side).
// Nunca recibimos el ID del restaurante por parámetros GET/POST para evitar 
// vulnerabilidades.
$id_restaurante = getIdRestauranteByUsuario($conn, $_SESSION['user_id']);

// OBTENCIÓN DE DATOS Y RESPUESTA
if ($id_restaurante) {
    
    // Aplicamos el Principio DRY (Don't Repeat Yourself):
    // Reutilizamos la misma función de la capa de datos que usa el controlador 
    // principal de la vista, garantizando coherencia en la información.
    $pedidos = getPedidosMonitor($conn, $id_restaurante);
    
    // Empaquetamos los datos en JSON y confirmamos el éxito de la petición
    echo json_encode(['success' => true, 'pedidos' => $pedidos]);
    
} else {
    // Manejo de errores: Si el usuario no tiene un restaurante válido asociado
    echo json_encode(['success' => false]);
}