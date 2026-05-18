<?php
/**
 * API ENDPOINT: Añadir Plato
 * * Este archivo recibe una petición POST en formato JSON desde el frontend (AJAX)
 * para insertar un nuevo producto en la carta del restaurante activo.
 * * Ruta: /api/add_plato.php
 * Método esperado: POST
 */

// SEGURIDAD Y AUTENTICACIÓN
// Requerimos la librería de autenticación y bloqueamos el acceso
// a cualquier usuario que no tenga el rol estricto de 'restaurante'.
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('restaurante');

// DEPENDENCIAS DE DATOS
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_restaurante.php';

// CONFIGURACIÓN DE CABECERAS
// Indicamos al navegador que la respuesta de este archivo será siempre un objeto JSON
header('Content-Type: application/json');

// PROCESAMIENTO DE LA PETICIÓN
// Comprobamos que la petición entrante sea por el método POST (para evitar accesos directos por URL)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
     // RESOLUCIÓN DE IDENTIDAD
    // Obtenemos el ID del usuario de la sesión actual y buscamos a qué restaurante pertenece
    $usuario_id = $_SESSION['user_id'];
    $id_restaurante = getIdRestauranteByUsuario($conn, $usuario_id);

    if(!$id_restaurante){
        echo json_encode(['success' => false, 'message' => 'Restaurante no encontrado.']);
        exit;
    };
    
    // Saneamiento y asignación de variables (Evitamos espacios en blanco innecesarios)
    $nombre = trim($_POST['nombre'] ?? '');
    $id_categoria = isset($_POST['id_categoria']) && $_POST['id_categoria'] !== '' ? (int)$_POST['id_categoria'] : null;
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio = (isset($_POST['precio']) && $_POST['precio'] !== '') ? (float)$_POST['precio'] : null;


    // VALIDACIÓN Y EJECUCIÓN
    // Validamos que el restaurante exista y que los campos marcados como obligatorios (*) en el frontend no lleguen vacíos
    if ($nombre && $id_categoria !== null && $precio !== null) {
        $ruta_imagen = null;

        // PROCESAMIENTO DE LA IMAGEN
        // Verificamos si se ha subido un archivo y si no ha habido errores en la transferencia
        if(isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK){
            // Ruta de destino (Asegúrate de que la carpeta 'platos' existe dentro de assets/img/)
            $uploadDir = __DIR__ . '/../../assets/img/platos/'; 
            
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $fileTmpPath = $_FILES['imagen']['tmp_name'];
            $fileName = $_FILES['imagen']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            // Whitelisting de extensiones permitidas
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (in_array($fileExtension, $allowedExts)) {
                // Generamos un nombre único para evitar que se sobrescriban imágenes con el mismo nombre
                $newFileName = 'plato_' . $id_restaurante . '_' . time() . '.' . $fileExtension;
                $destPath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    // Guardamos la ruta relativa para insertarla en la BD
                    $ruta_imagen = '/assets/img/platos/' . $newFileName;
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Formato de imagen no permitido (Usa JPG, PNG o WEBP).']);
                exit;
            }

        }
        
        // Llamamos a la función de la capa de datos que ejecuta la query INSERT
        $exito = addPlatoRestaurante($conn, $id_restaurante, $id_categoria, $nombre, $descripcion, $precio, $ruta_imagen);
        
        // Devolvemos el resultado booleano al frontend para que muestre el éxito o el error
        echo json_encode(['success' => $exito]);
        exit; // Detenemos la ejecución tras enviar una respuesta exitosa
    } else {
        echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios.']);
        exit;
    }
}

// RESPUESTA DE ERROR (Fallback)
// Si la petición no es POST o falla la validación de datos, devolvemos un JSON de error explicativo
echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios']);