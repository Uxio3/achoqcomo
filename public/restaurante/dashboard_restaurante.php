<?php
/**
 * CONTROLADOR PRINCIPAL: Dashboard del Restaurante
 * Arquitectura (Patrón MVC): Este archivo actúa como el Controlador.
 * Se encarga de orquestar la lógica de negocio: valida la seguridad, 
 * solicita la información a la capa de datos (Modelo) y finalmente 
 * inyecta las variables resultantes en la interfaz gráfica (Vista).
 * * * BENEFICIO TÉCNICO: Aplica el principio de Separación de Responsabilidades (SoC),
 * manteniendo el archivo completamente libre de consultas SQL y etiquetas HTML.
 */

// SEGURIDAD Y CONTROL DE ACCESO
// Importamos la librería de autenticación.
require_once __DIR__ . '/../../src/lib/auth.php';
require_once __DIR__ . '/../../src/config/site_settings.php';

// Verificamos estrictamente que el usuario tenga el rol 'restaurante'.
// Si un cliente o admin intenta acceder a esta URL, el script detendrá 
// la ejecución y lo expulsará antes de cargar cualquier dato sensible.
checkRole('restaurante');

// IMPORTACIÓN DE DEPENDENCIAS (Modelo)
require_once __DIR__ . '/../../src/config/conexion-db.php';
require_once __DIR__ . '/../../src/lib/datos_restaurante.php';

// RESOLUCIÓN DE IDENTIDAD
// Obtenemos el ID del restaurante vinculado a esta sesión.
// Se realiza del lado del servidor para evitar vulnerabilidades de suplantación.
$usuario_id = $_SESSION['user_id'];
$id_restaurante = getIdRestauranteByUsuario($conn, $usuario_id);
$siteSettings = loadSiteSettings();
$servicioGlobalActivo = (bool) ($siteSettings['service_enabled'] ?? true);

// Control de Excepciones: Si el usuario tiene rol 'restaurante' pero su local
// fue borrado o aún no ha sido asignado en la BD, bloqueamos la carga del panel.
if (!$id_restaurante) {
    die("<div class='alert alert-danger'>Error: No tienes un restaurante asociado a tu cuenta. Contacta con el administrador del sistema.</div>");
}

// OBTENCION DE DATOS (Data Fetching)
// Recolectamos todas las métricas y datos necesarios en variables locales.
// Estas variables estarán disponibles automáticamente para la Vista.

// KPIs (Key Performance Indicators) para las tarjetas superiores
$estadoLocal = getEstadoLocal($conn, $id_restaurante);
$ingresosHoy = getIngresosHoyRestaurante($conn, $id_restaurante);
$platoEstrella = getPlatoMasVendido($conn, $id_restaurante);

// Tablas dinámicas principales
$pedidosActivos = getPedidosMonitor($conn, $id_restaurante);
$miCarta = getCartaRestaurante($conn, $id_restaurante);

// Datos auxiliares para modales y formularios
$categorias = getCategoriasRestaurante($conn, $id_restaurante);

// Historial económico
$misPagos = getPagosRestaurante($conn, $id_restaurante);

// Configuración e identidad corporativa
$miPerfil = getPerfilRestaurante($conn, $id_restaurante, $usuario_id);

// RENDERIZADO DE LA VISTA
// Importamos el archivo de la vista. En PHP, al hacer un require_once al final,
// el archivo requerido "hereda" todo el ámbito (scope) de las variables definidas arriba.
require_once __DIR__ . '/../../src/views/dashboard_restaurante_view.php';
?>