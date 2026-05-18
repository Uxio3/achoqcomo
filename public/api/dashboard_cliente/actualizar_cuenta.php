<?php
// public/api/dashboard_cliente/actualizar_cuenta.php
// Endpoint usado por el formulario del dashboard del cliente.

require_once __DIR__ . '/../../../src/lib/auth.php';
checkRole('cliente');
require_once __DIR__ . '/../../../src/config/conexion-db.php';

$usuario_id = $_SESSION['user_id'];

$redirectTo = '/cliente/dashboard_cliente.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectTo);
    exit;
}

$nombre_completo = trim($_POST['nombre_completo'] ?? '');
$email = trim($_POST['email'] ?? '');
$telefono = trim($_POST['tlf'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');
$nueva_password = $_POST['nueva_password'] ?? '';
$confirmar_password = $_POST['confirmar_password'] ?? '';

$errores = [];

// Validar los datos ingresados
if (empty($nombre_completo)) {
    $errores[] = 'El nombre completo es obligatorio.';
}
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'El email es obligatorio y debe ser válido.';
}
if (empty($telefono)) {
    $errores[] = 'El teléfono es obligatorio.';
}
elseif (!preg_match('/^[0-9+\-\s]{9,20}$/', $telefono)) {
    $errores[] = 'El teléfono no tiene un formato válido.';
}
if (empty($direccion)) {
    $errores[] = 'La dirección habitual es obligatoria.';
}
if (!empty($nueva_password) && $nueva_password !== $confirmar_password) {
    $errores[] = 'Las contraseñas no coinciden.';
}

if (empty($errores)) {
    try {
        // Columnas reales de la tabla `usuarios`
        $updateFields = [
            'nombre_completo' => $nombre_completo,
            'email' => $email,
            'tlf' => $telefono,
            'direccion' => $direccion,
        ];

        // Solo actualizamos la contraseña si el usuario la ha proporcionado
        if (!empty($nueva_password)) {
            $updateFields['password'] = password_hash($nueva_password, PASSWORD_DEFAULT);
        }

        $setClause = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($updateFields)));
        $stmt = $conn->prepare("UPDATE usuarios SET $setClause WHERE id = :id");
        $updateFields['id'] = $usuario_id;
        $stmt->execute($updateFields);

        $affected = $stmt->rowCount();
        // Actualizamos sesión para que el header refleje el cambio inmediatamente.
        // (El header usa $_SESSION['user_name'] para mostrar el nombre.)
        $_SESSION['user_name'] = $nombre_completo;
        $_SESSION['user_email'] = $email;

        if ($affected > 0) {
            $_SESSION['success'] = 'Cuenta actualizada correctamente.';
        } else {
            // MySQL puede devolver 0 si los datos eran iguales.
            $_SESSION['error'] = 'No se realizaron cambios (posiblemente los datos son iguales).';
        }
    } catch (Exception $e) {
        error_log('DB Error actualizar_cuenta.php: ' . $e->getMessage());
        $_SESSION['error'] = 'Error al actualizar la cuenta.';
    }
} else {
    $_SESSION['errores'] = $errores;
}

header('Location: ' . $redirectTo);
exit;
?>