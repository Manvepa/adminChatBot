<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\CsrfMiddleware;

final class AuthController
{
    /**
     * Muestra el formulario de inicio de sesión.
     */
    public function showLogin(): void
    {
        // Comprobar si ya existe una sesión autenticada.
        if (\AuthService::isAuthenticated()) {
            header('Location: ' . $this->appUrl('/'));
            exit;
        }

        // Obtener el token CSRF de la sesión actual.
        $csrfMiddleware = new CsrfMiddleware();
        $csrfToken = $csrfMiddleware->getToken();

        // Inicializar el mensaje de error.
        $errorMessage = '';

        // Capturar el contenido del formulario de login.
        ob_start();

        require dirname(__DIR__) . '/Views/login.php';

        $pageContent = ob_get_clean();

        // Renderizar el formulario dentro del layout de autenticación.
        require dirname(__DIR__) . '/Views/Layouts/auth.php';
    }

    /**
     * Procesa las credenciales enviadas desde el formulario.
     */
    public function login(): void
    {
        // Garantizar que la sesión esté iniciada.
        \AuthService::isAuthenticated();

        // Obtener y validar los datos recibidos.
        $username = $_POST['username'] ?? null;
        $password = $_POST['password'] ?? null;

        if (
            !is_string($username) ||
            !is_string($password) ||
            trim($username) === '' ||
            $password === ''
        ) {
            http_response_code(422);

            $this->showLoginWithError(
                'Debes proporcionar un usuario y una contraseña válidos.'
            );

            return;
        }

        // Delegar la autenticación al servicio.
        $result = \AuthService::login(trim($username), $password);

        // Redirigir al Dashboard cuando la autenticación sea exitosa.
        if ($result['success'] ?? false) {
            header('Location: ' . $this->appUrl('/'));
            exit;
        }

        // Mostrar un mensaje genérico para no revelar información
        // sobre la existencia o validez de usuarios específicos.
        http_response_code(401);

        $this->showLoginWithError(
            'No fue posible iniciar sesión. Verifica tus credenciales e inténtalo nuevamente.'
        );
    }

    /**
     * Cierra la sesión del usuario y revoca sus tokens.
     */
    public function logout(): void
    {
        // Cerrar la sesión y revocar los tokens en FastAPI.
        \AuthService::logout();

        // Regresar al formulario de inicio de sesión.
        header('Location: ' . $this->appUrl('/login'));
        exit;
    }

    /**
     * Vuelve a mostrar el formulario conservando el mensaje de error.
     */
    private function showLoginWithError(string $message): void
    {
        // Garantizar que la sesión esté iniciada.
        \AuthService::isAuthenticated();

        // Preparar los datos necesarios para la vista.
        $errorMessage = $message;

        $csrfMiddleware = new CsrfMiddleware();
        $csrfToken = $csrfMiddleware->getToken();

        // Capturar el contenido del formulario de login.
        ob_start();

        require dirname(__DIR__) . '/Views/login.php';

        $pageContent = ob_get_clean();

        // Renderizar el formulario dentro del layout de autenticación.
        require dirname(__DIR__) . '/Views/Layouts/auth.php';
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
