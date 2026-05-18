<?php
    header('Content-Type: application/json; charset=utf-8');

    // Cargamos la conexión a la base de datos
    require_once __DIR__ . '/../../src/config/conexion-db.php';
    // Cargamos la función getCategories de restaurant.php
    require_once __DIR__ . '/../../src/lib/restaurant.php';

    try {
        // Obtenemos las categorías de la base de datos
        $categorias = getCategories($conn);
        // json encode convierte el array en formato JSON 
        echo json_encode($categorias);
        exit; 
    } catch (PDOException $e) {
        // Si ocurre un error, devolvemos un mensaje de error en formato JSON
        echo json_encode([
            "error" => true,
            "mensaje" => "Error al obtener las categorías"
        ]);
        exit;
    }
?>