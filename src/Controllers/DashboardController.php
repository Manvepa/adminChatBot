<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\CsrfMiddleware;

final class DashboardController
{
    /**
     * Muestra el Dashboard del panel administrativo.
     */
    public function index(): void
    {
        // Comprobar que exista una sesión autenticada.
        if (!\AuthService::isAuthenticated()) {
            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        // Consultar los datos actuales del usuario en FastAPI.
        $result = \AuthService::me();

        // Si la sesión dejó de ser válida, cerrar la sesión local.
        if (!$result['success']) {
            \AuthService::logout();

            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        // Obtener la información del usuario autenticado.
        $user = $result['user'];

        // Registrar la entrada del usuario al Dashboard.
        // Un fallo de auditoría no debe impedir cargar el módulo.
        try {
            \AuthService::recordNavigation('dashboard');
        } catch (\Throwable $exception) {
            // Mantener disponible el Dashboard si falla la auditoría.
        }

        // Consultar el estado general del chatbot mediante FastAPI.
        $chatbotStatus = 'unavailable';

        try {
            $healthResult = \AuthService::requestAuthenticated(
                'GET',
                '/health'
            );

            // Verificar que el sistema y el chatbot estén operativos.
            if (
                $healthResult['success'] &&
                ($healthResult['data']['status'] ?? null) === 'ok' &&
                ($healthResult['data']['chatbot']['status'] ?? null) === 'ready'
            ) {
                $chatbotStatus = 'active';
            }
        } catch (\Throwable $exception) {
            // Evitar que un fallo del servicio afecte la carga del Dashboard.
            $chatbotStatus = 'unavailable';
        }

        // Consultar el total de documentos registrados mediante FastAPI.
        $totalDocuments = null;

        try {
            $documentsResult = \DocumentService::getDocuments([
                'limit' => 1,
                'offset' => 0,
            ]);

            // Obtener el total únicamente si la consulta fue exitosa.
            if (
                $documentsResult['success'] &&
                isset($documentsResult['data']['total']) &&
                is_numeric($documentsResult['data']['total'])
            ) {
                $totalDocuments = (int) $documentsResult['data']['total'];
            }
        } catch (\Throwable $exception) {
            // Mantener disponible el Dashboard si falla la consulta.
            $totalDocuments = null;
        }

        // Consultar el total de usuarios registrados, únicamente para administradores.
        $totalUsers = null;

        if ($user['role'] === 'admin') {
            try {
                $usersResult = \AuthService::requestAuthenticated(
                    'GET',
                    '/auth/users?limit=1&offset=0'
                );

                // Obtener el total únicamente si la consulta fue exitosa.
                if (
                    $usersResult['success'] &&
                    isset($usersResult['data']['total']) &&
                    is_numeric($usersResult['data']['total'])
                ) {
                    $totalUsers = (int) $usersResult['data']['total'];
                }
            } catch (\Throwable $exception) {
                // Mantener disponible el Dashboard si falla la consulta.
                $totalUsers = null;
            }
        }

        // Consultar las últimas 10 actividades de auditoría.
        // Esta información está disponible exclusivamente para administradores.
        $recentActivities = [];

        if ($user['role'] === 'admin') {
            try {
                $auditResult = \AuthService::requestAuthenticated(
                    'GET',
                    '/audit/events?limit=10&offset=0'
                );

                // Obtener los eventos únicamente si la consulta fue exitosa.
                if (
                    $auditResult['success'] &&
                    isset($auditResult['data']['items']) &&
                    is_array($auditResult['data']['items'])
                ) {
                    $recentActivities = $auditResult['data']['items'];
                }
            } catch (\Throwable $exception) {
                // Un fallo de auditoría no debe impedir cargar el Dashboard.
                $recentActivities = [];
            }
        }

        // Identificar la página que se está mostrando.
        $currentPage = 'dashboard';

        // Obtener el token CSRF para los formularios del Layout.
        $csrfMiddleware = new CsrfMiddleware();
        $csrfToken = $csrfMiddleware->getToken();

        // Capturar el contenido de la vista del Dashboard.
        ob_start();

        require dirname(__DIR__) . '/Views/Pages/dashboard.php';

        $pageContent = ob_get_clean();

        // Cargar el Layout general del panel administrativo.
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