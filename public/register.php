<?php
//Iniciamos sesión
session_start();

// Comprobamos si está con la sesión iniciada, si es así lo mandamos al index
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Cargamos la conexion y libreria 
// (__DIR__ devuelve la ruta absoluta del directorio actual, evitando errores de rutas relativas)
require_once __DIR__ . '/../src/config/conexion-db.php'; // Cargamos $conn
require_once __DIR__ . '/../src/lib/auth.php'; // Cargamos funciones como registerUser

//Variables que almacenarán datos y errores para ser mostrados posteriormente
$errores = [];
$errorRegisterUser = [];
$datos = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //--1-- Almacenamos en variables los datos llegados y hacemos una conversión para que el formato sea el correcto
    $email = trim((string) filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $pass = (string) ($_POST['password'] ?? '');
    $confirmpass = (string) ($_POST['passwordConfirm'] ?? '');
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $telefono = trim((string) ($_POST['telefono'] ?? ''));
    $direccion = trim((string) ($_POST['direccion'] ?? ''));

    //--2-- Validaciones 
    //Email
    if ($email === '') {
        $errores['email'] = 'El email es obligatorio.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores['email'] = 'El formato del email no es válido.';
    }

    //Password
    //+ de 8 carácteres
    if ($pass === '') {
        $errores['password'] = 'La contraseña es obligatoria.';
    } elseif (mb_strlen($pass) < 8) {
        $errores['password'] = 'La contraseña debe tener al menos 8 caracteres.';
    }

    //Confirm Password
    if ($confirmpass === '') {
        $errores['passwordConfirm'] = 'Debe confirmar la contraseña.';
    } elseif ($pass !== $confirmpass) {
        $errores['passwordConfirm'] = 'Las contraseñas no coinciden.';
    }

    //Nombre
    //+ de 2 carácteres
    if ($nombre === '') {
        $errores['nombre'] = 'El nombre es obligatorio.';
    } elseif (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 80) {
        $errores['nombre'] = 'El nombre debe tener entre 2 y 80 caracteres.';
    }

    //Teléfono
    //Sólo dígitos, espacios, + y guiones
    //Formato correcto de teléfono
    if ($telefono === '') {
        $errores['telefono'] = 'El teléfono es obligatorio.';
    } elseif (!preg_match('/^[0-9+\-\s]{9,20}$/', $telefono)) {
        $errores['telefono'] = 'El teléfono no tiene un formato válido.';
    }

    //Dirección
    //Hasta 300 carácteres
    if ($direccion === '') {
        $errores['direccion'] = 'La dirección es obligatoria.';
    } elseif (mb_strlen($direccion) > 300) {
        $errores['direccion'] = 'La dirección es demasiado larga (máx. 300).';
    }

    //--3-- Si no hay errores, preparamos datos “buenos” para insertar
    if (empty($errores)) {
        $datos = [
            'email' => $email,
            'nombre' => $nombre,
            'telefono' => $telefono,
            'direccion' => $direccion,
            'passHash' => password_hash($pass, PASSWORD_DEFAULT),
        ];

        //--4-- Llamamos a la función registerUser y lo que devuelva lo almacenamos en errorRegisterUser para tratar en caso de que almacene algún error
        $errorRegisterUser = registerUser($conn, $datos['nombre'], $datos['email'], $datos['passHash'], $datos['telefono'], $datos['direccion']);
    }
}


//Si todo es correcto, verá la vista del register
require_once __DIR__ . '/../src/views/register_view.php';
