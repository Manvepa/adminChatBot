<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\CsrfMiddleware;

final class UserController
{
    /**
     * Muestra el listado de usuarios disponibles.
     *
     * Esta sección está restringida a administradores.
     */
    public function index(): void
    {
        // Verificar que exista una sesión autenticada.
        if (!\AuthService::isAuthenticated()) {
            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        // Consultar la identidad del usuario autenticado.
        $authResult = \AuthService::me();

        if (!$authResult['success']) {
            \AuthService::logout();

            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        // Verificar que el usuario tenga rol administrador.
        if (($authResult['user']['role'] ?? '') !== 'admin') {
            http_response_code(403);
            exit('No tienes permisos para gestionar usuarios.');
        }

        $user = $authResult['user'];

        // Identificar la página actual.
        $currentPage = 'users';

        // Obtener el token CSRF para los formularios.
        $csrfMiddleware = new CsrfMiddleware();
        $csrfToken = $csrfMiddleware->getToken();

        // Consultar los usuarios mediante UserService.
        $usersResult = \UserService::getUsers([
            'limit' => 20,
            'offset' => 0,
        ]);

        // Preparar los datos que utilizará la vista.
        $users = $usersResult['data']['items'] ?? [];
        $totalUsers = $usersResult['data']['total'] ?? 0;

        $errorMessage = '';

        if (!$usersResult['success']) {
            $errorMessage = $this->getErrorMessage(
                $usersResult,
                'No fue posible cargar los usuarios.'
            );
        }

        // Capturar el contenido de la vista de usuarios.
        ob_start();

        require dirname(__DIR__) . '/Views/Pages/users.php';

        $pageContent = ob_get_clean();

        // Cargar el layout general del panel.
        require dirname(__DIR__) . '/Views/Layouts/dashboard.php';
    }

    /**
     * Recibe y procesa la creación de un usuario.
     *
     * Únicamente los administradores pueden crear cuentas.
     */
    public function store(): void
    {
        // Validar el método HTTP.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        // Comprobar la autenticación y autorización.
        $authResult = $this->authorizeAdmin();

        if (!$authResult) {
            return;
        }

        // Recuperar los datos del formulario.
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = trim((string) ($_POST['role'] ?? 'uploader'));

        // Evitar enviar datos incompletos al servicio.
        if ($username === '' || $password === '') {
            $_SESSION['user_flash'] = [
                'type' => 'error',
                'message' => 'Debes completar el usuario y la contraseña.',
            ];

            header('Location: ' . $this->appUrl('/users'));
            exit;
        }

        // Solicitar la creación del usuario mediante UserService.
        try {
            $result = \UserService::createUser(
                $username,
                $password,
                $role
            );

            if ($result['success']) {
                $_SESSION['user_flash'] = [
                    'type' => 'success',
                    'message' => 'El usuario se creó correctamente.',
                ];
            } else {
                $_SESSION['user_flash'] = [
                    'type' => 'error',
                    'message' => $this->getErrorMessage(
                        $result,
                        'No fue posible crear el usuario.'
                    ),
                ];
            }
        } catch (\Throwable $exception) {
            $_SESSION['user_flash'] = [
                'type' => 'error',
                'message' => 'Ocurrió un error inesperado al crear el usuario.',
            ];
        }

        // Regresar al listado de usuarios.
        header('Location: ' . $this->appUrl('/users'));
        exit;
    }

    /**
     * Activa o desactiva una cuenta de usuario.
     *
     * El estado se recibe desde el formulario como 1 o 0.
     */
    public function toggleActive(): void
    {
        // Validar el método HTTP.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Método no permitido.');
        }

        // Comprobar la autenticación y autorización.
        $authResult = $this->authorizeAdmin();

        if (!$authResult) {
            return;
        }

        // Obtener el identificador del usuario.
        $userId = filter_input(
            INPUT_POST,
            'user_id',
            FILTER_VALIDATE_INT
        );

        // Obtener el nuevo estado solicitado.
        $activeValue = $_POST['is_active'] ?? null;

        if (
            $userId === false ||
            $userId === null ||
            $userId <= 0 ||
            !in_array($activeValue, ['0', '1', 0, 1], true)
        ) {
            $_SESSION['user_flash'] = [
                'type' => 'error',
                'message' => 'Los datos para modificar el usuario no son válidos.',
            ];

            header('Location: ' . $this->appUrl('/users'));
            exit;
        }

        $isActive = (bool) $activeValue;

        // Solicitar el cambio de estado mediante UserService.
        try {
            $result = \UserService::updateUserStatus(
                $userId,
                $isActive
            );

            if ($result['success']) {
                $_SESSION['user_flash'] = [
                    'type' => 'success',
                    'message' => $isActive
                        ? 'El usuario se activó correctamente.'
                        : 'El usuario se desactivó correctamente.',
                ];
            } else {
                $_SESSION['user_flash'] = [
                    'type' => 'error',
                    'message' => $this->getErrorMessage(
                        $result,
                        'No fue posible modificar el estado del usuario.'
                    ),
                ];
            }
        } catch (\Throwable $exception) {
            $_SESSION['user_flash'] = [
                'type' => 'error',
                'message' => 'Ocurrió un error al modificar el estado del usuario.',
            ];
        }

        // Regresar al listado.
        header('Location: ' . $this->appUrl('/users'));
        exit;
    }

    /**
     * Comprueba que exista una sesión válida
     * y que el usuario autenticado sea administrador.
     */
    private function authorizeAdmin(): bool
    {
        if (!\AuthService::isAuthenticated()) {
            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        $authResult = \AuthService::me();

        if (!$authResult['success']) {
            \AuthService::logout();

            header('Location: ' . $this->appUrl('/login'));
            exit;
        }

        if (($authResult['user']['role'] ?? '') !== 'admin') {
            http_response_code(403);
            exit('No tienes permisos para gestionar usuarios.');
        }

        return true;
    }

    /**
     * Obtiene un mensaje de error compatible
     * con las respuestas de AuthService y UserService.
     */
    private function getErrorMessage(
        array $result,
        string $defaultMessage
    ): string {
        return $result['message']
            ?? $result['data']['detail']
            ?? $defaultMessage;
    }

    /**
     * Construye una URL interna utilizando la ruta base.
     */
    private function appUrl(string $path = ''): string
    {
        $basePath = rtrim(
            (string) config('app.base_path', ''),
            '/'
        );

        return $basePath . '/' . ltrim($path, '/');
    }
}
