<?php
/**
 * API ENDPOINT: Editar Plato
 * * Este archivo recibe una petición POST (vía AJAX/Fetch) para actualizar
 * los detalles (nombre, precio, descripción, categoría) de un plato existente.
 * * Ruta: /api/dashboard_restaurante/edit_plato.php
 * Método esperado: POST
 */

// SEGURIDAD Y AUTENTICACIÓN
// Verificamos que haya una sesión activa y que el rol sea exclusivamente 'restaurante'.
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('restaurante');

// DEPENDENCIAS
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_restaurante.php';

// Definimos la respuesta como JSON para que el frontend (JS) pueda procesarla correctamente
header('Content-Type: application/json');

// PROCESAMIENTO DE LA PETICIÓN
// Verificamos que el método HTTP sea POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Obtenemos el ID del restaurante
    $id_restaurante = getIdRestauranteByUsuario($conn, $_SESSION['user_id']);

    if(!$id_restaurante){
        echo json_encode(['success' => false, 'message' => 'Restaurante no encontrado.']);
        exit;
    }

    // SANEAMIENTO Y EXTRACCIÓN DE DATOS (desde $_POST gracias a FormData)
    // Extraemos los datos. Usamos trim() para limpiar espacios accidentales en textos.
    // Usamos (int) y (float) para forzar que los IDs y el precio sean números y evitar Inyecciones SQL.
    $id_producto = isset($_POST['id_producto']) ? (int)$_POST['id_producto'] : null;
    $nombre = trim($_POST['nombre'] ?? '');
    $id_categoria = isset($_POST['id_categoria']) && $_POST['id_categoria'] !== '' ? (int)$_POST['id_categoria'] : null;
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio = (isset($_POST['precio']) && $_POST['precio'] !== '') ? (float)$_POST['precio'] : null;


    // DOBLE VALIDACIÓN Y EJECUCIÓN
    // Validamos que todos los campos obligatorios (*) existan.
    // Especialmente importante: comprobamos $id_restaurante para asegurar que este restaurante
    // es el dueño legítimo del plato que se va a editar.
    if ($id_producto && $nombre && $id_categoria !== null && $precio !== null) {
        
        $ruta_imagen = null;

        // Procesamos la imagen (Solo si el usuario ha subido un archivo nuevo)
        if(isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK){
            $uploadDir = __DIR__ . '/../../assets/img/platos/'; 
            
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $fileTmpPath = $_FILES['imagen']['tmp_name'];
            $fileName = $_FILES['imagen']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (in_array($fileExtension, $allowedExts)) {
                $newFileName = 'plato_' . $id_restaurante . '_' . time() . '.' . $fileExtension;
                $destPath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    $ruta_imagen = '/assets/img/platos/' . $newFileName;
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Formato de imagen no permitido (Usa JPG, PNG o WEBP).']);
                exit;
            }
        }
        // Ejecutamos la actualización en la BD
        $exito = updatePlatoRestaurante($conn, $id_producto, $id_restaurante, $id_categoria, $nombre, $descripcion, $precio, $ruta_imagen);
        
        // Devolvemos el estado de la operación
        echo json_encode(['success' => $exito]);
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios. Verifica nombre, categoría y precio.']);
        exit;
    }
}

// RESPUESTA DE ERROR (Fallback)
// Si los datos están incompletos o mal formados, devolvemos un error descriptivo
echo json_encode(['success' => false, 'message' => 'Datos inválidos o incompletos']);
?>