<?php
// Al definir el titulo podemos hacer mas escalable el header.php 
// porque puede recibir en <title> $pageTitle o Acho Q Como
$pageTitle = "Registrarse | Acho Q Como";

//Incluimos el header, leerá la variable de arriba
include __DIR__ . '/../includes/header.php';
?>

<!-- Estructura del formulario, probando clases de boostrap (habría que añadir en el header la via CDN de bootstrap de css y en footer la de js) -->
<div class="container mt-5 mb-5 flex-grow-1">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h3 class="text-center mb-4">Registrarse</h3>


                    <?php
                    //Si la variable error contiene algo, muestra el mensaje
                    if (!empty($errores)) { ?>
                        <div class="alert alert-danger">
                            <?php
                            echo "<ul>";
                            foreach ($errores as $clave => $valor) {
                                echo "<li> $clave: $valor </li>";
                            }
                            echo "</ul>";
                            ?>
                        </div>
                    <?php }
                    if (!empty($errorRegisterUser)) { ?>
                        <div class="alert alert-danger">
                            <?php
                            echo "<ul>";
                            echo "<li>$errorRegisterUser</li>";
                            echo "</ul>";
                            ?>
                        </div>
                    <?php } ?>



                    <!--Formulario-->
                    <form action="register.php" method="post">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre</label>
                            <input type="text" name="nombre" class="form-control" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="passwordConfirm" class="form-label">Confirmar contraseña</label>
                            <input type="password" name="passwordConfirm" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="telefono" class="form-label">Teléfono</label>
                            <input type="tel" name="telefono" class="form-control" pattern="[0-9]{9}" required>
                        </div>
                        <div class="mb-3">
                            <label for="direccion" class="form-label">Dirección</label>
                            <input type="text" name="direccion" class="form-control" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Registrarse</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>


<?php
//Incluimos el footer.php donde se cerraria el html
include __DIR__ . '/../includes/footer.php';
?>