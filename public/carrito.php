<?php
// public/carrito.php

require_once __DIR__ . '/../src/lib/auth.php';
checkRole('cliente');

require_once __DIR__ . '/../src/views/carrito_view.php';
?>
