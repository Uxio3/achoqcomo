<?php
/**
 * CAPA DE ACCESO A DATOS (DATA ACCESS LAYER) - MÓDULO RESTAURANTE
 * 
 * Este archivo concentra todas las consultas a la base de datos (SQL) 
 * relacionadas con la gestión del restaurante. 
 * * SEGURIDAD: Todas las funciones utilizan PDO Prepared Statements ($conn->prepare)
 * y paso de parámetros (Bound Parameters) para neutralizar al 100% 
 * cualquier intento de ataque por Inyección SQL.
 */

// IDENTIFICACIÓN Y ESTADO

/**
 * Obtiene el ID del restaurante vinculado a un usuario.
 * @param PDO $conn Conexión a la base de datos
 * @param int $id_usuario ID del usuario logueado en sesión
 * @return int|null Retorna el ID del restaurante o null si no tiene
 */
function getIdRestauranteByUsuario($conn, $id_usuario) {
    // Uso LIMIT 1 para optimizar el rendimiento del motor SQL deteniendo la búsqueda al primer match
    $stmt = $conn->prepare("SELECT id FROM restaurantes WHERE usuario_id = :usuario_id LIMIT 1");
    $stmt->execute(['usuario_id' => $id_usuario]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    return $resultado ? $resultado['id'] : null;
}

/**
 * Obtiene el estado operativo actual del local.
 */
function getEstadoLocal($conn, $id_restaurante) {
    $stmt = $conn->prepare("SELECT estado FROM restaurantes WHERE id = :id LIMIT 1");
    $stmt->execute(['id' => $id_restaurante]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    return $resultado ? $resultado['estado'] : 'cerrado';
}

/**
 * Alterna el estado del local usando validación estricta (Whitelisting).
 */
function toggleEstadoLocal($conn, $id_restaurante, $nuevo_estado) {
    if (!in_array($nuevo_estado, ['abierto', 'cerrado'])) {
        return false;
    }
    $stmt = $conn->prepare("UPDATE restaurantes SET estado = :estado WHERE id = :id_restaurante");
    return $stmt->execute([
        'estado' => $nuevo_estado,
        'id_restaurante' => $id_restaurante
    ]);
}

// MÉTRICAS Y DASHBOARD

/**
 * Calcula los ingresos totales generados en el día actual.
 * Filtra usando la función CURDATE() nativa de MySQL.
 */
function getIngresosHoyRestaurante($conn, $id_restaurante) {
    $stmt = $conn->prepare("
        SELECT SUM(total) as ingresos 
        FROM pedidos 
        WHERE id_restaurante = :id_restaurante 
        AND estado = 'entregado' 
        AND DATE(fecha_creacion) = CURDATE()
    ");
    $stmt->execute(['id_restaurante' => $id_restaurante]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    return $resultado['ingresos'] ?? 0.00;
}

/**
 * Determina el plato histórico más vendido del local.
 * Utiliza JOINs múltiples y agrupaciones (GROUP BY) con ordenación descendente.
 */
function getPlatoMasVendido($conn, $id_restaurante) {
    $stmt = $conn->prepare("
        SELECT p.nombre, SUM(dp.cantidad) as total_vendido 
        FROM detalles_pedido dp
        JOIN productos p ON dp.id_producto = p.id
        JOIN pedidos ped ON dp.id_pedido = ped.id
        WHERE ped.id_restaurante = :id_restaurante
        GROUP BY p.id
        ORDER BY total_vendido DESC
        LIMIT 1
    ");
    $stmt->execute(['id_restaurante' => $id_restaurante]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// GESTIÓN DE PEDIDOS

/**
 * Obtiene los pedidos "vivos" (pendientes o en preparación).
 * Usa el operador IN() para buscar múltiples estados simultáneamente.
 */
function getPedidosMonitor($conn, $id_restaurante) {
    $stmt = $conn->prepare("
        SELECT p.id, p.estado, p.total, p.hora_estimada_recogida, u.nombre_completo as cliente
        FROM pedidos p
        JOIN usuarios u ON p.id_cliente = u.id
        WHERE p.id_restaurante = :id_restaurante 
        AND p.estado IN ('pendiente', 'aceptado_restaurante')
        ORDER BY p.fecha_creacion ASC
    ");
    $stmt->execute(['id_restaurante' => $id_restaurante]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Actualiza el estado en la máquina de estados del pedido.
 */
function updateEstadoPedido($conn, $id_pedido, $nuevo_estado, $id_restaurante) {
    $stmt = $conn->prepare("UPDATE pedidos SET estado = :estado WHERE id = :id_pedido AND id_restaurante = :id_restaurante");
    return $stmt->execute([
        'estado' => $nuevo_estado,
        'id_pedido' => $id_pedido,
        'id_restaurante' => $id_restaurante
    ]);
}

/**
 * Cuenta los pedidos pendientes (Optimizado para Short Polling).
 */
function countPedidosPendientes($conn, $id_restaurante) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM pedidos WHERE id_restaurante = :id_restaurante AND estado = 'pendiente'");
    $stmt->execute(['id_restaurante' => $id_restaurante]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    return $resultado['total'] ?? 0;
}

// GESTIÓN DE CARTA Y PRODUCTOS (CRUD)

/**
 * Obtiene el catálogo completo de platos.
 * @uses LEFT JOIN Para asegurar que el plato se muestre incluso si su categoría fue eliminada.
 * Delegamos la ordenación al motor de base de datos (ORDER BY) por ser más eficiente que PHP.
 */
function getCartaRestaurante($conn, $id_restaurante) {
    $stmt = $conn->prepare("
        SELECT p.id, p.nombre, p.descripcion, p.precio, p.disponible, p.id_categoria, c.nombre as categoria, p.imagen
        FROM productos p
        LEFT JOIN categorias c ON p.id_categoria = c.id
        WHERE p.id_restaurante = :id_restaurante
        ORDER BY c.nombre ASC, p.nombre ASC
    ");
    $stmt->execute(['id_restaurante' => $id_restaurante]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Actualiza la bandera booleana de disponibilidad (TINYINT) de un plato.
 * @var int $id_restaurante Integrado en la cláusula WHERE para evitar vulnerabilidades.
 */
function toggleDisponibilidadPlato($conn, $id_producto, $disponible, $id_restaurante) {
    $stmt = $conn->prepare("UPDATE productos SET disponible = :disponible WHERE id = :id_producto AND id_restaurante = :id_restaurante");
    return $stmt->execute([
        'disponible' => $disponible,
        'id_producto' => $id_producto,
        'id_restaurante' => $id_restaurante
    ]);
}

/**
 * Retorna las categorías activas para poblar los elementos <select> en el frontend.
 */
function getCategoriasRestaurante($conn, $id_restaurante) {
    $stmt = $conn->prepare("SELECT id, nombre FROM categorias WHERE id_restaurante = :id_restaurante ORDER BY nombre ASC");
    $stmt->execute(['id_restaurante' => $id_restaurante]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Inserta un nuevo producto en la carta.
 * Por defecto, la lógica de negocio asume que todo nuevo plato está disponible (disponible = 1).
 */
function addPlatoRestaurante($conn, $id_restaurante, $id_categoria, $nombre, $descripcion, $precio, $imagen = null) {
    //Si la API no envía ninguna imagen, le asignamos la que tenemos por defecto
    if(empty($imagen)){
        $imagen = '/assets/img/logo.jpg'; // Foto del plato por defecto
    }
    $stmt = $conn->prepare("
        INSERT INTO productos (id_restaurante, id_categoria, nombre, descripcion, precio, disponible, imagen) 
        VALUES (:id_restaurante, :id_categoria, :nombre, :descripcion, :precio, 1, :imagen)
    ");
    return $stmt->execute([
        'id_restaurante' => $id_restaurante,
        'id_categoria'   => $id_categoria,
        'nombre'         => $nombre,
        'descripcion'    => $descripcion,
        'precio'         => $precio,
        'imagen'         => $imagen
    ]);
}

/**
 * Actualiza los metadatos de un producto existente.
 * Mantiene la verificación de propiedad ($id_restaurante) a nivel de base de datos.
 */
function updatePlatoRestaurante($conn, $id_producto, $id_restaurante, $id_categoria, $nombre, $descripcion, $precio, $imagen = null) {
    //  Si no hay imagen nueva, actualizamos todo menos la imagen
    if($imagen === null){
        $stmt = $conn->prepare("
        UPDATE productos 
        SET id_categoria = :id_categoria, nombre = :nombre, descripcion = :descripcion, precio = :precio 
        WHERE id = :id_producto AND id_restaurante = :id_restaurante
        ");

        return $stmt->execute([
        'id_categoria'   => $id_categoria,
        'nombre'         => $nombre,
        'descripcion'    => $descripcion,
        'precio'         => $precio,
        'id_producto'    => $id_producto,
        'id_restaurante' => $id_restaurante
        ]);

    }else{
        // Si si hay imagen nueva, la incluimos en el UPDATE
        $stmt = $conn -> prepare(
            "UPDATE productos 
            SET id_categoria = :id_categoria, nombre = :nombre, descripcion = :descripcion, precio = :precio, imagen = :imagen
            WHERE id = :id_producto AND id_restaurante = :id_restaurante
        ");

        return $stmt -> execute([
            'id_categoria'   => $id_categoria,
            'nombre'         => $nombre,
            'descripcion'    => $descripcion,
            'precio'         => $precio,
            'imagen'         => $imagen,
            'id_producto'    => $id_producto,
            'id_restaurante' => $id_restaurante
        ]);
    }
    
    
}

/**
 * Realiza un Hard Delete (borrado físico) del producto en la base de datos.
 * Requiere coincidencia estricta de ID de producto y restaurante.
 */
function deletePlatoRestaurante($conn, $id_producto, $id_restaurante) {
    $stmt = $conn->prepare("DELETE FROM productos WHERE id = :id_producto AND id_restaurante = :id_restaurante");
    return $stmt->execute([
        'id_producto'    => $id_producto,
        'id_restaurante' => $id_restaurante
    ]);
}

// PAGOS Y PERFIL

/**
 * Obtiene el histórico de liquidaciones generadas por el administrador.
 * Se ordena por orden cronológico inverso para mostrar lo más reciente primero.
 */
function getPagosRestaurante($conn, $id_restaurante) {
    $stmt = $conn->prepare("
        SELECT mes, `year` AS año, total_pedidos, total_pagado, comision_total, estado, fecha_pago 
        FROM liquidaciones 
        WHERE id_restaurante = :id_restaurante 
        ORDER BY `year` DESC, mes DESC
    ");
    $stmt->execute(['id_restaurante' => $id_restaurante]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Centraliza la extracción de datos de perfil uniendo (JOIN) 
 * la información corporativa (tabla restaurantes) y de contacto (tabla usuarios).
 * Resulta en una sola llamada a DB en lugar de dos.
 */
function getPerfilRestaurante($conn, $id_restaurante, $id_usuario) {
    $stmt = $conn->prepare("
        SELECT r.nombre_restaurante, r.descripcion, r.direccion, r.logo, u.tlf 
        FROM restaurantes r
        JOIN usuarios u ON r.usuario_id = u.id
        WHERE r.id = :id_restaurante AND u.id = :id_usuario
    ");
    $stmt->execute(['id_restaurante' => $id_restaurante, 'id_usuario' => $id_usuario]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Actualiza los datos del perfil (Afecta a múltiples tablas).
 * @uses PDO::beginTransaction() Implementa Atomicidad (Propiedad ACID) para garantizar 
 * que si una actualización falla (ej: teléfono), la otra se revierta automáticamente,
 * evitando inconsistencias en la base de datos.
 */
function updatePerfilRestaurante($conn, $id_restaurante, $id_usuario, $nombre, $descripcion, $direccion, $tlf) {
    $conn->beginTransaction();
    try {
        $stmt1 = $conn->prepare("UPDATE restaurantes SET nombre_restaurante = :nombre, descripcion = :descripcion, direccion = :direccion WHERE id = :id_restaurante");
        $stmt1->execute([
            'nombre' => $nombre, 
            'descripcion' => $descripcion, 
            'direccion' => $direccion, 
            'id_restaurante' => $id_restaurante
        ]);

        $stmt2 = $conn->prepare("UPDATE usuarios SET tlf = :tlf WHERE id = :id_usuario");
        $stmt2->execute([
            'tlf' => $tlf, 
            'id_usuario' => $id_usuario
        ]);

        $conn->commit();
        return true;
    } catch (Exception $e) {
        $conn->rollBack();
        return false;
    }
}

/**
 * Guarda la ruta relativa de la nueva imagen de marca en la base de datos.
 */
function updateLogoRestaurante($conn, $id_restaurante, $ruta_logo) {
    $stmt = $conn->prepare("UPDATE restaurantes SET logo = :logo WHERE id = :id_restaurante");
    return $stmt->execute([
        'logo' => $ruta_logo,
        'id_restaurante' => $id_restaurante
    ]);
}
?>