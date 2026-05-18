-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 12-04-2026 a las 13:22:34
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `achoqcomo`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `admin_incidencias_pedido`
--

CREATE TABLE `admin_incidencias_pedido` (
  `id` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `estado_incidencia` enum('abierta','en_proceso','resuelta') DEFAULT 'abierta',
  `nota_admin` text DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `id` int(11) NOT NULL,
  `id_restaurante` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`id`, `id_restaurante`, `nombre`, `fecha_creacion`) VALUES
(1, 1, 'Hamburguesas', '2026-03-01 11:00:00'),
(2, 1, 'Bocadillos', '2026-03-01 11:00:00'),
(3, 2, 'Rolls', '2026-03-01 11:01:00'),
(4, 2, 'Street Food', '2026-03-01 11:01:00'),
(5, 3, 'Sushi', '2026-03-01 11:02:00'),
(6, 3, 'Pokes', '2026-03-01 11:02:00'),
(7, 4, 'Arroces', '2026-03-01 11:03:00'),
(8, 4, 'Wok', '2026-03-01 11:03:00'),
(9, 5, 'Asados', '2026-03-01 11:04:00'),
(10, 5, 'Platos Caseros', '2026-03-01 11:04:00'),
(11, 6, 'Tapas', '2026-03-01 11:05:00'),
(12, 6, 'Raciones', '2026-03-01 11:05:00'),
(13, 7, 'Bocatas', '2026-03-01 11:06:00'),
(14, 7, 'Burgers', '2026-03-01 11:06:00'),
(15, 8, 'Bocadillos Especiales', '2026-03-01 11:07:00'),
(16, 8, 'Entrantes', '2026-03-01 11:07:00'),
(17, 9, 'Pizzas Clasicas', '2026-03-01 11:08:00'),
(18, 9, 'Pizzas Gourmet', '2026-03-01 11:08:00'),
(19, 10, 'Pizzas Familiares', '2026-03-01 11:09:00'),
(20, 10, 'Complementos', '2026-03-01 11:09:00'),
(21, 11, 'Pasta', '2026-03-01 11:10:00'),
(22, 11, 'Pizzas Italianas', '2026-03-01 11:10:00'),
(23, 12, 'Carnes a la Brasa', '2026-03-01 11:11:00'),
(24, 12, 'Mediterraneo', '2026-03-01 11:11:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalles_pedido`
--

CREATE TABLE `detalles_pedido` (
  `id` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precio_unitario` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalles_pedido`
--

INSERT INTO `detalles_pedido` (`id`, `id_pedido`, `id_producto`, `cantidad`, `precio_unitario`) VALUES
(1, 1, 1, 1, 11.90),
(2, 1, 4, 2, 5.90),
(3, 2, 9, 1, 10.90),
(4, 2, 11, 1, 12.40),
(5, 3, 33, 1, 8.50),
(6, 3, 35, 1, 12.80),
(7, 3, 36, 1, 13.20),
(8, 4, 17, 1, 12.90),
(9, 4, 19, 1, 8.50),
(10, 5, 21, 1, 5.20),
(11, 5, 22, 1, 7.40),
(12, 5, 24, 1, 8.90),
(13, 6, 37, 1, 16.90),
(14, 6, 39, 1, 4.20),
(15, 6, 40, 1, 6.80),
(16, 7, 13, 1, 7.20),
(17, 7, 16, 1, 8.60),
(18, 7, 14, 1, 8.90),
(19, 8, 45, 1, 18.90),
(20, 8, 47, 1, 9.40),
(21, 8, 48, 1, 17.80),
(22, 9, 29, 1, 7.20),
(23, 9, 32, 1, 4.90),
(24, 10, 5, 1, 8.90),
(25, 10, 8, 1, 7.90);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `liquidaciones`
--

CREATE TABLE `liquidaciones` (
  `id` int(11) NOT NULL,
  `id_restaurante` int(11) NOT NULL,
  `mes` int(11) NOT NULL CHECK (`mes` between 1 and 12),
  `year` int(11) NOT NULL,
  `total_pedidos` int(11) NOT NULL DEFAULT 0,
  `total_pagado` decimal(10,2) NOT NULL DEFAULT 0.00,
  `comision_porcentaje` decimal(5,2) NOT NULL,
  `comision_total` decimal(10,2) NOT NULL,
  `estado` enum('pendiente','pagada','cancelada') DEFAULT 'pendiente',
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  `fecha_pago` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `liquidaciones`
--

INSERT INTO `liquidaciones` (`id`, `id_restaurante`, `mes`, `year`, `total_pedidos`, `total_pagado`, `comision_porcentaje`, `comision_total`, `estado`, `fecha_creacion`, `fecha_pago`) VALUES
(1, 1, 3, 2026, 1, 23.70, 12.00, 2.84, 'pagada', '2026-03-16 10:00:00', '2026-03-17 09:30:00'),
(2, 3, 3, 2026, 1, 22.30, 12.00, 2.68, 'pagada', '2026-03-16 10:05:00', '2026-03-17 09:35:00'),
(3, 10, 3, 2026, 1, 28.50, 12.00, 3.42, 'pagada', '2026-03-16 10:10:00', '2026-03-17 09:40:00'),
(4, 12, 3, 2026, 1, 36.70, 12.00, 4.40, 'pendiente', '2026-03-16 10:15:00', NULL),
(5, 4, 3, 2026, 0, 0.00, 12.00, 0.00, 'cancelada', '2026-03-16 10:20:00', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_restaurante` int(11) NOT NULL,
  `pago` decimal(10,2) NOT NULL,
  `metodo_pago` varchar(50) NOT NULL,
  `estado_pago` enum('pendiente','completado','fallido','reembolsado') DEFAULT 'pendiente',
  `fecha_pago` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pagos`
--

INSERT INTO `pagos` (`id`, `id_pedido`, `id_cliente`, `id_restaurante`, `pago`, `metodo_pago`, `estado_pago`, `fecha_pago`, `updated_at`) VALUES
(1, 1, 13, 1, 23.70, 'tarjeta', 'completado', '2026-03-10 14:45:00', NULL),
(2, 2, 14, 3, 22.30, 'bizum', 'completado', '2026-03-10 15:35:00', NULL),
(3, 3, 15, 9, 26.00, 'tarjeta', 'pendiente', '2026-03-11 20:25:00', NULL),
(4, 4, 16, 5, 21.40, 'efectivo', 'pendiente', '2026-03-12 14:00:00', NULL),
(5, 5, 17, 6, 18.10, 'tarjeta', 'pendiente', '2026-03-12 21:20:00', NULL),
(6, 6, 13, 10, 28.50, 'tarjeta', 'completado', '2026-03-13 22:20:00', NULL),
(7, 7, 14, 4, 17.90, 'bizum', 'reembolsado', '2026-03-13 14:20:00', NULL),
(8, 8, 15, 12, 36.70, 'tarjeta', 'completado', '2026-03-14 15:30:00', NULL),
(9, 9, 16, 8, 12.30, 'efectivo', 'pendiente', '2026-03-15 20:55:00', NULL),
(10, 10, 17, 2, 15.40, 'bizum', 'pendiente', '2026-03-15 21:25:00', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos`
--

CREATE TABLE `pedidos` (
  `id` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_restaurante` int(11) NOT NULL,
  `id_repartidor` int(11) DEFAULT NULL,
  `estado` enum('pendiente','en_revision_admin','aceptado_restaurante','rechazado_restaurante','preparado_restaurante','asignado_repartidor','en_camino','entregado','cancelado') DEFAULT 'pendiente',
  `total` decimal(10,2) NOT NULL,
  `direccion_entrega` varchar(500) NOT NULL,
  `hora_estimada_recogida` datetime DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pedidos`
--

INSERT INTO `pedidos` (`id`, `id_cliente`, `id_restaurante`, `id_repartidor`, `estado`, `total`, `direccion_entrega`, `hora_estimada_recogida`, `fecha_creacion`, `updated_at`) VALUES
(1, 13, 1, 18, 'entregado', 23.70, 'Calle del Pilar 3, Totana', '2026-03-10 14:20:00', '2026-03-10 13:35:00', NULL),
(2, 14, 3, 19, 'entregado', 22.30, 'Calle Santiago 12, Totana', '2026-03-10 15:10:00', '2026-03-10 14:25:00', NULL),
(3, 15, 9, 20, 'en_camino', 26.00, 'Avenida de Lorca 44, Totana', '2026-03-11 21:00:00', '2026-03-11 20:20:00', NULL),
(4, 16, 5, 21, 'asignado_repartidor', 21.40, 'Calle Alhama 9, Totana', '2026-03-12 14:45:00', '2026-03-12 13:55:00', NULL),
(5, 17, 6, NULL, 'preparado_restaurante', 18.10, 'Calle Estrecha 21, Totana', '2026-03-12 22:10:00', '2026-03-12 21:15:00', NULL),
(6, 13, 10, 22, 'entregado', 28.50, 'Calle del Pilar 3, Totana', '2026-03-13 22:00:00', '2026-03-13 21:05:00', NULL),
(7, 14, 4, 18, 'rechazado_restaurante', 17.90, 'Calle Santiago 12, Totana', '2026-03-13 14:00:00', '2026-03-13 13:20:00', NULL),
(8, 15, 12, 19, 'entregado', 36.70, 'Avenida de Lorca 44, Totana', '2026-03-14 15:05:00', '2026-03-14 14:10:00', NULL),
(9, 16, 8, NULL, 'pendiente', 12.30, 'Calle Alhama 9, Totana', NULL, '2026-03-15 20:50:00', NULL),
(10, 17, 2, 20, 'aceptado_restaurante', 15.40, 'Calle Estrecha 21, Totana', NULL, '2026-03-15 21:20:00', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `id` int(11) NOT NULL,
  `id_restaurante` int(11) NOT NULL,
  `id_categoria` int(11) DEFAULT NULL,
  `nombre` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL,
  `imagen` varchar(500) DEFAULT NULL,
  `disponible` tinyint(1) DEFAULT 1,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`id`, `id_restaurante`, `id_categoria`, `nombre`, `descripcion`, `precio`, `imagen`, `disponible`, `fecha_creacion`, `updated_at`) VALUES
(1, 1, 1, 'BGV Smash Doble', 'Doble carne, cheddar ahumado y salsa BGV.', 11.90, 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:00:00', NULL),
(2, 1, 1, 'Hamburguesa Totanera', 'Ternera, queso curado y cebolla caramelizada.', 10.50, 'https://images.unsplash.com/photo-1572802419224-296b0aeee0d9?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:00:00', NULL),
(3, 1, 2, 'Bocadillo Pollo Crispy', 'Pollo rebozado, lechuga y mayonesa de lima.', 7.80, 'https://images.unsplash.com/photo-1628294896516-4fefcfe6f5c1?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:00:00', NULL),
(4, 1, 2, 'Patatas BGV', 'Patatas gajo con bacon y salsa cheddar.', 5.90, 'https://images.unsplash.com/photo-1639744093405-8e900f6f7d77?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:00:00', NULL),
(5, 2, 3, 'Berlin Chicken Roll', 'Roll tostado con pollo marinado y col morada.', 8.90, 'https://images.unsplash.com/photo-1529006557810-274b9b2fc783?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:01:00', NULL),
(6, 2, 3, 'Falafel Street Roll', 'Falafel, hummus, pepino y salsa yogur.', 8.20, 'https://images.unsplash.com/photo-1619894991209-9f9694be045a?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:01:00', NULL),
(7, 2, 4, 'Loaded Fries Curry', 'Patatas con curry suave, cebolla frita y queso.', 6.50, 'https://images.unsplash.com/photo-1585109649139-366815a0d713?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:01:00', NULL),
(8, 2, 4, 'Bao de Cerdo', 'Dos baos de panceta lacada y encurtidos.', 7.90, 'https://images.unsplash.com/photo-1601315488950-3b5047998b38?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:01:00', NULL),
(9, 3, 5, 'Uramaki Salmon', '8 piezas de uramaki de salmón y aguacate.', 10.90, 'https://images.unsplash.com/photo-1553621042-f6e147245754?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:02:00', NULL),
(10, 3, 5, 'Nigiri Mix', '6 nigiris variados de salmón y atún.', 9.80, 'https://images.unsplash.com/photo-1611143669185-af224c5e3252?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:02:00', NULL),
(11, 3, 6, 'Poke Tropical', 'Arroz sushi, mango, salmón y edamame.', 12.40, 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:02:00', NULL),
(12, 3, 6, 'Poke Veggie', 'Base quinoa con tofu, zanahoria y pepino.', 11.20, 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:02:00', NULL),
(13, 4, 7, 'Arroz Tres Delicias', 'Arroz salteado con jamón york, guisantes y huevo.', 7.20, 'https://images.unsplash.com/photo-1512058564366-18510be2db19?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:03:00', NULL),
(14, 4, 7, 'Arroz con Pollo al Curry', 'Arroz meloso con pollo y curry suave.', 8.90, 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:03:00', NULL),
(15, 4, 8, 'Ternera con Bambu', 'Ternera salteada con bambú y salsa soja.', 9.70, 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:03:00', NULL),
(16, 4, 8, 'Noodles China City', 'Fideos salteados con verduras y pollo.', 8.60, 'https://images.unsplash.com/photo-1617093727343-374698b1b08d?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:03:00', NULL),
(17, 5, 9, 'Pollo Asado Entero', 'Pollo asado tradicional con patatas panadera.', 12.90, 'https://images.unsplash.com/photo-1598515214211-89d3c73ae83b?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:04:00', NULL),
(18, 5, 9, 'Costillas al Horno', 'Ración de costillas con salsa barbacoa.', 10.80, 'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:04:00', NULL),
(19, 5, 10, 'Lasaña Casera', 'Lasaña de carne gratinada al momento.', 8.50, 'https://images.unsplash.com/photo-1619895092538-128341789043?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:04:00', NULL),
(20, 5, 10, 'Albóndigas en Salsa', 'Albóndigas de ternera con tomate casero.', 7.90, 'https://images.unsplash.com/photo-1547592166-23ac45744acd?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:04:00', NULL),
(21, 6, 11, 'Ensaladilla D\'tablas', 'Ensaladilla rusa con ventresca y piparra.', 5.20, 'https://images.unsplash.com/photo-1543332164-6e82f355badc?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:05:00', NULL),
(22, 6, 11, 'Croquetas de Jamon', '8 croquetas caseras de jamón ibérico.', 7.40, 'https://images.unsplash.com/photo-1601050690597-df0568f70950?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:05:00', NULL),
(23, 6, 12, 'Calamares Andaluza', 'Calamares crujientes con limón.', 9.20, 'https://images.unsplash.com/photo-1625944230945-1b7dd3b949ab?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:05:00', NULL),
(24, 6, 12, 'Huevos Rotos con Jamon', 'Patatas fritas, huevos y jamón serrano.', 8.90, 'https://images.unsplash.com/photo-1608039829572-78524f79c4c7?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:05:00', NULL),
(25, 7, 13, 'Bocata Lomo Queso', 'Lomo plancha con queso semicurado.', 6.90, 'https://images.unsplash.com/photo-1482049016688-2d3e1b311543?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:06:00', NULL),
(26, 7, 13, 'Bocata Serranito', 'Lomo, pimiento verde y jamón serrano.', 7.50, 'https://images.unsplash.com/photo-1528735602780-2552fd46c7af?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:06:00', NULL),
(27, 7, 14, 'Burger El Bocao', 'Carne de vaca, cebolla crispy y salsa especial.', 9.60, 'https://images.unsplash.com/photo-1571091718767-18b5b1457add?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:06:00', NULL),
(28, 7, 14, 'Burger BBQ', 'Bacon, cheddar y salsa barbacoa ahumada.', 10.10, 'https://images.unsplash.com/photo-1553979459-d2229ba7433b?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:06:00', NULL),
(29, 8, 15, 'Bocata de Calamares', 'Calamares rebozados con mayonesa limón.', 7.20, 'https://images.unsplash.com/photo-1525755662778-989d0524087e?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:07:00', NULL),
(30, 8, 15, 'Bocata de Pechuga', 'Pechuga a la plancha con tomate y alioli suave.', 6.80, 'https://images.unsplash.com/photo-1509722747041-616f39b57569?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:07:00', NULL),
(31, 8, 16, 'Patatas Bravas', 'Patatas caseras con salsa brava de la casa.', 5.50, 'https://images.unsplash.com/photo-1518013431117-eb1465fa5752?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:07:00', NULL),
(32, 8, 16, 'Aros de Cebolla', 'Aros de cebolla en tempura ligera.', 4.90, 'https://images.unsplash.com/photo-1639744210755-9a1d680f056f?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:07:00', NULL),
(33, 9, 17, 'Margarita Tradicional', 'Tomate San Marzano, mozzarella y albahaca.', 8.50, 'https://images.unsplash.com/photo-1571407970349-bc81e7e96d47?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:08:00', NULL),
(34, 9, 17, 'Prosciutto', 'Tomate, mozzarella y jamón cocido.', 9.70, 'https://images.unsplash.com/photo-1598023696416-0193a0bcd302?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:08:00', NULL),
(35, 9, 18, 'Pizza Trufada', 'Setas, mozzarella y toque de aceite de trufa.', 12.80, 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:08:00', NULL),
(36, 9, 18, 'Pizza Burrata', 'Base roja, burrata fresca y pesto.', 13.20, 'https://images.unsplash.com/photo-1604382354936-07c5d9983bd3?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:08:00', NULL),
(37, 10, 19, 'Pizza Carbonara Familiar', 'Nata, bacon y champiñones tamaño familiar.', 16.90, 'https://images.unsplash.com/photo-1593560708920-61dd98c46a4e?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:09:00', NULL),
(38, 10, 19, 'Pizza 4 Quesos Familiar', 'Mozzarella, cheddar, azul y parmesano.', 17.50, 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:09:00', NULL),
(39, 10, 20, 'Pan de Ajo', 'Pan de ajo horneado con hierbas.', 4.20, 'https://images.unsplash.com/photo-1573140247632-f8fd74997d5c?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:09:00', NULL),
(40, 10, 20, 'Alitas BBQ', '8 alitas con salsa barbacoa.', 6.80, 'https://images.unsplash.com/photo-1562967916-eb82221dfb92?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:09:00', NULL),
(41, 11, 21, 'Spaghetti Carbonara', 'Pasta al dente con guanciale y pecorino.', 11.40, 'https://images.unsplash.com/photo-1621996346565-e3dbc646d9a9?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:10:00', NULL),
(42, 11, 21, 'Penne Arrabbiata', 'Penne con tomate picante y albahaca.', 10.30, 'https://images.unsplash.com/photo-1473093226795-af9932fe5856?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:10:00', NULL),
(43, 11, 22, 'Pizza Diavola', 'Salami picante, mozzarella y aceitunas negras.', 12.20, 'https://images.unsplash.com/photo-1628840042765-356cda07504e?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:10:00', NULL),
(44, 11, 22, 'Pizza Napoli', 'Anchoas, alcaparras y tomate italiano.', 11.80, 'https://images.unsplash.com/photo-1541745537411-b8046dc6d66c?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:10:00', NULL),
(45, 12, 23, 'Entrecot de Ternera', 'Entrecot a la brasa con patata asada.', 18.90, 'https://images.unsplash.com/photo-1558030006-450675393462?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:11:00', NULL),
(46, 12, 23, 'Secreto Iberico', 'Secreto ibérico con verduras salteadas.', 16.50, 'https://images.unsplash.com/photo-1544025162-d76694265947?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:11:00', NULL),
(47, 12, 24, 'Ensalada Mediterranea', 'Tomate, queso feta, pepino y aceituna negra.', 9.40, 'https://images.unsplash.com/photo-1498837167922-ddd27525d352?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:11:00', NULL),
(48, 12, 24, 'Pulpo a la Plancha', 'Pulpo dorado con crema de patata y pimentón.', 17.80, 'https://images.unsplash.com/photo-1611599537845-1c7aca0091c0?auto=format&fit=crop&w=1200&q=80', 1, '2026-03-01 12:11:00', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `restaurantes`
--

CREATE TABLE `restaurantes` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `nombre_restaurante` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `logo` varchar(500) DEFAULT NULL,
  `estado` enum('abierto','cerrado') DEFAULT 'cerrado',
  `direccion` varchar(500) NOT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `restaurantes`
--

INSERT INTO `restaurantes` (`id`, `usuario_id`, `nombre_restaurante`, `descripcion`, `logo`, `estado`, `direccion`, `fecha_creacion`, `updated_at`) VALUES
(1, 1, 'BGV | Gran Via', 'Hamburguesas premium y bocadillos a la plancha con servicio take away y delivery.', 'https://images.totanaalacarta.com/gran_via/logo_1747324360468.jpg', 'abierto', 'Calle Rambla de La Santa 2, Totana', '2026-03-01 10:00:00', NULL),
(2, 2, 'Berlin Street Roll', 'Rolls urbanos y street food de fusión con opciones rápidas para llevar.', 'https://images.totanaalacarta.com/uploads/img_1767895698426.jpg', 'abierto', 'Avenida Juan Carlos I 14, Totana', '2026-03-01 10:05:00', NULL),
(3, 3, 'Buru Sushi - Take Away', 'Sushi take away con elaboraciones japonesas y pokes frescos.', 'https://images.totanaalacarta.com/buru_sushi/logo_1671558772609.jpg', 'abierto', 'Calle Sol 8, Totana', '2026-03-01 10:10:00', NULL),
(4, 4, 'China City', 'Cocina asiática clásica con menús familiares y reparto a domicilio.', 'https://images.totanaalacarta.com/china_city/logo_1647986185519.jpg', 'abierto', 'Avenida Santa Eulalia 22, Totana', '2026-03-01 10:15:00', NULL),
(5, 5, 'Comidas para llevar - Asadero Merino', 'Asador y comidas para llevar con platos caseros diarios.', 'https://images.totanaalacarta.com/asadero_merino/logo_1739692053819.jpg', 'abierto', 'Calle Santomera 11, Totana', '2026-03-01 10:20:00', NULL),
(6, 6, 'D\'tablas', 'Tapas, raciones y montaditos para compartir.', 'https://images.totanaalacarta.com/d_tablas/logo_1603808991233.jpg', 'abierto', 'Calle General Aznar 6, Totana', '2026-03-01 10:25:00', NULL),
(7, 7, 'El Bocao', 'Bocadillos, hamburguesas y picoteo informal.', 'https://images.totanaalacarta.com/el_bocao/logo_1612276417196.jpg', 'abierto', 'Calle de La Hoya 4, Totana', '2026-03-01 10:30:00', NULL),
(8, 8, 'La Calle Bocateria', 'Bocatería de barrio con recetas clásicas y formato take away.', 'https://images.totanaalacarta.com/la_calle/logo_1648043589398.jpg', 'abierto', 'Plaza de la Constitución 5, Totana', '2026-03-01 10:35:00', NULL),
(9, 9, 'PizzaMania Take Away', 'Pizzería take away con masas artesanas y hornos de piedra.', 'https://images.totanaalacarta.com/pizzamania/logo_1634412080725.jpg', 'abierto', 'Calle Juan XXIII 13, Totana', '2026-03-01 10:40:00', NULL),
(10, 10, 'Pizzeria Cheese Pa', 'Especialistas en pizza al corte y menús familiares.', 'https://s3-eu-west-1.amazonaws.com/apptakeaway/images/cheespa/cheespa_logo.jpg', 'abierto', 'Calle Puente 7, Totana', '2026-03-01 10:45:00', NULL),
(11, 11, 'Pizzeria Tre Sorelle', 'Cocina italiana con pizzas clásicas, pastas y entrantes.', 'https://s3-eu-west-1.amazonaws.com/apptakeaway/images/tresorelle/tresorelle_logo.jpg', 'cerrado', 'Avenida Rambla de La Santa 18, Totana', '2026-03-01 10:50:00', NULL),
(12, 12, 'Restaurante La Lumbre', 'Brasa y cocina mediterránea con productos locales.', 'https://images.totanaalacarta.com/la_lumbre/logo_1740032136741.jpg', 'abierto', 'Carretera de Aledo km 1, Totana', '2026-03-01 10:55:00', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `restaurante_tipo`
--

CREATE TABLE `restaurante_tipo` (
  `id_restaurante` int(11) NOT NULL,
  `id_tipo` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `restaurante_tipo`
--

INSERT INTO `restaurante_tipo` (`id_restaurante`, `id_tipo`) VALUES
(1, 1),
(1, 2),
(2, 2),
(3, 3),
(4, 4),
(5, 8),
(5, 9),
(6, 7),
(7, 1),
(7, 2),
(8, 2),
(9, 5),
(10, 5),
(11, 5),
(11, 6),
(12, 8),
(12, 10);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_restaurante`
--

CREATE TABLE `tipo_restaurante` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tipo_restaurante`
--

INSERT INTO `tipo_restaurante` (`id`, `nombre`) VALUES
(8, 'Asados'),
(2, 'Bocadillos'),
(4, 'Comida Asiática'),
(9, 'Comida Casera'),
(1, 'Hamburguesas'),
(10, 'Mediterráneo'),
(6, 'Pasta'),
(5, 'Pizzas'),
(3, 'Sushi'),
(7, 'Tapas');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nombre_completo` varchar(255) NOT NULL,
  `tlf` varchar(20) DEFAULT NULL,
  `direccion` varchar(500) DEFAULT NULL,
  `rol` enum('cliente','restaurante','repartidor','admin') NOT NULL,
  `usuario_activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `email`, `password`, `nombre_completo`, `tlf`, `direccion`, `rol`, `usuario_activo`, `fecha_creacion`) VALUES
(1, 'bgv@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'BGV | Gran Via', '968420101', 'Calle Rambla de La Santa 2, Totana', 'restaurante', 1, '2026-03-01 09:00:00'),
(2, 'berlinstreetroll@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Berlin Street Roll', '968420102', 'Avenida Juan Carlos I 14, Totana', 'restaurante', 1, '2026-03-01 09:05:00'),
(3, 'burusushi@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Buru Sushi - Take Away', '968420103', 'Calle Sol 8, Totana', 'restaurante', 1, '2026-03-01 09:10:00'),
(4, 'chinacity@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'China City', '968420104', 'Avenida Santa Eulalia 22, Totana', 'restaurante', 1, '2026-03-01 09:15:00'),
(5, 'asaderomerino@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Comidas para llevar - Asadero Merino', '968420105', 'Calle Santomera 11, Totana', 'restaurante', 1, '2026-03-01 09:20:00'),
(6, 'dtablas@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'D\'tablas', '968420106', 'Calle General Aznar 6, Totana', 'restaurante', 1, '2026-03-01 09:25:00'),
(7, 'elbocao@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'El Bocao', '968420107', 'Calle de La Hoya 4, Totana', 'restaurante', 1, '2026-03-01 09:30:00'),
(8, 'lacallebocateria@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'La Calle Bocateria', '968420108', 'Plaza de la Constitución 5, Totana', 'restaurante', 1, '2026-03-01 09:35:00'),
(9, 'pizzamania@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'PizzaMania Take Away', '968420109', 'Calle Juan XXIII 13, Totana', 'restaurante', 1, '2026-03-01 09:40:00'),
(10, 'cheesepa@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pizzeria Cheese Pa', '968420110', 'Calle Puente 7, Totana', 'restaurante', 1, '2026-03-01 09:45:00'),
(11, 'tresorelle@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pizzeria Tre Sorelle', '968420111', 'Avenida Rambla de La Santa 18, Totana', 'restaurante', 1, '2026-03-01 09:50:00'),
(12, 'lalumbre@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Restaurante La Lumbre', '968420112', 'Carretera de Aledo km 1, Totana', 'restaurante', 1, '2026-03-01 09:55:00'),
(13, 'ana.marin@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ana Marin Lopez', '622001001', 'Calle del Pilar 3, Totana', 'cliente', 1, '2026-03-02 11:00:00'),
(14, 'jose.romero@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jose Romero Garcia', '622001002', 'Calle Santiago 12, Totana', 'cliente', 1, '2026-03-02 11:10:00'),
(15, 'laura.cano@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Laura Cano Martinez', '622001003', 'Avenida de Lorca 44, Totana', 'cliente', 1, '2026-03-02 11:20:00'),
(16, 'pablo.fuentes@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pablo Fuentes Navarro', '622001004', 'Calle Alhama 9, Totana', 'cliente', 1, '2026-03-02 11:30:00'),
(17, 'maria.sanchez@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Maria Sanchez Ros', '622001005', 'Calle Estrecha 21, Totana', 'cliente', 1, '2026-03-02 11:40:00'),
(18, 'repartidor.alberto@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alberto Mula Ortega', '611900001', 'Calle Mayor Sevilla 6, Totana', 'repartidor', 1, '2026-03-03 08:00:00'),
(19, 'repartidor.sergio@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sergio Paredes Ortiz', '611900002', 'Calle Santa Barbara 10, Totana', 'repartidor', 1, '2026-03-03 08:05:00'),
(20, 'repartidor.nuria@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nuria Cegarra Ruiz', '611900003', 'Avenida Rambla de La Santa 30, Totana', 'repartidor', 1, '2026-03-03 08:10:00'),
(21, 'repartidor.david@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David Lorente Bernal', '611900004', 'Calle Pedro Buendia 15, Totana', 'repartidor', 1, '2026-03-03 08:15:00'),
(22, 'repartidor.noelia@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Noelia Alcaraz Mendez', '611900005', 'Calle Huerto 2, Totana', 'repartidor', 1, '2026-03-03 08:20:00'),
(23, 'admin1@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin Plataforma 1', '600000001', 'Oficina AchoQComo, Totana', 'admin', 1, '2026-03-04 09:00:00'),
(24, 'admin2@achoqcomo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin Plataforma 2', '600000002', 'Oficina AchoQComo, Totana', 'admin', 1, '2026-03-04 09:05:00'),
(25, 'fermolina.villa@gmail.com', '$2y$10$zRhBG3u6qQl9Ohbl5QvgXeC0m2ycvLQrBjBS.nYeRuPjEw2rciv2e', 'Fernando', '744486049', 'Camilo José Cela, 31', 'cliente', 1, '2026-04-01 19:47:21');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `admin_incidencias_pedido`
--
ALTER TABLE `admin_incidencias_pedido`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `id_pedido` (`id_pedido`),
  ADD KEY `estado_incidencia` (`estado_incidencia`);

--
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_restaurante` (`id_restaurante`);

--
-- Indices de la tabla `detalles_pedido`
--
ALTER TABLE `detalles_pedido`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_pedido` (`id_pedido`),
  ADD KEY `id_producto` (`id_producto`);

--
-- Indices de la tabla `liquidaciones`
--
ALTER TABLE `liquidaciones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_liquidacion` (`id_restaurante`,`mes`,`year`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `id_pedido` (`id_pedido`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_restaurante` (`id_restaurante`);

--
-- Indices de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_restaurante` (`id_restaurante`),
  ADD KEY `id_repartidor` (`id_repartidor`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_restaurante` (`id_restaurante`),
  ADD KEY `id_categoria` (`id_categoria`);

--
-- Indices de la tabla `restaurantes`
--
ALTER TABLE `restaurantes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `restaurante_tipo`
--
ALTER TABLE `restaurante_tipo`
  ADD PRIMARY KEY (`id_restaurante`,`id_tipo`),
  ADD KEY `id_tipo` (`id_tipo`);

--
-- Indices de la tabla `tipo_restaurante`
--
ALTER TABLE `tipo_restaurante`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `admin_incidencias_pedido`
--
ALTER TABLE `admin_incidencias_pedido`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT de la tabla `detalles_pedido`
--
ALTER TABLE `detalles_pedido`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT de la tabla `liquidaciones`
--
ALTER TABLE `liquidaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT de la tabla `restaurantes`
--
ALTER TABLE `restaurantes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `tipo_restaurante`
--
ALTER TABLE `tipo_restaurante`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `admin_incidencias_pedido`
--
ALTER TABLE `admin_incidencias_pedido`
  ADD CONSTRAINT `admin_incidencias_pedido_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD CONSTRAINT `categorias_ibfk_1` FOREIGN KEY (`id_restaurante`) REFERENCES `restaurantes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `detalles_pedido`
--
ALTER TABLE `detalles_pedido`
  ADD CONSTRAINT `detalles_pedido_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detalles_pedido_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `liquidaciones`
--
ALTER TABLE `liquidaciones`
  ADD CONSTRAINT `liquidaciones_ibfk_1` FOREIGN KEY (`id_restaurante`) REFERENCES `restaurantes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `pagos_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pagos_ibfk_2` FOREIGN KEY (`id_cliente`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pagos_ibfk_3` FOREIGN KEY (`id_restaurante`) REFERENCES `restaurantes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD CONSTRAINT `pedidos_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pedidos_ibfk_2` FOREIGN KEY (`id_restaurante`) REFERENCES `restaurantes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pedidos_ibfk_3` FOREIGN KEY (`id_repartidor`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `productos`
--
ALTER TABLE `productos`
  ADD CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`id_restaurante`) REFERENCES `restaurantes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `productos_ibfk_2` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `restaurantes`
--
ALTER TABLE `restaurantes`
  ADD CONSTRAINT `restaurantes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `restaurante_tipo`
--
ALTER TABLE `restaurante_tipo`
  ADD CONSTRAINT `restaurante_tipo_ibfk_1` FOREIGN KEY (`id_restaurante`) REFERENCES `restaurantes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `restaurante_tipo_ibfk_2` FOREIGN KEY (`id_tipo`) REFERENCES `tipo_restaurante` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
