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
     * Recibe y procesa la carga de un documento.
     *
     * Permite que administradores y usuarios uploader
     * incorporen documentos a la base de conocimiento.
     */
    public function upload(): void
    {
        // Validar que la solicitud utilice el método POST.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        // Comprobar que exista una sesión autenticada.
        if (!\AuthService::isAuthenticated()) {
            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        // Consultar el usuario autenticado.
        $authResult = \AuthService::me();

        // Si la sesión dejó de ser válida, cerrar la sesión local.
        if (!$authResult['success']) {
            \AuthService::logout();

            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        // Recuperar el archivo enviado desde el formulario.
        $uploadedFile = $_FILES['file'] ?? null;

        // Validar que se haya seleccionado un archivo.
        if (!is_array($uploadedFile)) {
            $_SESSION['document_flash'] = [
                'type' => 'error',
                'message' => 'Debes seleccionar un archivo.',
            ];

            header('Location: ' . $this->appUrl('/documents'));
            exit;
        }

        // Validar el resultado de la carga realizada por PHP.
        if (($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['document_flash'] = [
                'type' => 'error',
                'message' => 'No fue posible recibir el archivo. Verifica su tamaño e inténtalo nuevamente.',
            ];

            header('Location: ' . $this->appUrl('/documents'));
            exit;
        }

        // Obtener el nombre o descripción del documento.
        $sourceLabel = trim((string) ($_POST['source_label'] ?? ''));

        // Validar el nombre descriptivo.
        if ($sourceLabel === '' || mb_strlen($sourceLabel, 'UTF-8') > 100) {
            $_SESSION['document_flash'] = [
                'type' => 'error',
                'message' => 'El nombre o descripción es obligatorio y no puede superar los 100 caracteres.',
            ];

            header('Location: ' . $this->appUrl('/documents'));
            exit;
        }

        // Recuperar la ruta temporal y el nombre original del archivo.
        $temporaryPath = (string) ($uploadedFile['tmp_name'] ?? '');
        $originalFilename = (string) ($uploadedFile['name'] ?? '');

        // Verificar que PHP haya recibido correctamente el archivo.
        if (
            $temporaryPath === ''
            || !is_uploaded_file($temporaryPath)
            || $originalFilename === ''
        ) {
            $_SESSION['document_flash'] = [
                'type' => 'error',
                'message' => 'El archivo recibido no es válido.',
            ];

            header('Location: ' . $this->appUrl('/documents'));
            exit;
        }

        // Enviar el documento al servicio encargado de comunicarse con FastAPI.
        try {
            $result = \DocumentService::uploadDocument(
                $temporaryPath,
                $originalFilename,
                $sourceLabel
            );

            // Preparar el mensaje según el resultado de la operación.
            if ($result['success']) {
                $_SESSION['document_flash'] = [
                    'type' => 'success',
                    'message' => 'El documento se cargó y procesó correctamente.',
                ];
            } else {
                $_SESSION['document_flash'] = [
                    'type' => 'error',
                    'message' => $result['data']['detail']
                        ?? 'No fue posible cargar el documento.',
                ];
            }
        } catch (\Throwable $exception) {
            $_SESSION['document_flash'] = [
                'type' => 'error',
                'message' => 'Ocurrió un error inesperado al cargar el documento.',
            ];
        }

        // Regresar al listado para visualizar el resultado.
        header('Location: ' . $this->appUrl('/documents'));
        exit;
    }


    /**
     * Elimina un documento registrado.
     *
     * Esta operación está restringida a administradores.
     */
    public function delete(): void
    {
        // Comprobar que exista una sesión autenticada.
        if (!\AuthService::isAuthenticated()) {
            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        // Consultar el usuario autenticado.
        $authResult = \AuthService::me();

        if (!$authResult['success']) {
            \AuthService::logout();

            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        // Verificar nuevamente que el usuario sea administrador.
        if (($authResult['user']['role'] ?? '') !== 'admin') {
            http_response_code(403);
            exit('No tienes permisos para eliminar documentos.');
        }

        // Validar que la solicitud utilice el método POST.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        // Obtener y validar el identificador del documento.
        $documentId = filter_input(
            INPUT_POST,
            'document_id',
            FILTER_VALIDATE_INT
        );

        if ($documentId === false || $documentId === null || $documentId <= 0) {
            $_SESSION['document_flash'] = [
                'type' => 'error',
                'message' => 'El identificador del documento no es válido.',
            ];

            header('Location: ' . $this->appUrl('/documents'));
            exit;
        }

        // Solicitar la eliminación mediante DocumentService.
        try {
            $result = \DocumentService::deleteDocument($documentId);

            if ($result['success']) {
                $_SESSION['document_flash'] = [
                    'type' => 'success',
                    'message' => 'El documento se eliminó correctamente.',
                ];
            } else {
                $_SESSION['document_flash'] = [
                    'type' => 'error',
                    'message' => $result['data']['detail']
                        ?? 'No fue posible eliminar el documento.',
                ];
            }
        } catch (\Throwable $exception) {
            $_SESSION['document_flash'] = [
                'type' => 'error',
                'message' => 'Ocurrió un error al intentar eliminar el documento.',
            ];
        }

        // Regresar al listado de documentos.
        header('Location: ' . $this->appUrl('/documents'));
        exit;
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
