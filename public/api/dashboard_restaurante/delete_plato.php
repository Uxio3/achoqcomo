<?php
/**
 * API ENDPOINT: Eliminar Plato
 * * Este archivo recibe una petición POST (vía AJAX/Fetch) para eliminar
 * un plato de la carta. La eliminación es permanente.
 * * Ruta: /api/dashboard_restaurante/delete_plato.php
 * Método esperado: POST
 */

// SEGURIDAD Y AUTENTICACIÓN
// Requerimos que el usuario tenga sesión iniciada y que su rol sea obligatoriamente 'restaurante'.
// Si es un cliente o admin, el script se detiene aquí.
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('restaurante');

// DEPENDENCIAS
// Conexión a la base de datos y funciones específicas del restaurante.
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_restaurante.php';

// Indicamos que la salida será en formato JSON
header('Content-Type: application/json');

// PROCESAMIENTO
// Verificamos que la petición sea POST para evitar eliminaciones accidentales por URL (GET).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Leemos el cuerpo de la petición (Payload) y lo decodificamos
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Obtenemos el ID del producto a eliminar
    $id_producto = $data['id_producto'] ?? null;
    
    // Obtenemos el ID del restaurante del usuario logueado
    $id_restaurante = getIdRestauranteByUsuario($conn, $_SESSION['user_id']);

    // DOBLE VALIDACIÓN
    // No basta con saber qué producto borrar, tenemos que asegurarnos de que el restaurante
    // que intenta borrarlo es el DUEÑO de ese producto. (Evitamos que el Restaurante A borre platos del Restaurante B).
    if ($id_restaurante && $id_producto) {
        
        // Ejecutamos la función de borrado pasándole ambos IDs
        $exito = deletePlatoRestaurante($conn, $id_producto, $id_restaurante);
        
        // Devolvemos true o false según si se afectaron filas en la base de datos
        echo json_encode(['success' => $exito]);
        exit;
    }
}

// RESPUESTA DE ERROR (Fallback)
echo json_encode(['success' => false]);