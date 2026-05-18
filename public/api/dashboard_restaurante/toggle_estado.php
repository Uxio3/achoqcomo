<?php
/**
 * API ENDPOINT: Alternar Estado del Local (Abrir/Cerrar)
 * * Este archivo procesa una petición POST para cambiar la visibilidad 
 * operativa del restaurante en la plataforma ('abierto' o 'cerrado').
 * * Ruta: /api/dashboard_restaurante/toggle_estado.php
 * Método esperado: POST
 */

// SEGURIDAD Y CONTROL DE ACCESO (RBAC - Role Based Access Control)
// Verificamos que el usuario tenga una sesión activa y el rol correcto.
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('restaurante');

// DEPENDENCIAS
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/config/site_settings.php';
require_once __DIR__ . '/../../../src/lib/datos_restaurante.php';

// Indicamos que el cliente (Navegador) recibirá un objeto JSON
header('Content-Type: application/json');

// PROCESAMIENTO DE LA PETICIÓN
// Solo aceptamos peticiones POST para mutaciones de estado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siteSettings = loadSiteSettings();
    $serviceEnabled = (bool) ($siteSettings['service_enabled'] ?? true);
    if (!$serviceEnabled) {
        echo json_encode([
            'success' => false,
            'service_unavailable' => true,
            'message' => 'Acho Q Como aún no está disponible.',
        ]);
        exit;
    }

    
    // Leemos el payload JSON nativo
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);

    // Extraemos el estado solicitado
    $nuevo_estado = $data['nuevo_estado'] ?? null;
    
    // Identificamos al restaurante mediante la sesión del servidor
    $usuario_id = $_SESSION['user_id'];
    $id_restaurante = getIdRestauranteByUsuario($conn, $usuario_id);

    // VALIDACIÓN ESTRICTA (WHITELISTING)
    // Usamos in_array para validar contra una "Lista Blanca". 
    // Es el método más seguro: no importa si un atacante intenta inyectar código SQL 
    // o un estado inválido como "clausurado", el script solo continuará si 
    // el valor es ESTRICTAMENTE 'abierto' o 'cerrado'.
    if ($id_restaurante && in_array($nuevo_estado, ['abierto', 'cerrado'])) {
        
        // Ejecutamos la actualización en la base de datos
        $exito = toggleEstadoLocal($conn, $id_restaurante, $nuevo_estado);
        
        // Retornamos el éxito de la operación
        echo json_encode(['success' => $exito]);
        exit;
    }
}

// RESPUESTA DE ERROR O FALLO DE VALIDACIÓN
echo json_encode(['success' => false]);