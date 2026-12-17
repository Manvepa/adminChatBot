<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Punto de entrada de la aplicación
|--------------------------------------------------------------------------
| Controla la autenticación, la navegación y la carga de vistas.
| AuthService administra la sesión y la comunicación de autenticación
| con FastAPI.
*/

require_once __DIR__ . '/../src/Services/ApiClient.php';
require_once __DIR__ . '/../src/Services/AuthService.php';

$errorMessage = '';
$user = null;
$pageContent = '';
$currentPage = 'dashboard';

/*
|--------------------------------------------------------------------------
| Inicializar sesión
|--------------------------------------------------------------------------
*/

$isAuthenticated = AuthService::isAuthenticated();

/*
|--------------------------------------------------------------------------
| Protección CSRF
|--------------------------------------------------------------------------
| El token se conserva en la sesión PHP del servidor.
*/

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

/*
|--------------------------------------------------------------------------
| Procesar solicitudes POST
|--------------------------------------------------------------------------
| Se valida el token CSRF antes de procesar cualquier formulario.
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {
        http_response_code(403);

        $errorMessage = 'La solicitud no pudo ser validada. Recarga la página e inténtalo nuevamente.';

    } else {

        $action = $_POST['action'] ?? '';

        /*
         * Cerrar sesión.
         */
        if ($action === 'logout') {

            AuthService::logout();

            header('Location: index.php');
            exit;

        /*
         * Iniciar sesión.
         */
        } elseif ($action === 'login') {

            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';

            if (!is_string($username) || !is_string($password)) {

                $errorMessage = 'Las credenciales proporcionadas no son válidas.';

            } else {

                $result = AuthService::login($username, $password);

                if ($result['success']) {

                    header('Location: index.php');
                    exit;

                }

                $errorMessage = 'No fue posible iniciar sesión. Verifica tus credenciales e inténtalo nuevamente.';
            }

        } else {

            http_response_code(400);
            $errorMessage = 'La solicitud no es válida.';

        }
    }
}

/*
|--------------------------------------------------------------------------
| Comprobar usuario autenticado
|--------------------------------------------------------------------------
| Se consulta /auth/me para verificar la sesión y obtener el usuario
| y su rol actual desde FastAPI.
*/

if (AuthService::isAuthenticated()) {

    $result = AuthService::me();

    if ($result['success']) {

        $user = $result['user'];

    } else {

        AuthService::logout();

        header('Location: index.php');
        exit;

    }
}

/*
|--------------------------------------------------------------------------
| Determinar estado de autenticación
|--------------------------------------------------------------------------
*/

$isAuthenticated = $user !== null;

/*
|--------------------------------------------------------------------------
| Mostrar vista de inicio de sesión
|--------------------------------------------------------------------------
*/

if (!$isAuthenticated) {

    ?>
    <!DOCTYPE html>
    <html lang="es" data-theme="light">

    <head>

        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <meta name="theme-color" content="#F4F4F2">

        <title>Iniciar sesión | Chatbot IA</title>

        <!-- Aplicar tema antes de cargar los estilos. -->
        <script>
            (() => {
                try {
                    const savedTheme = localStorage.getItem('adminChatBot_theme');

                    const systemDark = window.matchMedia(
                        '(prefers-color-scheme: dark)'
                    ).matches;

                    const theme =
                        savedTheme === 'light' || savedTheme === 'dark'
                            ? savedTheme
                            : (systemDark ? 'dark' : 'light');

                    document.documentElement.setAttribute('data-theme', theme);
                    document.documentElement.style.colorScheme = theme;

                } catch (error) {
                    document.documentElement.setAttribute('data-theme', 'light');
                }
            })();
        </script>

        <link rel="stylesheet" href="../assets/css/variables.css">
        <link rel="stylesheet" href="../assets/css/global.css">
        <link rel="stylesheet" href="../assets/css/components.css">

    </head>

    <body>

        <?php require __DIR__ . '/../src/Views/login.php'; ?>

        <script src="../assets/js/theme.js" defer></script>

    </body>
    </html>
    <?php

    exit;
}

/*
|--------------------------------------------------------------------------
| Navegación y permisos
|--------------------------------------------------------------------------
| Solo se permiten las páginas definidas en esta lista.
| La autorización se comprueba en el servidor, no solamente
| ocultando enlaces en el menú.
*/

$allowedPages = [
    'dashboard',
    'documents',
    'users',
    'administration',
];

$requestedPage = $_GET['page'] ?? 'dashboard';

if (!is_string($requestedPage) || !in_array($requestedPage, $allowedPages, true)) {

    http_response_code(404);
    $currentPage = 'dashboard';

    $pageContent = '
        <section class="card">
            <div class="card-body">
                <h2>Página no encontrada</h2>
                <p>La página solicitada no existe.</p>
            </div>
        </section>
    ';

} else {

    $currentPage = $requestedPage;
}

/*
|--------------------------------------------------------------------------
| Validar permisos del usuario
|--------------------------------------------------------------------------
| Los módulos Usuarios y Administración son exclusivos del rol admin.
*/

$isAdmin = ($user['role'] ?? '') === 'admin';

if (
    in_array($currentPage, ['users', 'administration'], true) &&
    !$isAdmin
) {

    http_response_code(403);

    $pageContent = '
        <section class="card">
            <div class="card-body">
                <h2>Acceso denegado</h2>
                <p>No tienes permisos para acceder a este módulo.</p>
            </div>
        </section>
    ';

} else {

    /*
    |--------------------------------------------------------------------------
    | Cargar contenido de la página
    |--------------------------------------------------------------------------
    | El Dashboard ya está implementado.
    | Los demás módulos se incorporarán en sus respectivas etapas.
    */

    $pageFiles = [
        'dashboard' => __DIR__ . '/../src/Views/Pages/dashboard.php',
    ];

    if (isset($pageFiles[$currentPage])) {

        ob_start();

        require $pageFiles[$currentPage];

        $pageContent = ob_get_clean();

    } elseif ($currentPage === 'documents') {

        $pageContent = '
            <section class="card">
                <div class="card-body">
                    <h2>Gestión de documentos</h2>
                    <p>Este módulo se encuentra en desarrollo.</p>
                </div>
            </section>
        ';

    } elseif ($currentPage === 'users') {

        $pageContent = '
            <section class="card">
                <div class="card-body">
                    <h2>Gestión de usuarios</h2>
                    <p>Este módulo se encuentra en desarrollo.</p>
                </div>
            </section>
        ';

    } elseif ($currentPage === 'administration') {

        $pageContent = '
            <section class="card">
                <div class="card-body">
                    <h2>Administración</h2>
                    <p>Este módulo se encuentra en desarrollo.</p>
                </div>
            </section>
        ';
    }
}

/*
|--------------------------------------------------------------------------
| Cargar Layout general
|--------------------------------------------------------------------------
| El Layout recibe:
| - $user: información del usuario autenticado.
| - $currentPage: módulo que se está mostrando.
| - $csrfToken: token para formularios protegidos.
| - $pageContent: contenido HTML de la página seleccionada.
*/

require __DIR__ . '/../src/Views/Layouts/dashboard.php';
