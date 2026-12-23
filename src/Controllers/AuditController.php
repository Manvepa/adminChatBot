<?php

declare(strict_types=1);

namespace App\Controllers;

final class AuditController
{
    /**
     * Muestra los eventos de auditoría del sistema.
     *
     * Permite el acceso exclusivamente a administradores.
     * Admite filtros y paginación.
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

        // Verificar que el usuario tenga rol de administrador.
        $role = $authResult['user']['role'] ?? '';

        if ($role !== 'admin') {
            http_response_code(403);
            exit('No tienes permisos para consultar la auditoría.');
        }

        // Obtener la información del usuario.
        $user = $authResult['user'];

        // Obtener el token CSRF de la sesión PHP.
        $csrfToken = $_SESSION['csrf_token'] ?? '';

        // Identificar la página que se está mostrando.
        $currentPage = 'audit';

        /*
        |--------------------------------------------------------------------------
        | Obtener los filtros enviados mediante GET
        |--------------------------------------------------------------------------
        */

        // Leer únicamente valores escalares para evitar entradas inesperadas.
        $getFilter = static function (string $key): ?string {
            $value = $_GET[$key] ?? null;

            if (!is_string($value) && !is_int($value)) {
                return null;
            }

            $value = trim((string) $value);

            return $value !== '' ? $value : null;
        };

        // Preparar los filtros de consulta.
        $filters = [
            'limit' => $getFilter('limit') ?? '50',
            'offset' => $getFilter('offset') ?? '0',
            'actor_user_id' => $getFilter('actor_user_id'),
            'actor_username' => $getFilter('actor_username'),
            'event_type' => $getFilter('event_type'),
            'module' => $getFilter('module'),
            'result' => $getFilter('result'),
            'date_from' => $getFilter('date_from'),
            'date_to' => $getFilter('date_to'),
        ];

        /*
        |--------------------------------------------------------------------------
        | Consultar los eventos de auditoría
        |--------------------------------------------------------------------------
        */

        $auditResult = \AuditService::getEvents($filters);

        // Preparar los datos de la consulta.
        $auditData = $auditResult['data'] ?? [];

        // Preparar el mensaje de error.
        $auditError = '';

        if (!$auditResult['success']) {
            $auditError = $auditData['detail']
                ?? $auditResult['message']
                ?? 'No fue posible consultar los eventos de auditoría.';
        }

        // Capturar el contenido de la vista de auditoría.
        ob_start();

        require dirname(__DIR__) . '/Views/Pages/audit.php';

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
