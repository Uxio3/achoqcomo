<?php
/**
 * API ENDPOINT: Alternar Disponibilidad de Plato (Stock)
 * * Este archivo procesa una petición POST asíncrona (AJAX) para activar 
 * o desactivar la visibilidad de un plato en el menú del cliente (En stock / Agotado).
 * * Ruta: /api/toggle_plato.php
 * Método esperado: POST
 */

// SEGURIDAD Y CONTROL DE ACCESO (RBAC)
// Restringimos el acceso al endpoint exclusivamente a usuarios autenticados
// que tengan el rol de 'restaurante'.
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('restaurante');

// DEPENDENCIAS
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_restaurante.php';

// Definimos la cabecera HTTP para que el navegador interprete la respuesta como JSON puro
header('Content-Type: application/json');

// PROCESAMIENTO DE LA PETICIÓN POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Capturamos el flujo de entrada (input stream) porque los datos vienen 
    // codificados como JSON en el Body del fetch(), no como un formulario tradicional.
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    // EXTRACCIÓN Y TYPE CASTING (Sanitización)
    $id_producto = $data['id_producto'] ?? null;
    
    // Convertimos explícitamente a entero (int). Esto asegura que a la base de datos
    // siempre llegará un número (generalmente 1 para true, 0 para false), 
    // neutralizando cualquier intento de inyección de texto.
    $disponible = isset($data['disponible']) ? (int)$data['disponible'] : null;

    // RESOLUCIÓN DE IDENTIDAD
    // Extraemos el restaurante de la sesión del servidor para asegurar que 
    // el usuario solo puede apagar/encender platos que le pertenecen.
    $usuario_id = $_SESSION['user_id'];
    $id_restaurante = getIdRestauranteByUsuario($conn, $usuario_id);

    // VALIDACIÓN Y EJECUCIÓN
    // ATENCIÓN: Usamos !== null para evaluar $disponible. 
    // Si usáramos "if ($disponible)", cuando el valor fuera 0 (agotado), 
    // PHP lo interpretaría como "falso" y bloquearía la actualización.
    if ($id_producto && $id_restaurante && $disponible !== null) {
        
        // Ejecutamos la actualización del stock en la BD
        $exito = toggleDisponibilidadPlato($conn, $id_producto, $disponible, $id_restaurante);
        
        // Devolvemos la confirmación al frontend
        echo json_encode(['success' => $exito]);
        exit;
    }
}

// RESPUESTA DE ERROR
// Si algo falla (no es POST, faltan datos, intento de hackeo), devolvemos false.
echo json_encode(['success' => false]);