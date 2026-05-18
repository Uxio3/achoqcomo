<?php
// public/login.php

// Iniciamos sesión
session_start();

// Comprobamos si esta logeado, lo mandamos al home si es así
if (isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit;
}

// Cargamos la conexion y libreria 
// (__DIR__ devuelve la ruta absoluta del directorio actual, evitando errores de rutas relativas)
require_once __DIR__ . '/../src/config/conexion-db.php'; // Cargamos $conn
require_once __DIR__ . '/../src/lib/auth.php'; // Cargamos funciones como loginUser

$error = null;

// Procesamos el formulario si es POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Limpiamos el email por seguridad
    // filter_input busca 'email' en $_POST.
    // FILTER_SANITIZE_EMAIL elimina caracteres ilegales (espacios, tildes, ñ...) pero NO valida si el email existe.
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $pass = $_POST['password'] ?? '';

    // Llamamos a la funcion de autenticacion, pasandome $conn
    $resultado = loginUser($conn, $email, $pass);

    if ($resultado === 'inactivo') {
        $error = "Tu cuenta está desactivada. Contacta con el administrador.";
    } elseif ($resultado) {
        // LOGIN CORRECTO: Guradamos los datos de usuario en sesion
        $_SESSION['user_id'] = $resultado['id'];
        $_SESSION['user_name'] = $resultado['nombre_completo'];
        $_SESSION['user_role'] = $resultado['rol'];
        $_SESSION['user_email'] = $resultado['email'];

        // Redireccionamos segun el ROL
        header('Location: ' . getDashboardPathByRole($resultado['rol']));
        exit;
    } else {
        $error = "El correo o la contraseña no son correctos.";
    }
}

// Cargar la vista (mostrando el error si lo hubiese)
require_once __DIR__ . '/../src/views/login_view.php';
