<?php
//src/lib/auth.php --> logica de autenticacion

//FUNCIÓN PARA LOGEAR AL USUARIO
function loginUser($conn, $email, $password)
{
    try {
        //Buscamos el usuario por email ya que es UNIQUE
        //Al usar LIMIT 1 optimizamos la busqueda
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = :email LIMIT 1");
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        //Sacamos los datos en un array asociativo
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        //Comprobamos si el usuario existe y si la contraseña coincide con el hash (hay que hacer en el registro las contraseñas hasheadas)
        if ($user && password_verify($password, $user['password'])) {
            //Comprobamos si el usuario esta activo
            if ($user['usuario_activo'] == 0) {
                return 'inactivo'; //Codigo de error
            }
            return $user; //Login correcto, se devuelven todos los datos del usuario
        }
        return false; //Usuario no existe o contraseña incorrecta
    } catch (PDOException $e) {
        //Si falla la consulta, devolvemos false para no romper la web
        return false;
    }
}




//FUNCIÓN PARA REGISTRAR AL USUARIO
function registerUser($conn, $nombre, $email, $passHash, $telefono, $direccion)
{
    try {
        //Preparamos e insertamos la consulta en la BD
        $stmt = $conn->prepare("INSERT INTO usuarios (email, password, nombre_completo, tlf, direccion, rol) VALUES (:email, :passHash, :nombre_completo, :telefono, :direccion, 'cliente') ");
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':passHash', $passHash);
        $stmt->bindParam(':nombre_completo', $nombre);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':direccion', $direccion);
        $stmt->execute();

        //Si la consulta ha devuelto 1 significa que se ha ejecutado correctamente
        if ($stmt->rowCount() === 1) {
            //Creamos sesión success que mostrará un mensaje cuando el usuario
            //se registre correctamente y lo envíe al login.
            $_SESSION["success"] = "Usuario registrado correctamente😎";    //se verá en login_view
            header("Location: /login.php");
            exit;
        }
    //Si la consulta ha devuelto 0 ha ocurrido un error (email duplicado o error al insertarlo)
    } catch (PDOException $e) {
        return "Error en la BD: El usuario ya existe";
    }
}


//Función para cerrar sesión 
function logOut()
{
    session_destroy();
    header("Location: /index.php");
    exit;
}


//Función para controlar los roles de los usuarios
function checkRole($requiredRole) {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== $requiredRole) {
        header("Location: /index.php"); // Expulsar si no tiene permiso
        exit;
    }
}

/**
 * Obtiene la ruta del panel principal segun rol.
 * Se usa en login y en modo administracion de usuario.
 */
function getDashboardPathByRole($role)
{
    if ($role === 'admin') {
        return '/admin/dashboard_admin.php';
    }
    if ($role === 'restaurante') {
        return '/restaurante/dashboard_restaurante.php';
    }
    if ($role === 'repartidor') {
        return '/repartidor/dashboard_repartidor.php';
    }
    if ($role === 'cliente') {
        return '/index.php';
    }

    return '/index.php';
}