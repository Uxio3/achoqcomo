<?php
//Iniciamos la sesión
session_start();
require_once __DIR__ . '/../src/lib/auth.php'; // Cargamos funciones como loginUser

logOut();
