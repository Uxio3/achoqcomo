<?php
/*
- Responsabilidad: Actuar como puente entre la base de datos y la vista, preparando los datos necesarios.
- Entrada: Debe recibir el parámetro id del restaurante a través de la URL (método GET).
- Validación:
    Si no hay id, redirigir al índice.
    Verificar en la base de datos si el restaurante existe y su estado es 'abierto'.
- Consultas SQL:
    Info del Local: SELECT * FROM restaurantes WHERE id = ?.
    Carta de Productos: Realizar un JOIN entre las tablas productos y categorias para obtener el nombre de la categoría de cada plato. Filtrar por id_restaurante y asegurar que disponible = 1.
- Procesamiento de Datos:
    No debe enviar una lista plana de productos a la vista. Debe transformar los resultados en un array asociativo multidimensional donde las claves sean los nombres de las categorías (ej: ['Pizzas' => [...], 'Bebidas' => [...]]).
- Salida: Invocar (usando include o require) al archivo carta_restaurante_view.php.
*/

// Inicio de sesión para guardar el usuario 
session_start();

// 1 Conexion bbdd y librerias si las hubiera
require_once __DIR__ . '/../../src/config/conexion-db.php';


// 2 Captura del ID del restaurante por URL (p.ej: carta_restaurante.php?id=3)
// 2.1 Redirección a index.php si no hay ID
$id_restaurante = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_restaurante <= 0) {
    header('Location: index.php');
    exit;
}


//3 Un try catch tontorron para controlar las consultas SQL
    //3.1 Consulta SQL para sacar la informacion del restaurante

try {
    $sql = "SELECT * FROM restaurantes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$id_restaurante]);
    $restaurante = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$restaurante) {
    header('Location: index.php');
    exit;
    }

    // 3.2 Usamos un LEFT JOIN para obtener el nombre de la categoría del plato
    $sql = "SELECT p.*, c.nombre AS categoria_nombre 
            FROM productos p 
            LEFT JOIN categorias c ON p.id_categoria = c.id 
            WHERE p.id_restaurante = ? AND p.disponible = 1
            ORDER BY c.nombre ASC, p.nombre ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$id_restaurante]);
    
    //3.3 Agrupamos los productos en un array asociativo por categoría
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);


    $carta = [];
    foreach ($productos as $producto) {
        $categoria = $producto['categoria_nombre'] ?? 'Sin Categoría';
        $carta[$categoria][] = $producto;
    }

    //3.4 Llamada a la vista
    include __DIR__ . '/../../src/views/carta_restaurante_view.php';


} catch (PDOException $e) {
    // 3.5 Mensaje de error si falla la consulta SQL : Hubo un error al cargar la carta.
    die("Hubo un error al cargar la carta.");
}


?>

