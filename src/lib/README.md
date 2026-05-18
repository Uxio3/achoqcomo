# Librería (Lógica pura y Funciones)

Aquí reside la lógica, las consultas SQL y las reglas de negocio.
**Regla TFG:** Aquí NO debe haber HTML.

## Archivos del Sistema

- [x] **auth.php**: (Equivalente a `users.php` en la guía).
- [x] Función `loginUser()`: Verifica credenciales y estado.
- [x] Función `registerUser()`: Crea nuevos usuarios.
- [x] Función `logOut()`: Cierra la sesión.
- [x] Función `checkRole()`: Seguridad, comprueba el rol.

- [x] **datos_restaurante.php**: Contiene las funciones para manejar la lógica dentro del dashboard_restaurante.php.
- [x] Función `getIdRestauranteByUsuario()`: Obtiene el id del restaurante del usuario.
- [x] Función `getEstadoLocal()`: Obtiene el estado del local.
- [x] Función `toggleEstadoLocal()`: Cambia el estado del local 'abierto' a 'cerrado'.
- [x] Función `getIngresosHoyRestaurante()`: Obtiene los ingresos del día.
- [x] Función `getPlatoMasVendido()`: Obtiene el plato más vendido.
- [x] Función `getPedidosMonitor()`: Obtiene los pedidos pendientes.
- [x] Función `getCartaRestaurante()`: Obtiene la carta de un restaurante.
- [x] Función `toggleDisponibilidadPlato()`: Cambia de 1 a 0, disponibilidad del producto.
- [x] Función `getCategoriasRestaurante()`: Obtiene todas las categorias por restaurante.
- [x] Función `addPlatoRestaurante()`: Añade un plato.
- [x] Función `updatePlatoRestaurante()`: Edita un plato.
- [x] Función `deletePlatoRestaurante()`: Elimina un plato.
- [x] Función `updateEstadoPedido()`: Cambia el estado de los pedidos.
- [x] Función `getPagosRestaurante()`: Obtener el historial de liquidaciones/pagos del restaurante.
- [x] Función `getPerfilRestaurante()`: Obtener todos los datos del perfil del restaurante.
- [x] Función `updatePerfilRestaurante()`: Actualizar los datos del perfil del restaurante.
- [x] Función `updateLogoRestaurante()`: Actualizar el logo del restaurante.

- [ ] **catalog.php**: Funciones para obtener restaurantes y productos.
- [ ] Función `getRestaurantes()`.
- [ ] Función `getPlatos($id_restaurante)`.

- [ ] **orders.php**: Lógica para procesar pedidos y carritos.
