<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\CsrfMiddleware;

final class DocumentController
{
    /**
     * Muestra el listado de documentos disponibles.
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

        // Obtener la información del usuario.
        $user = $authResult['user'];

        // Identificar la página que se está mostrando.
        $currentPage = 'documents';

        // Obtener el token CSRF para los formularios.
        $csrfMiddleware = new CsrfMiddleware();
        $csrfToken = $csrfMiddleware->getToken();

        // Consultar los documentos mediante DocumentService.
        $documentsResult = \DocumentService::getDocuments([
            'limit' => 20,
            'offset' => 0,
        ]);

        // Preparar los datos de la vista.
        $documents = $documentsResult['data']['items'] ?? [];
        $totalDocuments = $documentsResult['data']['total'] ?? 0;

        $errorMessage = '';

        if (!$documentsResult['success']) {
            $errorMessage = $documentsResult['data']['detail']
                ?? 'No fue posible cargar los documentos.';
        }

        // Capturar el contenido de la vista de documentos.
        ob_start();

        require dirname(__DIR__) . '/Views/Pages/documents.php';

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
