# Carpeta Pública (ZONA PÚBLICA / ACCESO WEB)

Es la única carpeta accesible por el navegador. Aquí residen los controladores que reciben las visitas.

## Controladores Principales

Archivos que reciben la petición y cargan datos.

- [ ] **index.php**: Página de Inicio.
- [X] **login.php**: Controlador de Login.
- [X] **carta_restaurante.php**: Muestra la ficha de 1 restaurante y sus platos.
- [ ] **carrito.php**: Página resumen del pedido.
- [X] **register.php**: Resgistro de usuarios.
- [X] **logOut.php**: Cierre de sesión.

## Subcarpetas de Recursos

- [ ] **assets/**: Archivos estáticos (CSS, JS, Imágenes).
- [ ] **uploads/**: Archivos subidos dinámicamente (fotos de platos).
- [ ] **api/**: Endpoints para AJAX (devuelven JSON, no HTML).
  - [x] `add_plato.php`: Añade un plato a la carta de un restaurante.
  - [X] `delete_plato.php`: Borra un plato de la carta de un restaurante.
  - [X] `edit_plato.php`: Edita un plato de la carta de un restaurante.
  - [X] `get_notificaciones.php`: Busca nuevos pedidos en la base de datos para notificar al restaurante.
  - [X] `get_pedidos`: Busca nuevos pedidos en la base de datos.
  - [X] `toggle_plato.php`: Cambia la disponibilidad de un plato de la carta de un restaurante.
  - [X] `toggle_estado.php`: Cambia el estado de un restaurante 'abierto' o 'cerrado'.
  - [X] `update_pedido.php`: Cambia el estado de un pedido.
  - [X] `update_perfil.php`: Permite cambiar los datos de perfil de un restaurante.
  - [ ] `cart_add.php`: Procesa añadir al carrito.
  - [ ] `search.php`: Buscador en tiempo real.

## Paneles por Rol (Estructura interna)

- [ ] **/admin**: Dashboard para el administrador.
- [X] **/restaurante**: Gestión para dueños de restaurantes.
- [ ] **/repartidor**: Interfaz para repartidores.
- [ ] **/cliente**: Interfaz para clientes.
