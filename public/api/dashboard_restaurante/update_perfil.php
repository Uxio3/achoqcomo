<?php
/**
 * API ENDPOINT: Actualizar Perfil y Logo del Restaurante
 * * Este archivo procesa una petición POST con formato 'multipart/form-data'.
 * A diferencia de otras APIs que reciben JSON, esta recibe tanto texto ($_POST)
 * como archivos binarios ($_FILES) gracias al uso de FormData en el frontend.
 * * Ruta: /api/dashboard_restaurante/update_perfil.php
 * Método esperado: POST (multipart)
 */

// SEGURIDAD Y CONTROL DE ACCESO
require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('restaurante');

// DEPENDENCIAS
require_once __DIR__ . '/../../../src/config/conexion-db.php';
require_once __DIR__ . '/../../../src/lib/datos_restaurante.php';

header('Content-Type: application/json');

// PROCESAMIENTO DE LA PETICIÓN
// Bloqueamos peticiones GET accidentales o maliciosas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Identificamos de forma segura al restaurante
    $usuario_id = $_SESSION['user_id'];
    $id_restaurante = getIdRestauranteByUsuario($conn, $usuario_id);

    // RECOLECCIÓN Y SANEAMIENTO DE DATOS (Texto)
    // Al usar FormData, los datos vienen en el $_POST tradicional.
    // Usamos trim() para eliminar espacios en blanco accidentales al inicio o final.
    $nombre = trim($_POST['nombre_restaurante'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $tlf = trim($_POST['tlf'] ?? '');

    // Verificamos campos obligatorios
    if ($id_restaurante && $nombre && $direccion) {
        
        // ACTUALIZACIÓN TEXTUAL (Transacción)
        // updatePerfilRestaurante() maneja internamente una transacción SQL
        // para actualizar las tablas 'restaurantes' y 'usuarios' de forma atómica.
        $exitoTexto = updatePerfilRestaurante($conn, $id_restaurante, $usuario_id, $nombre, $descripcion, $direccion, $tlf);

        // PROCESAMIENTO DE SUBIDA DE ARCHIVOS (File Upload)
        // Comprobamos si viene un archivo llamado 'logo' y si se subió sin errores (UPLOAD_ERR_OK)
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            
            $fileTmpPath = $_FILES['logo']['tmp_name']; // Archivo temporal en el servidor
            $fileName = $_FILES['logo']['name'];        // Nombre original del archivo
            
            // SEGURIDAD: Validación de Extensión (Whitelisting)
            // Extraemos la extensión y la comprobamos contra una Lista Blanca estricta.
            // Esto bloquea intentos de subir scripts maliciosos (.php, .exe, .sh)
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];

            if (in_array($fileExtension, $allowedExts)) {
                
                // PREVENCIÓN DE COLISIONES
                // Renombramos el archivo usando el ID del restaurante y el timestamp actual (time).
                // Evita que un restaurante sobreescriba el "logo.jpg" de otro restaurante y anula 
                // posibles vulnerabilidades de inyección en el nombre del archivo.
                $newFileName = 'logo_rest_' . $id_restaurante . '_' . time() . '.' . $fileExtension;
                
                // GESTIÓN DE DIRECTORIOS
                // Definimos la ruta absoluta en el servidor
                $uploadFileDir = __DIR__ . '/../uploads/';
                if (!is_dir($uploadFileDir)) {
                    // Si la carpeta uploads/ no existe, la creamos con permisos estándar
                    mkdir($uploadFileDir, 0777, true); 
                }

                $dest_path = $uploadFileDir . $newFileName;
                
                // ALMACENAMIENTO DEFINITIVO
                // move_uploaded_file es la función segura de PHP para mover archivos subidos por HTTP
                if(move_uploaded_file($fileTmpPath, $dest_path)) {
                    
                    // Guardamos la ruta relativa en la base de datos (lo que leerá el navegador <img src="...">)
                    $ruta_logo = '/uploads/' . $newFileName; 
                    updateLogoRestaurante($conn, $id_restaurante, $ruta_logo);
                }
            }
        }

        // Devolvemos true independientemente de si subió logo o no, 
        // siempre y cuando los textos sí se hayan guardado.
        echo json_encode(['success' => true]);
        exit;
    }
}

// FALLBACK
echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios.']);