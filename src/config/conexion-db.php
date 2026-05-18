<?php
// Datos de conexión
$host = '127.0.0.1';
$dbname = 'achoqcomo';
$username = 'root';
$password = '';

try {
    // Crea la conexión PDO
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    // Configura los atributos para lanzar errores
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $pe) {
    //Captura erroes de conexión y termina el script
    die("Error al conectar a $dbname: " . $pe->getMessage());
}
?>
