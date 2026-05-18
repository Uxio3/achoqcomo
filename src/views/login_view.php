<?php
// Al definir el titulo podemos hacer mas escalable el header.php 
// porque puede recibir en <title> $pageTitle o Acho Q Como
$pageTitle = "Iniciar Sesión | Acho Q Como";

//Incluimos el header, leerá la variable de arriba
include __DIR__ . '/../includes/header.php';
?>

<!-- Estructura del formulario, probando clases de boostrap (habría que añadir en el header la via CDN de bootstrap de css y en footer la de js) -->
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h3 class="text-center mb-4">Iniciar Sesión</h3>

                    <?php
                    //Si la variable error contiene algo, muestra el mensaje
                    if (isset($error)) { ?>
                        <div class="alert alert-danger">
                            <?php echo $error; ?>
                        </div>
                    <?php } ?>

                    <?php
                    //Si la variable success contiene algo, muestra el mensaje
                    if (isset($_SESSION["success"])) { 
                        //Almacenamos el mensaje en variable, para posteriormente borrarlo si el usuario cambia de página
                        $successMessage = $_SESSION["success"];
                        unset($_SESSION["success"]);
                        ?>
                        <div class="alert alert-success">
                            <?php echo $successMessage?>
                        </div>
                    <?php } ?>


                    <form action="login.php" method="post">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Entrar</button>
                        </div>
                    </form>

                    <div class="text-center mt-3">
                        <a href="register.php">¿No tienes cuenta? Regístrate</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
//Incluimos el footer.php donde se cerraria el html
include __DIR__ . '/../includes/footer.php';
?>