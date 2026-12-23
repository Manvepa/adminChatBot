<?php

declare(strict_types=1);

namespace App\Controllers;

final class ChatController
{
    /**
     * Muestra el listado de conversaciones registradas.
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
            exit('No tienes permisos para consultar las conversaciones.');
        }

        // Obtener la información del usuario.
        $user = $authResult['user'];

        // Registrar la entrada del usuario al módulo Chat.
        // Un fallo de auditoría no debe impedir cargar el módulo.
        try {
            \AuthService::recordNavigation('chat');
        } catch (\Throwable $exception) {
            // Mantener disponible el módulo si falla la auditoría.
        }

        // Obtener el token CSRF de la sesión PHP.
        $csrfToken = $_SESSION['csrf_token'] ?? '';

        // Identificar la página que se está mostrando.
        $currentPage = 'chat';

        // Consultar las conversaciones mediante ChatService.
        $conversationsResult = \ChatService::getConversations([
            'limit' => 20,
            'offset' => 0,
        ]);

        // Preparar los datos de la vista.
        $conversations = $conversationsResult['data']['items'] ?? [];
        $totalConversations = $conversationsResult['data']['total'] ?? 0;

        $errorMessage = '';

        if (!$conversationsResult['success']) {
            $errorMessage = $conversationsResult['data']['detail']
                ?? 'No fue posible cargar las conversaciones.';
        }

        // Capturar el contenido de la vista de conversaciones.
        ob_start();

        require dirname(__DIR__) . '/Views/Pages/chat.php';

        $pageContent = ob_get_clean();

        // Cargar el layout general del panel administrativo.
        require dirname(__DIR__) . '/Views/Layouts/dashboard.php';
    }


    /**
     * Consulta y muestra los mensajes de una conversación.
     *
     * Permite el acceso a administradores y usuarios uploader.
     */
    public function messages(): void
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
            exit('No tienes permisos para consultar los mensajes.');
        }

        // Obtener el identificador de la conversación.
        $sessionId = trim((string) ($_GET['session_id'] ?? ''));

        if ($sessionId === '') {
            header('Location: ' . $this->appUrl('/chat'));
            exit;
        }

        // Consultar los mensajes mediante ChatService.
        $messagesResult = \ChatService::getMessages(
            $sessionId,
            [
                'limit' => 100,
                'offset' => 0,
            ]
        );

        // Preparar los datos de la vista.
        $messages = $messagesResult['data']['items'] ?? [];

        $errorMessage = '';

        if (!$messagesResult['success']) {
            $errorMessage = $messagesResult['data']['detail']
                ?? 'No fue posible cargar los mensajes de la conversación.';
        } else {
            // Registrar la visualización de la conversación.
            // No se envía el session_id ni el contenido de los mensajes.
            // Un fallo de auditoría no debe impedir mostrar la conversación.
            try {
                \AuthService::recordConversationViewed();
            } catch (\Throwable $exception) {
                // Mantener disponible la conversación si falla la auditoría.
            }
        }

        // Identificar la página que se está mostrando.
        $currentPage = 'chat';

        // Obtener la información del usuario.
        $user = $authResult['user'];

        // Obtener el token CSRF de la sesión PHP.
        $csrfToken = $_SESSION['csrf_token'] ?? '';

        // Capturar el contenido de la vista de mensajes.
        ob_start();

        require dirname(__DIR__) . '/Views/Pages/chat-messages.php';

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
