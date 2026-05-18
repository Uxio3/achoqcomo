<?php
    header('Content-Type: application/json; charset=utf-8');

    require_once __DIR__ . '/../../src/config/conexion-db.php';
    require_once __DIR__ . '/../../src/lib/restaurant.php';

    try {
        $disponibilidad = $_GET['disponibilidad'] ?? 'abiertos';

        // Los tipos son IDs numéricos separados por coma (ej: "1,3,5").
        // array_map('intval', ...) los convierte a enteros para 
        $tipos = isset($_GET['categorias']) && $_GET['categorias'] !== ''
            ? array_map('intval', explode(',', $_GET['categorias'])) : [];

        // si por algún motivo no es array, lo dejamos vacío
        if (!is_array($tipos)) {
            $tipos = [];
        }

        $restaurantes = getRestaurants($conn, $disponibilidad, $tipos);

        // Devolvemos los restaurantes en formato JSON
        echo json_encode($restaurantes);
        exit;

    // Si ocurre un error, devolvemos un mensaje de error en formato JSON    
    } catch (PDOException $e) {
        echo json_encode([
            "error" => true,
            "mensaje" => "Error al obtener los restaurantes"
        ]);
        exit;
    }
?>