<?php

// Obtiene todos los tipos de restaurante disponibles (para el filtro del index)
function getCategories(PDO $conn) {
    // Consultamos la tabla tipo_restaurante
    // Devolvemos id y nombre para que el frontend pueda usar el id como valor del filtro.
    $sql = "SELECT id, nombre FROM tipo_restaurante ORDER BY nombre ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    // FETCH_ASSOC devuelve un array de arrays asociativos: [{id: 1, nombre: 'Pizzas'}, ...]
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


// Obtiene los restaurantes con filtros opcionales de disponibilidad y tipo
function getRestaurants(PDO $conn, $disponibilidad = 'abiertos', $tipos = []) {

    // Hacemos JOIN con restaurante_tipo para poder filtrar por tipo de restaurante.
    $sql = "SELECT DISTINCT r.* 
            FROM restaurantes r
            LEFT JOIN restaurante_tipo rt ON rt.id_restaurante = r.id
            WHERE 1=1";

    // Array de parámetros para la consulta preparada (previene inyección SQL)
    $params = [];

    // Filtro de disponibilidad: si se selecciona "abiertos", añadimos la condición de estado
    if ($disponibilidad === 'abiertos') {
        $sql .= " AND r.estado = :estado";
        $params['estado'] = 'abierto';
    }

    // Filtro por tipos: si el usuario ha marcado algún tipo, filtramos por sus IDs
    if (!empty($tipos)) {
        // Generamos un placeholder por cada tipo (:tipo0, :tipo1, ...)
        // para usar con IN() de forma segura
        $placeholders = [];
        foreach ($tipos as $i => $id_tipo) {
            $key = "tipo$i";
            $placeholders[] = ":$key";
            $params[$key] = $id_tipo;
        }
        $sql .= " AND rt.id_tipo IN (" . implode(',', $placeholders) . ")";
    }

    $sql .= " ORDER BY r.nombre_restaurante ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>