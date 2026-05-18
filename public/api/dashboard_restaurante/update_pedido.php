<?php
/**
 * API ENDPOINT: Actualizar Estado del Pedido (State Machine)
 * * Este archivo procesa las transiciones de estado en el ciclo de vida 
 * de un pedido (Ej: de 'pendiente' a 'aceptado_restaurante' o 'rechazado').
 * * Ruta: /api/dashboard_restaurante/update_pedido.php
 * Método esperado: POST
 */

// SEGURIDAD Y CONTROL DE ACCESO
// Protegemos el endpoint asegurando que solo un usuario con sesión iniciada
// y rol 'restaurante' pueda intentar procesar un pedido.
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('restaurante');

// DEPENDENCIAS
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_restaurante.php';

// Establecemos la cabecera HTTP para que Javascript interprete la respuesta como JSON
header('Content-Type: application/json');

// PROCESAMIENTO DE LA PETICIÓN
// Bloqueamos peticiones GET accidentales o maliciosas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Recibimos y decodificamos el Payload (cuerpo JSON) generado por el fetch()
    $data = json_decode(file_get_contents('php://input'), true);
    
    // EXTRACCIÓN DE DATOS
    $id_pedido = $data['id_pedido'] ?? null;
    $nuevo_estado = $data['nuevo_estado'] ?? null;
    
    // RESOLUCIÓN DE IDENTIDAD
    // Obtenemos el ID del restaurante desde la variable global $_SESSION.
    // Nunca confiamos en el frontend para decirnos "quién" está haciendo la acción.
    $id_restaurante = getIdRestauranteByUsuario($conn, $_SESSION['user_id']);

    // VALIDACIÓN ESTRICTA Y EJECUCIÓN
    // Comprobamos que existan todos los datos necesarios.
    // Al pasar el $id_restaurante a updateEstadoPedido(), la consulta SQL 
    // incluirá "WHERE id = :id_pedido AND id_restaurante = :id_restaurante", 
    // garantizando que un local no pueda alterar pedidos de la competencia.
    if ($id_restaurante && $id_pedido && $nuevo_estado) {
        
        // Ejecutamos la mutación de estado en la base de datos
        $exito = updateEstadoPedido($conn, $id_pedido, $nuevo_estado, $id_restaurante);
        
        // Retornamos el resultado (true/false) al frontend
        echo json_encode(['success' => $exito]);
        exit;
    }
}

// RESPUESTA DE ERROR
// Se devuelve si falta algún dato, la petición no es POST, o la DB falló.
echo json_encode(['success' => false]);