<?php

/**
 * Helpers comunes para endpoints de admin:
 * - detección AJAX
 * - respuestas JSON consistentes
 * - redirección clásica
 * - validación de método HTTP
 */

function adminIsAjaxRequest(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

/**
 * Respuesta JSON estandarizada para endpoints admin.
 */
function adminRespondJson(int $statusCode, array $payload): void
{
    header('Content-Type: application/json');
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

/**
 * Redirección simple y finalización del script.
 */
function adminRedirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Valida método HTTP requerido.
 * - En AJAX devuelve 405 JSON.
 * - En navegación clásica redirige a URL segura.
 */
function adminRequireMethod(string $requiredMethod, string $redirectUrlOnFail = '/admin/dashboard_admin.php'): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') === strtoupper($requiredMethod)) {
        return;
    }

    if (adminIsAjaxRequest()) {
        adminRespondJson(405, ['success' => false, 'message' => 'Método no permitido']);
    }

    adminRedirect($redirectUrlOnFail);
}

?>
