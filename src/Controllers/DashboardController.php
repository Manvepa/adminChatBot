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
