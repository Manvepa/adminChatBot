<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Punto de entrada de la aplicación
|--------------------------------------------------------------------------
| Controla el inicio de sesión y decide qué vista mostrar.
| La autenticación y los tokens son administrados por AuthService.
*/

require_once __DIR__ . '/../src/Services/ApiClient.php';
require_once __DIR__ . '/../src/Services/AuthService.php';

$errorMessage = '';
$user = null;

/*
|--------------------------------------------------------------------------
| Inicializar y comprobar la sesión
|--------------------------------------------------------------------------
| AuthService administra el inicio de sesión PHP y sus cookies.
*/

$isAuthenticated = AuthService::isAuthenticated();

/*
|--------------------------------------------------------------------------
| Protección CSRF
|--------------------------------------------------------------------------
| El token permanece en la sesión del servidor y se valida
| antes de procesar el formulario.
*/

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

/*
|--------------------------------------------------------------------------
| Procesar el formulario de inicio de sesión
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {

        http_response_code(403);
        $errorMessage = 'La solicitud no pudo ser validada. Recarga la página e inténtalo nuevamente.';

    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $submittedToken = $_POST['csrf_token'] ?? '';

        if (
            !is_string($submittedToken) ||
            !hash_equals($csrfToken, $submittedToken)
        ) {

            http_response_code(403);
            $errorMessage = 'La solicitud no pudo ser validada. Recarga la página e inténtalo nuevamente.';

        } elseif (($_POST['action'] ?? '') === 'logout') {

            /*
             * Cerrar sesión:
             * AuthService revoca los tokens y destruye la sesión local.
             */
            AuthService::logout();

            header('Location: index.php');
            exit;

        } elseif (($_POST['action'] ?? '') === 'login') {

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
    } elseif (($_POST['action'] ?? '') === 'login') {

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!is_string($username) || !is_string($password)) {

            $errorMessage = 'Las credenciales proporcionadas no son válidas.';

        } else {

            $result = AuthService::login($username, $password);

            if ($result['success']) {

                // Evitar reenviar el formulario al actualizar la página.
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

/*
|--------------------------------------------------------------------------
| Comprobar el usuario autenticado
|--------------------------------------------------------------------------
| Se consulta /auth/me para obtener la identidad y el rol actuales.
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
| Determinar la vista
|--------------------------------------------------------------------------
*/

$isAuthenticated = $user !== null;

?>
<!DOCTYPE html>
<html lang="es" data-theme="light">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#F4F4F2">

    <title>
        <?= $isAuthenticated
            ? 'Panel Administrativo | Chatbot IA'
            : 'Iniciar sesión | Chatbot IA' ?>
    </title>

    <!-- Aplicar el tema antes de cargar los estilos. -->
    <script>
        (() => {
            try {
                const savedTheme = localStorage.getItem('adminChatBot_theme');

                const systemDark = window.matchMedia(
                    '(prefers-color-scheme: dark)'
                ).matches;

                const theme = savedTheme === 'light' || savedTheme === 'dark'
                    ? savedTheme
                    : (systemDark ? 'dark' : 'light');

                document.documentElement.setAttribute('data-theme', theme);
                document.documentElement.style.colorScheme = theme;

            } catch (error) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>

    <!-- Estilos de la aplicación. -->
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/global.css">
    <link rel="stylesheet" href="../assets/css/components.css">

</head>

<body>

    <?php if (!$isAuthenticated): ?>

        <?php require __DIR__ . '/../src/Views/login.php'; ?>

    <?php else: ?>

        <!-- Vista temporal para comprobar la autenticación. -->

        <main class="container" style="padding-top: 2rem;">

            <header class="flex-between flex-wrap gap-3">

                <div>
                    <h1>Panel Administrativo</h1>

                    <p>Chatbot con Inteligencia Artificial</p>
                </div>

                <div class="flex flex-wrap gap-2">

                    <button type="button" class="btn btn-secondary" data-theme-toggle aria-label="Cambiar tema"
                        aria-pressed="false">
                        <span data-theme-icon aria-hidden="true">☾</span>
                        Cambiar tema
                    </button>

                    <form action="index.php" method="POST">

                        <input type="hidden" name="action" value="logout">

                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(
                            $csrfToken,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>">

                        <button type="submit" class="btn btn-secondary">
                            Cerrar sesión
                        </button>

                    </form>

                </div>

            </header>

            <hr class="divider">

            <section class="card">

                <div class="card-body">

                    <h2>Sesión iniciada correctamente</h2>

                    <p>
                        Bienvenido,
                        <strong>
                            <?= htmlspecialchars(
                                $user['username'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </strong>.
                    </p>

                    <p>
                        Rol:
                        <span class="badge badge-success">
                            <?= htmlspecialchars(
                                $user['role'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </span>
                    </p>

                    <p>
                        La autenticación con FastAPI se encuentra funcionando.
                    </p>

                </div>

            </section>

        </main>


    <?php endif; ?>

    <!-- Gestor de temas. -->
    <script src="../assets/js/theme.js" defer></script>

</body>

</html>