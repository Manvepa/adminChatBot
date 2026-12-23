<?php

declare(strict_types=1);

namespace App\Controllers;

final class HealthController
{
    /**
     * Muestra el estado general de los componentes del sistema.
     *
     * Permite el acceso a administradores y usuarios uploader.
     */
    public function index(): void
    {
        // Comprobar que exista una sesión autenticada.
        if (!\AuthService::isAuthenticated()) {
            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        // Consultar la información del usuario autenticado.
        $authResult = \AuthService::me();

        // Si la sesión dejó de ser válida, cerrar la sesión local.
        if (!$authResult['success']) {
            \AuthService::logout();

            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        // Verificar que el usuario tenga un rol permitido.
        $role = $authResult['user']['role'] ?? '';

        if (!in_array($role, ['admin', 'uploader'], true)) {
            http_response_code(403);
            exit('No tienes permisos para consultar el estado del sistema.');
        }

        // Obtener la información del usuario.
        $user = $authResult['user'];

        // Registrar la entrada al módulo Estado del sistema.
        // Un fallo de auditoría no debe impedir cargar la página.
        try {
            \AuthService::recordNavigation('system_status');
        } catch (\Throwable $exception) {
            // Mantener disponible el módulo si falla la auditoría.
        }

        // Obtener el token CSRF de la sesión PHP.
        $csrfToken = $_SESSION['csrf_token'] ?? '';

        // Identificar la página que se está mostrando.
        $currentPage = 'health';

        // Consultar el estado general del sistema mediante HealthService.
        $healthResult = \HealthService::getHealth();

        // Consultar la información específica del modelo de embeddings.
        $embeddingResult = \HealthService::getEmbeddingHealth();

        // Preparar los datos de las consultas.
        $healthData = $healthResult['data'] ?? [];
        $embeddingData = $embeddingResult['data'] ?? [];

        // Preparar los mensajes de error.
        $healthError = '';
        $embeddingError = '';

        if (!$healthResult['success']) {
            $healthError = $healthData['detail']
                ?? 'No fue posible consultar el estado general del sistema.';
        }

        if (!$embeddingResult['success']) {
            $embeddingError = $embeddingData['detail']
                ?? 'No fue posible consultar el estado del modelo de embeddings.';
        }

        // Capturar el contenido de la vista del estado del sistema.
        ob_start();

        require dirname(__DIR__) . '/Views/Pages/health.php';

        $pageContent = ob_get_clean();

        // Cargar el layout general del panel administrativo.
        require dirname(__DIR__) . '/Views/Layouts/dashboard.php';
    }

    /**
     * Construye una URL interna utilizando la ruta base de la aplicación.
     */
    private function appUrl(string $path = ''): string
    {
        $basePath = rtrim((string) config('app.base_path', ''), '/');

        return $basePath . '/' . ltrim($path, '/');
    }
}