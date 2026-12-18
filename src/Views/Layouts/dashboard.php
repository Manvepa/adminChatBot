<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Layout principal del dashboard
|--------------------------------------------------------------------------
| Integra los componentes comunes de la aplicación:
| - Sidebar
| - Header
| - Contenido de cada módulo
|
| Variables esperadas:
| $user
| $currentPage
| $csrfToken
| $pageContent
*/

// Inicializar las variables del layout.
$currentPage = $currentPage ?? 'dashboard';
$pageContent = $pageContent ?? '';

// Obtener la ruta base de los recursos estáticos.
$assetsPath = rtrim((string) config('app.assets_path', ''), '/');

// Construir las URL de los recursos.
$variablesCssUrl = htmlspecialchars(
    $assetsPath . '/css/variables.css',
    ENT_QUOTES,
    'UTF-8'
);

$globalCssUrl = htmlspecialchars(
    $assetsPath . '/css/global.css',
    ENT_QUOTES,
    'UTF-8'
);

$componentsCssUrl = htmlspecialchars(
    $assetsPath . '/css/components.css',
    ENT_QUOTES,
    'UTF-8'
);

$layoutCssUrl = htmlspecialchars(
    $assetsPath . '/css/layout.css',
    ENT_QUOTES,
    'UTF-8'
);

$themeJsUrl = htmlspecialchars(
    $assetsPath . '/js/theme.js',
    ENT_QUOTES,
    'UTF-8'
);

$dashboardJsUrl = htmlspecialchars(
    $assetsPath . '/js/dashboard.js',
    ENT_QUOTES,
    'UTF-8'
);

?>
<!DOCTYPE html>
<html lang="es" data-theme="light">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#F4F4F2">

    <title>Panel Administrativo | Chatbot IA</title>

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

    <!-- Estilos globales. -->
    <link rel="stylesheet" href="<?= $variablesCssUrl ?>">
    <link rel="stylesheet" href="<?= $globalCssUrl ?>">
    <link rel="stylesheet" href="<?= $componentsCssUrl ?>">
    <link rel="stylesheet" href="<?= $layoutCssUrl ?>">

</head>

<body>

    <div class="dashboard-layout">

        <!-- Navegación lateral. -->
        <?php require __DIR__ . '/../Partials/sidebar.php'; ?>

        <!-- Contenedor principal. -->
        <div class="dashboard-main">

            <!-- Encabezado. -->
            <?php require __DIR__ . '/../Partials/header.php'; ?>

            <!-- Contenido dinámico de cada módulo. -->
            <main class="dashboard-content" id="mainContent">

                <?= $pageContent ?>

            </main>

        </div>

    </div>

    <!-- Fondo para cerrar el menú móvil. -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Gestor de temas. -->
    <script src="<?= $themeJsUrl ?>" defer></script>

    <!-- Biblioteca de iconos Lucide. -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Comportamiento de navegación móvil. -->
    <script src="<?= $dashboardJsUrl ?>" defer></script>

</body>

</html>
